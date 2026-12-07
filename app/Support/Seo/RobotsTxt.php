<?php

namespace App\Support\Seo;

use App\Enums\RobotsTxtMode;
use App\Models\Setting;

/**
 * The text /robots.txt serves, built in one place for RobotsController and
 * the admin page's live preview, so the preview can never show a different
 * file from the one crawlers get.
 *
 * Order of precedence: sitewide indexing OFF always serves a blanket
 * `Disallow: /`, whatever the page says (SearchEngineIndexing is the one kill
 * switch); then the admin's hand-written file, if they chose to write one;
 * otherwise the file generated from CrawlerPolicy.
 */
class RobotsTxt
{
    public static function render(?CrawlerPolicy $policy = null): string
    {
        $policy ??= CrawlerPolicy::saved();

        if (! SearchEngineIndexing::enabled()) {
            return view('robots', ['indexable' => false])->render();
        }

        if ($policy->mode() === RobotsTxtMode::Custom) {
            $custom = $policy->customContent();

            // An empty hand-written file would allow everything, including /admin.
            if ($custom !== '') {
                return $custom."\n";
            }
        }

        return self::generated($policy);
    }

    /**
     * The file CrawlerPolicy builds, whatever the mode and the indexing switch
     * say — what the admin's "start from the generated file" copies in.
     */
    public static function generated(?CrawlerPolicy $policy = null): string
    {
        $policy ??= CrawlerPolicy::saved();

        return view('robots', [
            'indexable' => true,
            /*
             * robots.txt is plain text, so the view echoes these values raw —
             * HTML-escaping would turn a path pattern like /*&signature= into
             * /*&amp;signature= and quietly stop it matching anything. Newlines
             * are stripped from the admin-set name for the same reason a
             * directive line must stay a single line.
             */
            'siteName' => str_replace(["\r", "\n"], ' ', (string) Setting::get('site_name', 'FynnEdge')),
            'sitemapUrl' => route('sitemap'),
            'aiCrawlers' => $policy->aiCrawlers(),
            'aiCrawlersAllowed' => $policy->aiCrawlersAllowed(),
            'searchCrawlers' => $policy->searchCrawlers(),
            'blockedCrawlers' => $policy->blockedCrawlers(),
            'disallowedPaths' => $policy->disallowedPaths(),
            'allowedPaths' => $policy->allowedPaths(),
            'extraDirectives' => $policy->extraDirectives(),
        ])->render();
    }

    /**
     * A real public/robots.txt is served by the web server before Laravel is
     * ever asked (nginx's try_files and Apache's !-f both find the file
     * first), so it silently overrides everything the admin sets.
     */
    public static function staticFilePath(): string
    {
        return public_path('robots.txt');
    }

    public static function staticFileExists(): bool
    {
        return is_file(self::staticFilePath());
    }
}
