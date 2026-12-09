<?php

namespace App\Filament\Resources\CreditScorePages\Schemas;

use App\Filament\Pages\CreditScorePageSettings;
use App\Filament\Schemas\ContentSectionsRepeater;
use App\Filament\Schemas\HindiTranslationSection;
use App\Filament\Schemas\HtmlBodyEditor;
use App\Filament\Schemas\SeoFormSection;
use App\Models\CreditScorePage;
use App\Modules\CreditScore\Enums\BureauName;
use App\Support\Pages\CreditScoreIndexing;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CreditScorePageForm
{
    /**
     * The tools long-form SEO copy needs: H1 to H3 and paragraphs, lists,
     * tables, links, images (uploaded with alt text) and dividers. The public
     * page's .rich-text styles already cover every one of them.
     *
     * @var list<list<string>>
     */
    public const TOOLBAR = [
        ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
        ['paragraph', 'h1', 'h2', 'h3'],
        ['alignStart', 'alignCenter', 'alignEnd'],
        ['bulletList', 'orderedList', 'blockquote', 'horizontalRule'],
        ['table', 'attachFiles'],
        ['clearFormatting', 'undo', 'redo'],
    ];

    /**
     * Images inserted in the content are uploaded here, on the public disk.
     */
    public const ATTACHMENTS_DIRECTORY = 'credit-score-pages';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('bureau')
                    ->label('Credit score page')
                    ->options(collect(BureauName::cases())->mapWithKeys(
                        fn (BureauName $bureau): array => [$bureau->value => $bureau->getLabel().' — /credit-score/'.$bureau->value],
                    ))
                    ->required()
                    ->unique(CreditScorePage::class, 'bureau', ignoreRecord: true)
                    ->helperText('Which credit score page this content appears on. Each page has its own content — the CIBIL and Experian pages are edited separately.'),
                Section::make('SEO content')
                    ->description('Shown below the credit score check on this page, under its own heading. Leave the content empty to hide the section, and use "Add section" below it for more sections. The headline and introduction above the check are under Website Settings → Credit Score Page. Changes go live immediately.')
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('title')
                            ->label('Section heading')
                            ->helperText('Optional — leave blank to use the default heading, e.g. "About the CIBIL score".'),
                        ...self::contentEditor('body', 'Content'),
                        ContentSectionsRepeater::make('sections', self::ATTACHMENTS_DIRECTORY, self::TOOLBAR),
                    ]),
                Section::make('Search engine indexing')
                    ->columnSpanFull()
                    ->visible(fn (string $operation): bool => $operation === 'edit' && CreditScorePageSettings::canAccess())
                    ->components([
                        Toggle::make('indexable')
                            ->label('Allow search engines to index this page')
                            ->dehydrated(false)
                            ->afterStateHydrated(fn (Toggle $component, ?CreditScorePage $record): Toggle => $component->state(
                                $record?->bureau !== null && CreditScoreIndexing::isIndexable($record->bureau),
                            ))
                            ->helperText('Off by default: the page then tells search engines not to index it, robots.txt blocks it and the sitemap leaves it out, so the content and SEO on this screen cannot help it rank. This is the same switch as on Website Settings → Credit Score Page. The sitewide switch under Website Settings → SEO & Tracking still overrides it.'),
                    ]),
                SeoFormSection::make(editsRobots: false)
                    ->description('This page\'s meta tags. Leave the SEO title or meta description blank to use the ones under Website Settings → Credit Score Page. A Page SEO entry for this exact URL still wins over both.')
                    ->collapsed(false),
                HindiTranslationSection::make([
                    TextInput::make('title_hi')
                        ->label('Section heading (Hindi)'),
                    ...self::contentEditor('body_hi', 'Content (Hindi)'),
                    ContentSectionsRepeater::make('sections_hi', self::ATTACHMENTS_DIRECTORY, self::TOOLBAR, hindi: true),
                ]),
            ]);
    }

    /**
     * The shared visual editor with its "Edit as HTML" mode (HtmlBodyEditor),
     * given a taller writing area and the SEO toolbar above.
     *
     * @return array<int, Toggle|CodeEditor|RichEditor>
     */
    private static function contentEditor(string $field, string $label): array
    {
        $components = HtmlBodyEditor::make($field, attachmentsDirectory: self::ATTACHMENTS_DIRECTORY, label: $label);

        foreach ($components as $component) {
            if ($component instanceof RichEditor) {
                $component
                    ->toolbarButtons(self::TOOLBAR)
                    ->extraInputAttributes(['style' => 'min-height: 32rem'])
                    ->helperText('The page already has its main H1 heading at the top, so start sections with H2 and use H3 below them. Link to other pages with a site path such as /loans/personal-loan, or to other websites with a full https:// address. Give every image alt text.');
            }
        }

        return $components;
    }
}
