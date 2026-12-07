<?php

use App\Filament\Pages\RobotsTxtSettings;
use App\Models\Setting;
use App\Models\User;
use App\Support\Seo\CrawlerPolicy;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
});

/**
 * Validation messages containing ':' are split as rule parameters by the
 * array form of assertHasFormErrors (see .ai/rules/tests.md).
 */
function robotsFormMessage(string $message): Closure
{
    return fn (array $failedRules, array $messages): bool => in_array($message, $messages, true);
}

it('keeps the page out of reach of an admin without the permission', function () {
    $editor = User::factory()->create(['is_admin' => true]);
    $editor->syncRoles([]);
    $this->actingAs($editor);

    $this->get('/admin/robots-txt-settings')->assertForbidden();
});

it('opens the page for a role granted its permission', function () {
    $seo = User::factory()->create(['is_admin' => true]);
    $seo->syncRoles([]);
    $seo->givePermissionTo(Permission::findOrCreate('View:RobotsTxtSettings'));
    $this->actingAs($seo);

    $this->get('/admin/robots-txt-settings')->assertOk()->assertSee('Built-in private paths');
});

it('serves the same file after the page is saved untouched', function () {
    $before = $this->get('/robots.txt')->getContent();

    Livewire::test(RobotsTxtSettings::class)
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->get('/robots.txt')->getContent())->toBe($before);
});

it('saves the crawler lists and paths, and serves them at /robots.txt', function () {
    Livewire::test(RobotsTxtSettings::class)
        ->fillForm([
            'robots_search_crawlers' => ['Googlebot', 'DuckDuckBot'],
            'robots_ai_crawlers_allowed' => true,
            'robots_ai_crawlers' => [['user_agent' => 'GPTBot', 'crawl_delay' => 5]],
            'robots_blocked_crawlers' => ['CCBot', 'SemrushBot'],
            'robots_builtin_paths' => array_values(array_diff(array_keys(CrawlerPolicy::BUILT_IN_DISALLOWED_PATHS), ['/up'])),
            'robots_disallowed_paths' => "/private-campaign/\n",
            'robots_allowed_paths' => '/journey/start-here',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('robots.txt saved');

    expect(Setting::get('robots_excluded_paths'))->toBe(['/up'])
        ->and(Setting::get('robots_ai_crawlers'))->toBe([['user_agent' => 'GPTBot', 'crawl_delay' => 5]]);

    $robots = $this->get('/robots.txt')->getContent();

    expect($robots)
        ->toContain("User-agent: GPTBot\nAllow: /\nCrawl-delay: 5")
        ->toContain('User-agent: DuckDuckBot')
        ->not->toContain('User-agent: ClaudeBot')
        ->not->toContain('User-agent: Bingbot');
    expect(robotsRulesFor('SemrushBot', $robots))->toBe(['Disallow: /']);
    expect(robotsRulesFor('DuckDuckBot', $robots))
        ->toContain('Disallow: /admin')
        ->toContain('Disallow: /private-campaign/')
        ->toContain('Allow: /journey/start-here')
        ->not->toContain('Disallow: /up');
});

it('serves a hand-written file exactly as written, keeping the generated settings for later', function () {
    Setting::set('robots_extra_directives', 'Disallow: /kept-for-later');
    $file = "# Hand-written\nUser-agent: *\nDisallow: /secret\n\nSitemap: https://fynnedge.com/sitemap.xml";

    Livewire::test(RobotsTxtSettings::class)
        ->fillForm(['robots_mode' => 'custom', 'robots_custom_content' => $file])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/robots.txt')
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertContent($file."\n");
    expect(Setting::get('robots_mode'))->toBe('custom')
        ->and(Setting::get('robots_extra_directives'))->toBe('Disallow: /kept-for-later');
});

it('rejects crawler names, paths and directives that robots.txt cannot read', function () {
    Livewire::test(RobotsTxtSettings::class)
        ->fillForm([
            'robots_search_crawlers' => ['Google bot'],
            'robots_blocked_crawlers' => ['*'],
            'robots_ai_crawlers' => [['user_agent' => 'GPT Bot', 'crawl_delay' => 500]],
            'robots_disallowed_paths' => "private-campaign\n/fine",
            'robots_allowed_paths' => '/has space',
            'robots_extra_directives' => "User-agent: SomeBot\nNoindex: /old",
        ])
        ->call('save')
        ->assertHasFormErrors([
            'robots_search_crawlers' => robotsFormMessage('"Google bot" is not a crawler name. Use the name the crawler gives itself, such as GPTBot: letters, digits, dots and dashes only, no spaces or "*".'),
            'robots_blocked_crawlers',
            'robots_ai_crawlers.0.user_agent',
            'robots_ai_crawlers.0.crawl_delay',
            'robots_disallowed_paths' => robotsFormMessage('Each line must be one path starting with "/", without spaces or "#". Check private-campaign.'),
            'robots_allowed_paths',
            'robots_extra_directives' => robotsFormMessage('Line 2 is not a robots.txt rule. Each line must be blank, a # comment, or start with User-agent, Allow, Disallow, Crawl-delay, Sitemap, Host or Clean-param followed by a colon.'),
        ]);

    expect(Setting::get('robots_search_crawlers'))->toBeNull();
});

it('refuses a crawler that is in two lists, since the most permissive group would win', function () {
    Livewire::test(RobotsTxtSettings::class)
        ->fillForm([
            'robots_search_crawlers' => ['Googlebot'],
            'robots_ai_crawlers' => [['user_agent' => 'GPTBot', 'crawl_delay' => null]],
            'robots_blocked_crawlers' => ['googlebot', 'GPTBot'],
        ])
        ->call('save')
        ->assertHasFormErrors([
            'robots_search_crawlers' => robotsFormMessage('Googlebot is also listed under the blocked crawlers. Keep each crawler in one list.'),
            'robots_ai_crawlers' => robotsFormMessage('GPTBot is also listed under the blocked crawlers. Keep each crawler in one list.'),
        ]);
});

it('refuses a hand-written file crawlers could not follow', function (string $file) {
    Livewire::test(RobotsTxtSettings::class)
        ->fillForm(['robots_mode' => 'custom', 'robots_custom_content' => $file])
        ->call('save')
        ->assertHasFormErrors(['robots_custom_content']);

    expect(Setting::get('robots_mode'))->toBeNull();
})->with([
    'an empty file' => '',
    'rules under no User-agent' => 'Disallow: /secret',
    'a line that is not a directive' => "User-agent: *\nNoindex: /secret",
]);

it('previews unsaved changes without publishing them', function () {
    Livewire::test(RobotsTxtSettings::class)
        ->fillForm(['robots_blocked_crawlers' => ['CCBot', 'SemrushBot']])
        ->assertSee('User-agent: SemrushBot');

    expect($this->get('/robots.txt')->getContent())->not->toContain('SemrushBot');
});

it('escapes the hand-written file in the preview', function () {
    Livewire::test(RobotsTxtSettings::class)
        ->fillForm([
            'robots_mode' => 'custom',
            'robots_custom_content' => "User-agent: *\n# <script>alert(1)</script>",
        ])
        ->assertSee('# &lt;script&gt;alert(1)&lt;/script&gt;', escape: false)
        ->assertDontSee('<script>alert(1)</script>', escape: false);
});

it('warns, and previews the blanket disallow, while search engine indexing is off', function () {
    Setting::set('seo_indexing_enabled', false);

    Livewire::test(RobotsTxtSettings::class)
        ->assertSee('Search engines are kept off the whole website')
        ->assertSee('# Search engine indexing is switched OFF for this site')
        ->assertDontSee('User-agent: GPTBot');
});

it('fills the editor with the generated file to start a hand-written one', function () {
    Setting::set('robots_blocked_crawlers', ['SemrushBot']);

    Livewire::test(RobotsTxtSettings::class)
        ->fillForm(['robots_mode' => 'custom', 'robots_custom_content' => 'User-agent: *'])
        ->callAction(TestAction::make('startFromGenerated')->schemaComponent('robots_custom_content'))
        ->assertSchemaStateSet(function (array $state): array {
            expect($state['robots_custom_content'])
                ->toContain("User-agent: SemrushBot\nDisallow: /")
                ->toContain('Sitemap: '.route('sitemap'));

            return [];
        });
});

it('resets the settings to the built-in defaults but keeps the hand-written file', function () {
    Setting::set('robots_mode', 'custom');
    Setting::set('robots_custom_content', "User-agent: *\nDisallow: /");
    Setting::set('robots_blocked_crawlers', ['SemrushBot']);
    Setting::set('robots_excluded_paths', ['/up']);

    Livewire::test(RobotsTxtSettings::class)->callAction('reset');

    expect(Setting::get('robots_custom_content'))->toBe("User-agent: *\nDisallow: /");

    $robots = $this->get('/robots.txt')->getContent();

    expect($robots)->not->toContain('SemrushBot');
    expect(robotsRulesFor('CCBot', $robots))->toBe(['Disallow: /']);
    expect(robotsRulesFor('Googlebot', $robots))->toContain('Disallow: /up');
});

describe('a robots.txt file left in public/', function () {
    beforeEach(function () {
        $this->withoutVite();
        $this->publicPath = storage_path('framework/testing/robots-public-'.getmypid());
        File::ensureDirectoryExists($this->publicPath);
        app()->usePublicPath($this->publicPath);
        File::put($this->publicPath.'/robots.txt', "User-agent: *\nDisallow: /old\n");
    });

    afterEach(function () {
        File::deleteDirectory($this->publicPath);
    });

    it('copies the file into the hand-written editor without deleting it', function () {
        Livewire::test(RobotsTxtSettings::class)
            ->assertSee('A robots.txt file on the server is being served instead of this one')
            ->callAction(TestAction::make('copyStaticFile')->schemaComponent('staticFile'))
            ->assertSchemaStateSet(['robots_custom_content' => "User-agent: *\nDisallow: /old\n"])
            ->assertSee('Your robots.txt');

        expect(File::exists($this->publicPath.'/robots.txt'))->toBeTrue();
    });

    it('deletes the file so the admin settings are served', function () {
        Livewire::test(RobotsTxtSettings::class)
            ->callAction(TestAction::make('deleteStaticFile')->schemaComponent('staticFile'))
            ->assertNotified('public/robots.txt deleted');

        expect(File::exists($this->publicPath.'/robots.txt'))->toBeFalse();
    });
});
