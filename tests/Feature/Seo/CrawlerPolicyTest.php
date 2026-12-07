<?php

use App\Models\Setting;
use App\Modules\CreditScore\Enums\BureauName;
use App\Support\Pages\CreditScoreIndexing;
use App\Support\Seo\CrawlerPolicy;

function robotsTxt(): string
{
    return test()->get('/robots.txt')->assertOk()->getContent();
}

it('allows AI and answer-engine crawlers by default', function () {
    $robots = robotsTxt();

    foreach (array_keys(CrawlerPolicy::AI_CRAWLERS) as $crawler) {
        expect($robots)->toContain("User-agent: {$crawler}");
        expect(robotsRulesFor($crawler, $robots))->toContain('Allow: /')->not->toContain('Disallow: /');
    }
});

it('keeps the bulk dataset crawlers off the whole site even while AI crawlers are allowed', function (string $crawler) {
    Setting::set('robots_ai_crawlers_allowed', true);

    expect(robotsRulesFor($crawler, robotsTxt()))->toBe(['Disallow: /']);
})->with(['Bytespider', 'CCBot']);

it('disallows only the AI crawlers when an admin opts out, leaving search engines alone', function () {
    Setting::set('robots_ai_crawlers_allowed', false);

    $robots = robotsTxt();

    foreach (array_keys(CrawlerPolicy::AI_CRAWLERS) as $crawler) {
        expect($robots)->toMatch('/User-agent: '.preg_quote($crawler, '/').'\s*\nDisallow: \//');
    }

    foreach (CrawlerPolicy::SEARCH_CRAWLERS as $crawler) {
        expect(robotsRulesFor($crawler, $robots))->toContain('Allow: /')->not->toContain('Disallow: /');
    }

    // The catch-all group and the sitemap are untouched by an AI opt-out.
    expect($robots)->toContain('Sitemap: '.route('sitemap'));
});

it('always disallows the private and transactional routes', function () {
    $robots = robotsTxt();

    foreach (CrawlerPolicy::saved()->disallowedPaths() as $path) {
        expect($robots)->toContain("Disallow: {$path}");
    }
});

it('applies the private paths in the group each crawler obeys, not only under the catch-all', function (string $crawler) {
    $rules = robotsRulesFor($crawler, robotsTxt());

    expect($rules)->toContain('Allow: /');

    foreach (CrawlerPolicy::saved()->disallowedPaths() as $path) {
        expect($rules)->toContain("Disallow: {$path}");
    }
})->with([
    'Googlebot' => 'Googlebot',
    'Bingbot' => 'Bingbot',
    'Applebot' => 'Applebot',
    'an AI crawler with a crawl delay' => 'GPTBot',
    'a fetcher acting for an AI user' => 'ChatGPT-User',
    'an AI crawler without one' => 'ClaudeBot',
    'a crawler the file never names' => 'SomeOtherBot',
]);

it('lets an opted-in credit score page through for Googlebot while the rest stay disallowed', function () {
    CreditScoreIndexing::setIndexable(BureauName::Crif, true);

    expect(robotsRulesFor('Googlebot', robotsTxt()))
        ->toContain('Disallow: /credit-score/')
        ->toContain('Allow: /credit-score/crif');
});

it('appends admin-authored directives but drops lines that are not valid robots.txt', function () {
    Setting::set('robots_extra_directives', implode("\n", [
        '# campaign landing pages',
        'User-agent: SomeBot',
        'Disallow: /private-campaign',
        'this line is not a directive',
        '<script>alert(1)</script>',
    ]));

    $robots = robotsTxt();

    expect($robots)
        ->toContain('User-agent: SomeBot')
        ->toContain('Disallow: /private-campaign')
        ->toContain('# campaign landing pages')
        ->not->toContain('this line is not a directive')
        ->not->toContain('<script>');
});

it('collapses to a single blanket disallow when indexing is switched off, whatever the crawler policy says', function () {
    Setting::set('robots_ai_crawlers_allowed', true);
    Setting::set('seo_indexing_enabled', false);

    $robots = robotsTxt();

    expect(trim($robots))->toContain("User-agent: *\nDisallow: /")
        ->not->toContain('GPTBot')
        ->not->toContain('Sitemap:');
});

it('keeps every other built-in private path when an admin unticks one', function () {
    Setting::set('robots_excluded_paths', ['/up']);

    expect(robotsRulesFor('Googlebot', robotsTxt()))
        ->not->toContain('Disallow: /up')
        ->toContain('Disallow: /admin')
        ->toContain('Disallow: /loans/*/apply$');
});

it('applies the admin\'s own paths in the group each crawler obeys', function (string $crawler) {
    Setting::set('robots_disallowed_paths', "/private-campaign/\nnot-a-path");
    Setting::set('robots_allowed_paths', '/journey/start-here');

    expect(robotsRulesFor($crawler, robotsTxt()))
        ->toContain('Disallow: /private-campaign/')
        ->toContain('Allow: /journey/start-here')
        ->not->toContain('Disallow: not-a-path');
})->with(['Googlebot', 'GPTBot', 'SomeOtherBot']);

it('keeps a crawler blocked when it is also saved as an AI or search crawler', function () {
    Setting::set('robots_ai_crawlers', [['user_agent' => 'GPTBot', 'crawl_delay' => 1]]);
    Setting::set('robots_search_crawlers', ['Googlebot', 'GPTBot']);
    Setting::set('robots_blocked_crawlers', ['gptbot']);

    expect(robotsRulesFor('GPTBot', robotsTxt()))->toBe(['Disallow: /']);
});

it('names no search crawler once an admin saves an empty list, leaving them to the catch-all group', function () {
    Setting::set('robots_search_crawlers', []);

    $robots = robotsTxt();

    expect($robots)->not->toContain('User-agent: Googlebot');
    expect(robotsRulesFor('Googlebot', $robots))->toContain('Allow: /')->toContain('Disallow: /admin');
});

it('serves the hand-written file without the lines robots.txt does not define', function () {
    Setting::set('robots_mode', 'custom');
    Setting::set('robots_custom_content', "User-agent: *\r\nDisallow: /secret\r\n<script>alert(1)</script>");

    expect(robotsTxt())->toBe("User-agent: *\nDisallow: /secret\n");
});

it('falls back to the generated file when the hand-written one is empty', function () {
    Setting::set('robots_mode', 'custom');
    Setting::set('robots_custom_content', '   ');

    expect(robotsRulesFor('Googlebot', robotsTxt()))->toContain('Disallow: /admin');
});

it('serves the blanket disallow instead of a hand-written file while indexing is switched off', function () {
    Setting::set('robots_mode', 'custom');
    Setting::set('robots_custom_content', "User-agent: *\nAllow: /");
    Setting::set('seo_indexing_enabled', false);

    expect(robotsRulesFor('Googlebot', robotsTxt()))->toBe(['Disallow: /']);
});
