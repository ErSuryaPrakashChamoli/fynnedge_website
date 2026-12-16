<?php

namespace App\Support\Seo;

use App\Enums\RobotsTxtMode;
use App\Models\Setting;
use App\Modules\CreditScore\Enums\BureauName;
use App\Support\Pages\CreditScoreIndexing;

/**
 * The crawler policy /robots.txt is generated from, edited in Admin → SEO &
 * Performance → robots.txt. Every list falls back to the built-in defaults
 * below until an admin saves their own, so a missing settings row serves the
 * same file the site always served.
 *
 * AI/answer-engine crawlers are controlled SEPARATELY from ordinary search
 * crawlers, because the two decisions are unrelated: a business can want to
 * rank in Google and Bing while opting out of having its content used for
 * model training or answer synthesis, and conflating them means an admin who
 * wants the latter silently loses the former. Turning AI crawlers off never
 * touches Googlebot/Bingbot; turning sitewide indexing off (see
 * SearchEngineIndexing) disallows everything for everyone, which is the only
 * case where both go.
 *
 * Google-Extended and Applebot-Extended are training-only tokens — disallowing
 * them removes the content from AI training WITHOUT affecting Google Search or
 * Siri results, which is exactly why they are listed here and Googlebot is not.
 *
 * Built from the saved settings (saved()) for the real file, or from the admin
 * form's unsaved state for its live preview.
 */
class CrawlerPolicy
{
    /**
     * Answer engines and AI training crawlers, in the order robots.txt lists
     * them. Crawl-delay is only honoured by some, so it is set for the ones
     * that read it rather than emitted blindly for all.
     *
     * @var array<string, int|null> user agent => crawl delay in seconds
     */
    public const AI_CRAWLERS = [
        // Answer engines and the fetchers that act for a user who asked about a page.
        'OAI-SearchBot' => null,
        'ChatGPT-User' => null,
        'Claude-SearchBot' => null,
        'Claude-User' => null,
        'PerplexityBot' => 1,
        'Perplexity-User' => null,
        // Model training.
        'GPTBot' => 1,
        'ClaudeBot' => null,
        'Anthropic-AI' => null,
        'Google-Extended' => null,
        'Applebot-Extended' => null,
    ];

    /**
     * Ordinary search crawlers, always allowed while sitewide indexing is on —
     * blocking these is what the indexing switch is for, not this policy.
     * Applebot is Apple's search crawler (Siri, Spotlight, Safari suggestions);
     * its training opt-out is the separate Applebot-Extended token above.
     *
     * @var array<int, string>
     */
    public const SEARCH_CRAWLERS = ['Googlebot', 'Bingbot', 'Applebot'];

    /**
     * Bulk crawlers kept off the whole site whatever the AI setting says: they
     * collect pages for third-party datasets and bring no search or answer
     * traffic back. Carried over from the hand-written robots.txt production
     * served until October 2026.
     *
     * @var array<int, string>
     */
    public const BLOCKED_CRAWLERS = ['Bytespider', 'CCBot'];

    /**
     * The routes that are never content, disallowed in every group unless an
     * admin unticks one. Only the unticked paths are stored, so a path added
     * here later is disallowed on every site straight away, including the ones
     * whose admin already saved the page.
     *
     * @var array<string, string> path => why crawlers are kept off it
     */
    public const BUILT_IN_DISALLOWED_PATHS = [
        '/admin' => 'The admin panel.',
        '/login' => 'The sign-in page.',
        '/register' => 'The sign-up page.',
        '/password' => 'The password reset pages.',
        '/api' => 'The API, used by other systems rather than people.',
        '/journey/' => 'The online application, which is different for every visitor.',
        '/applications/' => 'Submitted applications.',
        '/credit-score/' => 'The credit score checks. The pages opted in to search under Credit Score Page are allowed again on their own.',
        '/my-profile' => 'The customer portal: personal, never content.',
        '/existing-customer' => 'The customer portal sign-in page.',
        '/language/' => 'The language switch in the header, which only redirects back to the page.',
        // `$` anchors it, so a landing page whose slug merely starts with "apply" stays open.
        '/loans/*/apply$' => 'Each loan\'s Apply button. Every visit starts a new application, so every crawl would add a row to the database.',
        '/storage/private' => 'Private uploaded files.',
        '/up' => 'The server health check.',
        '/*?signature=' => 'Signed one-off links, such as draft previews.',
        '/*&signature=' => 'Signed one-off links with other parameters before the signature.',
    ];

    /**
     * The longest crawl delay the admin form accepts, in seconds. Bing reads
     * the value as a wait between requests, so a large one throttles crawling
     * to a few pages a day.
     */
    public const MAX_CRAWL_DELAY = 60;

    /**
     * Every Setting this policy reads, so the admin page can never disagree
     * with it about the key list.
     *
     * @var array<int, string>
     */
    public const SETTING_KEYS = [
        'robots_mode',
        'robots_custom_content',
        'robots_search_crawlers',
        'robots_ai_crawlers_allowed',
        'robots_ai_crawlers',
        'robots_blocked_crawlers',
        'robots_excluded_paths',
        'robots_disallowed_paths',
        'robots_allowed_paths',
        'robots_extra_directives',
    ];

    /**
     * The robots.txt directives an admin may write. Anything else is dropped
     * rather than emitted: one malformed line can invalidate the group it sits
     * in, and a silently ignored file is indistinguishable from a working one
     * until traffic disappears.
     */
    private const DIRECTIVE_PATTERN = '/^(user-agent|allow|disallow|crawl-delay|sitemap|host|clean-param)\s*:/i';

    /**
     * @param  array<string, mixed>  $unsaved  Setting key => value still in the admin form; a key not given is read from the saved Setting
     */
    public function __construct(private readonly array $unsaved = []) {}

    public static function saved(): self
    {
        return new self;
    }

    public function mode(): RobotsTxtMode
    {
        $mode = $this->value('robots_mode');

        if ($mode instanceof RobotsTxtMode) {
            return $mode;
        }

        return (is_string($mode) ? RobotsTxtMode::tryFrom($mode) : null) ?? RobotsTxtMode::Generated;
    }

    /**
     * The hand-written file, without any line robots.txt does not define.
     * Empty when the admin has written none.
     */
    public function customContent(): string
    {
        return self::cleanDirectives($this->value('robots_custom_content'), keepBlankLines: true);
    }

    public function aiCrawlersAllowed(): bool
    {
        return (bool) $this->value('robots_ai_crawlers_allowed', true);
    }

    /**
     * A crawler on the blocked list is never listed here too: robots.txt
     * merges every group that names a crawler, and its `Allow: /` would win
     * over the blocked group's `Disallow: /`.
     *
     * @return array<string, int|null> user agent => crawl delay in seconds
     */
    public function aiCrawlers(): array
    {
        $saved = $this->value('robots_ai_crawlers');
        $crawlers = [];

        if (! is_array($saved)) {
            $crawlers = self::AI_CRAWLERS;
        } else {
            foreach ($saved as $row) {
                $agent = is_array($row) && is_string($row['user_agent'] ?? null) ? trim($row['user_agent']) : '';

                if (! self::isValidUserAgent($agent) || self::names($agent, array_keys($crawlers))) {
                    continue;
                }

                $delay = $row['crawl_delay'] ?? null;
                $crawlers[$agent] = is_numeric($delay) && (int) $delay >= 1 ? min((int) $delay, self::MAX_CRAWL_DELAY) : null;
            }
        }

        $blocked = $this->blockedCrawlers();

        return array_filter($crawlers, fn (string $agent): bool => ! self::names($agent, $blocked), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Search crawlers named in the catch-all group, minus any the admin also
     * listed as an AI or blocked crawler, for the same reason as aiCrawlers().
     *
     * @return array<int, string>
     */
    public function searchCrawlers(): array
    {
        $elsewhere = [...array_keys($this->aiCrawlers()), ...$this->blockedCrawlers()];

        return array_values(array_filter(
            self::agentList($this->value('robots_search_crawlers'), self::SEARCH_CRAWLERS),
            fn (string $agent): bool => ! self::names($agent, $elsewhere),
        ));
    }

    /**
     * @return array<int, string>
     */
    public function blockedCrawlers(): array
    {
        return self::agentList($this->value('robots_blocked_crawlers'), self::BLOCKED_CRAWLERS);
    }

    /**
     * The built-in paths an admin unticked.
     *
     * @return array<int, string>
     */
    public function excludedBuiltInPaths(): array
    {
        $excluded = $this->value('robots_excluded_paths');

        if (! is_array($excluded)) {
            return [];
        }

        return array_values(array_intersect(
            array_keys(self::BUILT_IN_DISALLOWED_PATHS),
            array_filter($excluded, is_string(...)),
        ));
    }

    /**
     * The built-in paths still ticked, then the admin's own.
     *
     * @return array<int, string>
     */
    public function disallowedPaths(): array
    {
        return array_values(array_unique([
            ...array_diff(array_keys(self::BUILT_IN_DISALLOWED_PATHS), $this->excludedBuiltInPaths()),
            ...self::pathList($this->value('robots_disallowed_paths')),
        ]));
    }

    /**
     * Exceptions to disallowedPaths(): the credit score pages an admin opted
     * in to search (CreditScoreIndexing), then any the admin listed. The
     * longer, more specific Allow wins over a shorter Disallow such as
     * `Disallow: /credit-score/` for crawlers that follow the robots.txt
     * standard (RFC 9309).
     *
     * @return array<int, string>
     */
    public function allowedPaths(): array
    {
        return array_values(array_unique([
            ...array_map(
                fn (BureauName $bureau): string => '/credit-score/'.$bureau->slug(),
                CreditScoreIndexing::indexedPages(),
            ),
            ...self::pathList($this->value('robots_allowed_paths')),
        ]));
    }

    /**
     * Extra robots.txt lines an admin added, filtered to the directives
     * robots.txt actually defines.
     */
    public function extraDirectives(): string
    {
        return self::cleanDirectives($this->value('robots_extra_directives'), keepBlankLines: false);
    }

    /**
     * A product token as RFC 9309 defines it, plus digits and dots, which
     * real crawler names use. Never `*`: the catch-all group is always
     * written by the file itself.
     */
    public static function isValidUserAgent(string $agent): bool
    {
        return preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/', $agent) === 1;
    }

    /**
     * A path pattern starts at the site root and cannot hold whitespace or
     * `#`, which starts a comment and would cut the rule short.
     */
    public static function isValidPath(string $path): bool
    {
        return preg_match('/^\/[^\s#\x00-\x1F\x7F]{0,511}$/u', $path) === 1;
    }

    /**
     * The 1-based line numbers that are neither blank, a # comment nor a
     * robots.txt directive.
     *
     * @return array<int, int>
     */
    public static function invalidDirectiveLines(?string $text): array
    {
        $invalid = [];

        foreach (preg_split('/\R/', (string) $text) as $index => $line) {
            $line = trim($line);

            if ($line !== '' && ! self::isDirectiveLine($line)) {
                $invalid[] = $index + 1;
            }
        }

        return $invalid;
    }

    /**
     * The lines of a textarea that are not valid path patterns.
     *
     * @return array<int, string>
     */
    public static function invalidPaths(?string $text): array
    {
        return array_values(array_filter(
            self::lines($text),
            fn (string $path): bool => ! self::isValidPath($path),
        ));
    }

    /**
     * Whether $agent is one of $agents. Crawlers match user-agent names
     * case-insensitively (RFC 9309 §2.2.1).
     *
     * @param  array<int, string>  $agents
     */
    public static function names(string $agent, array $agents): bool
    {
        return in_array(strtolower($agent), array_map(strtolower(...), $agents), true);
    }

    private function value(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->unsaved) ? $this->unsaved[$key] : Setting::get($key, $default);
    }

    /**
     * A saved list of crawler names, without invalid or repeated ones. Never
     * saved falls back to $default; an empty list saved on purpose stays empty.
     *
     * @param  array<int, string>  $default
     * @return array<int, string>
     */
    private static function agentList(mixed $saved, array $default): array
    {
        if (! is_array($saved)) {
            return $default;
        }

        $agents = [];

        foreach ($saved as $agent) {
            $agent = is_string($agent) ? trim($agent) : '';

            if (self::isValidUserAgent($agent) && ! self::names($agent, $agents)) {
                $agents[] = $agent;
            }
        }

        return $agents;
    }

    /**
     * @return array<int, string>
     */
    private static function pathList(mixed $text): array
    {
        return array_values(array_unique(array_filter(
            self::lines(is_string($text) ? $text : null),
            self::isValidPath(...),
        )));
    }

    /**
     * @return array<int, string>
     */
    private static function lines(?string $text): array
    {
        return array_values(array_filter(
            array_map(trim(...), preg_split('/\R/', (string) $text)),
            fn (string $line): bool => $line !== '',
        ));
    }

    private static function isDirectiveLine(string $line): bool
    {
        return str_starts_with($line, '#') || preg_match(self::DIRECTIVE_PATTERN, $line) === 1;
    }

    private static function cleanDirectives(mixed $text, bool $keepBlankLines): string
    {
        if (! is_string($text) || trim($text) === '') {
            return '';
        }

        $kept = collect(preg_split('/\R/', $text))
            ->map(fn (string $line): string => trim($line))
            ->filter(fn (string $line): bool => ($keepBlankLines && $line === '') || ($line !== '' && self::isDirectiveLine($line)))
            ->implode("\n");

        return trim((string) preg_replace('/\n{3,}/', "\n\n", $kept));
    }
}
