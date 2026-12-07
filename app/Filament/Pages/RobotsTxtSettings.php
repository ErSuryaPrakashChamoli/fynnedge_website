<?php

namespace App\Filament\Pages;

use App\Enums\RobotsTxtMode;
use App\Filament\Clusters\Concerns\BelongsToAdminModule;
use App\Models\Setting;
use App\Support\Seo\CrawlerPolicy;
use App\Support\Seo\RobotsTxt;
use App\Support\Seo\SearchEngineIndexing;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\HtmlString;

/**
 * Everything /robots.txt says, edited in one place: either built from the
 * crawler lists and private paths below (CrawlerPolicy), or written by hand.
 * The preview renders through the same RobotsTxt::render() as the live route,
 * so what the admin sees is what crawlers get.
 *
 * Two things stay outside this page on purpose. The sitewide indexing switch
 * lives on SEO & Tracking because it also drives every page's robots meta,
 * the X-Robots-Tag header and the sitemap; while it is off, the file is a
 * blanket `Disallow: /` whatever is saved here. Which credit score pages are
 * allowed lives on Credit Score Page, beside the rest of that page's search
 * settings.
 *
 * Its own page, with its own Shield permission (`View:RobotsTxtSettings`),
 * because one wrong line here can take the whole site out of search.
 */
class RobotsTxtSettings extends Page
{
    use BelongsToAdminModule;

    protected string $view = 'filament.pages.robots-txt-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'robots.txt';

    protected static ?string $title = 'robots.txt';

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('View:RobotsTxtSettings');
    }

    public function mount(): void
    {
        $this->fillForm();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Callout::make('Search engines are kept off the whole website')
                    ->key('indexingOff')
                    ->description(fn (): string => SearchEngineIndexing::forcedOffByEnvironment()
                        ? 'This server\'s configuration (SEO_INDEXING_ENABLED=false) switches search engine indexing off, so /robots.txt tells every crawler "Disallow: /", whatever this page says. That is how staging and development servers stay out of search results.'
                        : 'Search engine indexing is switched off under SEO & Tracking, so /robots.txt tells every crawler "Disallow: /", whatever this page says. What you save here is kept and takes effect once indexing is switched back on.')
                    ->status('danger')
                    ->actions([
                        Action::make('openSeoSettings')
                            ->label('Open SEO & Tracking')
                            ->url(fn (): string => SeoAnalytics::getUrl())
                            ->visible(fn (): bool => SeoAnalytics::canAccess() && ! SearchEngineIndexing::forcedOffByEnvironment()),
                    ])
                    ->visible(fn (): bool => ! SearchEngineIndexing::enabled()),

                Callout::make('A robots.txt file on the server is being served instead of this one')
                    ->key('staticFile')
                    ->description('The web server finds the file public/robots.txt before it ever asks the website, so nothing saved on this page reaches search engines until that file is deleted. To keep any of its rules, copy its text into the editor and save before you delete it.')
                    ->status('warning')
                    ->actions([
                        Action::make('copyStaticFile')
                            ->label('Copy its text into the editor')
                            ->action(fn () => $this->copyStaticFileIntoEditor()),
                        Action::make('deleteStaticFile')
                            ->label('Delete the file')
                            ->color('danger')
                            ->requiresConfirmation()
                            ->modalDescription('Deletes public/robots.txt from the server, so /robots.txt serves what this page says. Copy its text into the editor and save first if you want to keep any of it. This cannot be undone.')
                            ->action(fn () => $this->deleteStaticFile()),
                    ])
                    ->visible(fn (): bool => RobotsTxt::staticFileExists()),

                Section::make('How the file is made')
                    ->components([
                        Radio::make('robots_mode')
                            ->hiddenLabel()
                            ->options(RobotsTxtMode::class)
                            ->required()
                            ->live(),
                    ]),

                ...$this->generatedSections(),

                Section::make('Your robots.txt')
                    ->description('Served exactly as written. Each line must be blank, a # comment or a robots.txt rule.')
                    ->visible(fn (Get $get): bool => self::isCustom($get))
                    ->components([
                        Callout::make('This file does not tell crawlers where the sitemap is')
                            ->description(fn (): string => 'Add the line "Sitemap: '.route('sitemap').'" so search engines find every page, including new ones.')
                            ->status('warning')
                            ->visible(fn (Get $get): bool => filled($get('robots_custom_content')) && preg_match('/^\s*sitemap\s*:/im', (string) $get('robots_custom_content')) !== 1),
                        Textarea::make('robots_custom_content')
                            ->label('File contents')
                            ->rows(20)
                            ->maxLength(50000)
                            ->required(fn (Get $get): bool => self::isCustom($get))
                            ->extraInputAttributes(['class' => 'font-mono text-sm', 'spellcheck' => 'false'])
                            ->placeholder("User-agent: *\nDisallow: /admin\n\nSitemap: ".route('sitemap'))
                            ->live(onBlur: true)
                            ->hintAction(
                                Action::make('startFromGenerated')
                                    ->label('Start from the generated file')
                                    ->icon(Heroicon::OutlinedArrowPath)
                                    ->requiresConfirmation()
                                    ->modalDescription('Replaces everything in the editor with the file the generated settings build today. Nothing changes on the website until you press Save.')
                                    ->action(fn (Get $get, Set $set) => $set('robots_custom_content', RobotsTxt::generated(self::policyFrom($get)))),
                            )
                            ->rules([fn (): Closure => self::directivesRule(requireUserAgent: true)]),
                    ]),

                Section::make('Preview')
                    ->description('Exactly what crawlers will read at /robots.txt once you save. It updates as you edit.')
                    ->components([
                        Text::make(fn (Get $get): HtmlString => new HtmlString(
                            '<pre class="max-h-96 overflow-auto rounded-lg bg-gray-950 p-4 font-mono text-xs leading-5 text-gray-100" data-robots-preview>'
                            .e(RobotsTxt::render(self::policyFrom($get)))
                            .'</pre>',
                        )),
                    ]),
            ]);
    }

    /**
     * @return array<int, Section>
     */
    private function generatedSections(): array
    {
        $generated = fn (Get $get): bool => ! self::isCustom($get);

        return [
            Section::make('Search engines')
                ->description('Search engines crawl every public page, apart from the private paths further down. To keep them off the whole site, switch indexing off under SEO & Tracking instead.')
                ->visible($generated)
                ->components([
                    TagsInput::make('robots_search_crawlers')
                        ->label('Search engine crawlers')
                        ->placeholder('Add a crawler, e.g. DuckDuckBot')
                        ->helperText('Named in the file for clarity. Any crawler not named anywhere on this page follows the same rules.')
                        ->live()
                        ->rules([
                            fn (): Closure => self::crawlerNamesRule(),
                            fn (Get $get): Closure => self::notAlsoListedRule([
                                'the AI crawlers' => self::aiAgentsIn($get),
                                'the blocked crawlers' => (array) ($get('robots_blocked_crawlers') ?? []),
                            ]),
                        ]),
                ]),

            Section::make('AI and answer engines')
                ->description('Controlled separately from search engines: the site can rank in Google and Bing while opting out of AI training and answer engines.')
                ->visible($generated)
                ->components([
                    Toggle::make('robots_ai_crawlers_allowed')
                        ->label('Allow AI and answer-engine crawlers')
                        ->helperText('Off writes "Disallow: /" for every crawler in the list below. Googlebot and Bingbot keep crawling either way.')
                        ->live(),
                    Repeater::make('robots_ai_crawlers')
                        ->label('AI crawlers')
                        ->table([
                            TableColumn::make('Crawler name')->markAsRequired(),
                            TableColumn::make('Crawl delay (seconds)')->width('14rem'),
                        ])
                        ->schema([
                            TextInput::make('user_agent')
                                ->required()
                                ->maxLength(64)
                                ->distinct()
                                ->live(onBlur: true)
                                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                    if (is_string($value) && ! CrawlerPolicy::isValidUserAgent(trim($value))) {
                                        $fail('Use the name the crawler gives itself, such as GPTBot: letters, digits, dots and dashes only, no spaces or "*".');
                                    }
                                }),
                            TextInput::make('crawl_delay')
                                ->integer()
                                ->minValue(1)
                                ->maxValue(CrawlerPolicy::MAX_CRAWL_DELAY)
                                ->placeholder('None')
                                ->live(onBlur: true),
                        ])
                        ->defaultItems(0)
                        ->addActionLabel('Add AI crawler')
                        ->helperText('Crawl delay asks a crawler to wait between requests. Only some crawlers honour it; leave it blank for the rest.')
                        ->live()
                        ->rules([fn (Get $get): Closure => self::notAlsoListedRule(
                            ['the blocked crawlers' => (array) ($get('robots_blocked_crawlers') ?? [])],
                            agentsOf: self::aiAgentsFrom(...),
                        )]),
                ]),

            Section::make('Blocked crawlers')
                ->description('Kept off the whole website, whatever the settings above say. Use it for crawlers that copy pages into datasets and send no visitors back.')
                ->visible($generated)
                ->components([
                    TagsInput::make('robots_blocked_crawlers')
                        ->label('Blocked crawlers')
                        ->placeholder('Add a crawler, e.g. CCBot')
                        ->live()
                        ->rules([fn (): Closure => self::crawlerNamesRule()]),
                ]),

            Section::make('Private paths')
                ->description('Addresses every crawler is told to stay away from. Path patterns start with "/"; "*" matches anything and a "$" at the end means "ends here".')
                ->visible($generated)
                ->components([
                    CheckboxList::make('robots_builtin_paths')
                        ->label('Built-in private paths')
                        ->helperText('Ticked paths are disallowed for every crawler. Untick one only if crawlers really should visit it. Paths added to the website later are ticked automatically.')
                        ->options(array_combine(array_keys(CrawlerPolicy::BUILT_IN_DISALLOWED_PATHS), array_keys(CrawlerPolicy::BUILT_IN_DISALLOWED_PATHS)))
                        ->descriptions(CrawlerPolicy::BUILT_IN_DISALLOWED_PATHS)
                        ->columns(2)
                        ->bulkToggleable()
                        ->live(),
                    Callout::make('Crawlers may now visit private addresses')
                        ->description(fn (Get $get): string => 'Unticked: '.implode(', ', self::excludedFrom($get('robots_builtin_paths'))).'. Each was disallowed for a reason, shown beside it above.')
                        ->status('warning')
                        ->visible(fn (Get $get): bool => self::excludedFrom($get('robots_builtin_paths')) !== []),
                    Textarea::make('robots_disallowed_paths')
                        ->label('More paths to disallow')
                        ->rows(4)
                        ->maxLength(10000)
                        ->placeholder("/private-campaign/\n/*?utm_source=")
                        ->helperText('One path per line.')
                        ->extraInputAttributes(['class' => 'font-mono text-sm', 'spellcheck' => 'false'])
                        ->live(onBlur: true)
                        ->rules([fn (): Closure => self::pathsRule()]),
                    Textarea::make('robots_allowed_paths')
                        ->label('Paths to allow inside a disallowed folder')
                        ->rows(3)
                        ->maxLength(10000)
                        ->placeholder('/journey/start-here')
                        ->helperText('One path per line. A longer, more exact path wins over a shorter disallowed one. The credit score pages opted in to search are added for you (Website Settings → Credit Score Page).')
                        ->extraInputAttributes(['class' => 'font-mono text-sm', 'spellcheck' => 'false'])
                        ->live(onBlur: true)
                        ->rules([fn (): Closure => self::pathsRule()]),
                ]),

            Section::make('Extra directives')
                ->description('Added to the end of the generated file, for anything the settings above do not cover, such as a group of rules for one crawler.')
                ->visible($generated)
                ->collapsible()
                ->components([
                    Textarea::make('robots_extra_directives')
                        ->label('Additional directives')
                        ->rows(5)
                        ->maxLength(4000)
                        ->placeholder("User-agent: SomeBot\nDisallow: /private-campaign")
                        ->helperText('One directive per line: User-agent, Allow, Disallow, Crawl-delay, Sitemap, Host, Clean-param or a # comment.')
                        ->extraInputAttributes(['class' => 'font-mono text-sm', 'spellcheck' => 'false'])
                        ->live(onBlur: true)
                        ->rules([fn (): Closure => self::directivesRule(requireUserAgent: false)]),
                ]),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        /*
         * Hidden sections are not dehydrated, so writing only what the form
         * returned keeps the generated settings while the admin works in the
         * hand-written file, and the other way round.
         */
        if (array_key_exists('robots_builtin_paths', $state)) {
            $state['robots_excluded_paths'] = self::excludedFrom($state['robots_builtin_paths']);
        }

        foreach (array_intersect_key($state, array_flip(CrawlerPolicy::SETTING_KEYS)) as $key => $value) {
            Setting::set($key, self::storable($key, $value));
        }

        Notification::make()
            ->title('robots.txt saved')
            ->body('Crawlers read the new file on their next visit.')
            ->success()
            ->send();
    }

    /**
     * Every setting back to the built-in defaults, apart from the hand-written
     * file: it is kept, but no longer served.
     */
    public function resetToDefaults(): void
    {
        foreach (array_diff(CrawlerPolicy::SETTING_KEYS, ['robots_custom_content']) as $key) {
            Setting::set($key, null);
        }

        $this->fillForm();

        Notification::make()->title('robots.txt reset to the built-in defaults')->success()->send();
    }

    public function copyStaticFileIntoEditor(): void
    {
        $contents = is_file(RobotsTxt::staticFilePath()) ? File::get(RobotsTxt::staticFilePath()) : null;

        if (! is_string($contents)) {
            Notification::make()->title('There is no robots.txt file on the server any more')->warning()->send();

            return;
        }

        $this->data['robots_mode'] = RobotsTxtMode::Custom->value;
        $this->data['robots_custom_content'] = $contents;

        Notification::make()
            ->title('Copied into the editor')
            ->body('Check it, press Save, then delete the file so the website can serve it.')
            ->success()
            ->send();
    }

    public function deleteStaticFile(): void
    {
        if (! RobotsTxt::staticFileExists()) {
            Notification::make()->title('The file was already gone')->success()->send();

            return;
        }

        if (! File::delete(RobotsTxt::staticFilePath())) {
            Notification::make()
                ->title('The file could not be deleted')
                ->body('The website is not allowed to delete files on this server. Ask whoever manages the server to delete public/robots.txt.')
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        Notification::make()->title('public/robots.txt deleted')->body('/robots.txt now serves what this page says.')->success()->send();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('openRobotsTxt')
                ->label('Open /robots.txt')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(route('robots'))
                ->openUrlInNewTab(),
            Action::make('reset')
                ->label('Reset to defaults')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('The crawler lists, private paths and extra directives go back to the built-in defaults, and the file is generated again. A hand-written file is kept but no longer served. This cannot be undone.')
                // A closure, not ->action('resetToDefaults'): a string action is rendered as a plain wire:click, which skips the confirmation.
                ->action(fn () => $this->resetToDefaults()),
            Action::make('save')
                ->label('Save')
                ->action('save'),
        ];
    }

    private function fillForm(): void
    {
        $policy = CrawlerPolicy::saved();

        $this->form->fill([
            'robots_mode' => $policy->mode()->value,
            'robots_custom_content' => Setting::get('robots_custom_content'),
            'robots_search_crawlers' => $policy->searchCrawlers(),
            'robots_ai_crawlers_allowed' => $policy->aiCrawlersAllowed(),
            'robots_ai_crawlers' => collect($policy->aiCrawlers())
                ->map(fn (?int $delay, string $agent): array => ['user_agent' => $agent, 'crawl_delay' => $delay])
                ->values()
                ->all(),
            'robots_blocked_crawlers' => $policy->blockedCrawlers(),
            'robots_builtin_paths' => array_values(array_diff(array_keys(CrawlerPolicy::BUILT_IN_DISALLOWED_PATHS), $policy->excludedBuiltInPaths())),
            'robots_disallowed_paths' => Setting::get('robots_disallowed_paths'),
            'robots_allowed_paths' => Setting::get('robots_allowed_paths'),
            'robots_extra_directives' => Setting::get('robots_extra_directives'),
        ]);
    }

    private static function isCustom(Get $get): bool
    {
        return $get->enum('robots_mode', RobotsTxtMode::class, isNullable: true) === RobotsTxtMode::Custom;
    }

    /**
     * The policy as the form stands, saved or not, for the preview.
     */
    private static function policyFrom(Get $get): CrawlerPolicy
    {
        return new CrawlerPolicy([
            'robots_mode' => $get->enum('robots_mode', RobotsTxtMode::class, isNullable: true),
            'robots_custom_content' => $get('robots_custom_content'),
            'robots_search_crawlers' => (array) ($get('robots_search_crawlers') ?? []),
            'robots_ai_crawlers_allowed' => (bool) $get('robots_ai_crawlers_allowed'),
            'robots_ai_crawlers' => array_values((array) ($get('robots_ai_crawlers') ?? [])),
            'robots_blocked_crawlers' => (array) ($get('robots_blocked_crawlers') ?? []),
            'robots_excluded_paths' => self::excludedFrom($get('robots_builtin_paths')),
            'robots_disallowed_paths' => $get('robots_disallowed_paths'),
            'robots_allowed_paths' => $get('robots_allowed_paths'),
            'robots_extra_directives' => $get('robots_extra_directives'),
        ]);
    }

    /**
     * The built-in paths left unticked. Only these are stored, so a built-in
     * path added later is disallowed without anyone saving this page again.
     *
     * @return array<int, string>
     */
    private static function excludedFrom(mixed $ticked): array
    {
        return array_values(array_diff(
            array_keys(CrawlerPolicy::BUILT_IN_DISALLOWED_PATHS),
            array_filter((array) $ticked, is_string(...)),
        ));
    }

    /**
     * @return array<int, string>
     */
    private static function aiAgentsIn(Get $get): array
    {
        return self::aiAgentsFrom($get('robots_ai_crawlers'));
    }

    /**
     * @return array<int, string>
     */
    private static function aiAgentsFrom(mixed $rows): array
    {
        return array_values(array_filter(array_map(
            fn (mixed $row): ?string => is_array($row) && is_string($row['user_agent'] ?? null) ? trim($row['user_agent']) : null,
            (array) $rows,
        )));
    }

    private static function storable(string $key, mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $key === 'robots_ai_crawlers' => array_map(fn (array $row): array => [
                'user_agent' => trim((string) $row['user_agent']),
                'crawl_delay' => filled($row['crawl_delay'] ?? null) ? (int) $row['crawl_delay'] : null,
            ], array_values((array) $value)),
            is_array($value) => array_values($value),
            is_string($value) => trim($value) === '' ? null : $value,
            default => $value,
        };
    }

    private static function crawlerNamesRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $invalid = array_filter((array) $value, fn (mixed $agent): bool => ! is_string($agent) || ! CrawlerPolicy::isValidUserAgent(trim($agent)));

            if ($invalid !== []) {
                $fail('"'.implode('", "', array_map(fn (mixed $agent): string => is_string($agent) ? $agent : '?', $invalid)).'" is not a crawler name. Use the name the crawler gives itself, such as GPTBot: letters, digits, dots and dashes only, no spaces or "*".');
            }
        };
    }

    /**
     * robots.txt merges every group that names a crawler, so a crawler in two
     * lists gets both groups' rules and the most permissive one wins. Each
     * crawler belongs in one list.
     *
     * @param  array<string, array<int, string>>  $otherLists  list label => crawler names
     * @param  (Closure(mixed): array<int, string>)|null  $agentsOf  reads the crawler names out of this field's state
     */
    private static function notAlsoListedRule(array $otherLists, ?Closure $agentsOf = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($otherLists, $agentsOf): void {
            $agents = $agentsOf ? $agentsOf($value) : array_filter((array) $value, is_string(...));

            foreach ($otherLists as $label => $others) {
                $clashes = array_filter($agents, fn (string $agent): bool => CrawlerPolicy::names($agent, $others));

                if ($clashes !== []) {
                    $fail(implode(', ', $clashes).' is also listed under '.$label.'. Keep each crawler in one list.');

                    return;
                }
            }
        };
    }

    private static function pathsRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $invalid = CrawlerPolicy::invalidPaths(is_string($value) ? $value : null);

            if ($invalid !== []) {
                $fail('Each line must be one path starting with "/", without spaces or "#". Check '.implode(', ', array_slice($invalid, 0, 5)).'.');
            }
        };
    }

    private static function directivesRule(bool $requireUserAgent): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($requireUserAgent): void {
            $text = is_string($value) ? $value : '';
            $invalid = CrawlerPolicy::invalidDirectiveLines($text);

            if ($invalid !== []) {
                $lines = array_slice($invalid, 0, 5);
                $fail((count($lines) === 1 ? 'Line '.$lines[0].' is' : 'Lines '.implode(', ', $lines).' are').' not a robots.txt rule. Each line must be blank, a # comment, or start with User-agent, Allow, Disallow, Crawl-delay, Sitemap, Host or Clean-param followed by a colon.');

                return;
            }

            if ($requireUserAgent && trim($text) !== '' && preg_match('/^\s*user-agent\s*:/im', $text) !== 1) {
                $fail('The file needs at least one "User-agent" line. Crawlers ignore every rule that is not under one.');
            }
        };
    }
}
