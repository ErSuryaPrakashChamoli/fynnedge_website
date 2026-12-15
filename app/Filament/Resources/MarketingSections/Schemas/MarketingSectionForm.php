<?php

namespace App\Filament\Resources\MarketingSections\Schemas;

use App\Enums\PublishStatus;
use App\Filament\Schemas\HindiTranslationSection;
use App\Support\Pages\HomeDebtConsolidationContent;
use App\Support\SocialVideos\SocialVideos;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class MarketingSectionForm
{
    private const HINDI_POINTS_HELPER_TEXT = 'Leave empty to show the English list (the built-in points are already in Hindi). Once filled, Hindi visitors see this whole list instead, so include every point.';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('placement')
                    ->required()
                    ->live()
                    ->options([
                        'home_debt_consolidation' => 'Homepage — Debt Consolidation feature (below the hero; shown only while the service is on and its hub page is published)',
                        'home_finance_cta' => 'Homepage — "Not sure which loan fits?" CTA',
                        'home_emi_cta' => 'Homepage — "Plan your EMI" CTA',
                        'home_final_cta' => 'Homepage — closing "Ready to see what you\'re eligible for?" CTA',
                        'home_flexi_hybrid_ticker' => 'Homepage — Flexi Hybrid marquee strip (below header)',
                        'home_quick_enquiry' => 'Homepage — Quick Enquiry box',
                        'loan_enquiry_form' => 'Loan pages — enquiry form (all loan and landing pages)',
                        SocialVideos::SECTION_PLACEMENT => 'Social media videos section — heading and intro (every page it appears on)',
                    ])
                    ->helperText('Where this section appears. Each placement shows its own hardcoded default copy on the website until a section is published here.')
                    ->columnSpanFull(),
                TextInput::make('heading')
                    ->required()
                    ->columnSpanFull()
                    ->helperText(fn (callable $get) => match ($get('placement')) {
                        'home_flexi_hybrid_ticker' => 'Used as the small badge label, e.g. "Our Specialty".',
                        // One row words every loan page, so the placeholder is what
                        // keeps the product's own name in the heading.
                        'loan_enquiry_form' => 'The heading beside the form. Write :product where the loan name should appear, e.g. "Apply for a :product".',
                        'home_quick_enquiry' => 'The heading above the Quick Enquiry box, e.g. "Get Started with a Quick Enquiry".',
                        'home_debt_consolidation' => 'The first line of the heading, e.g. "Paying several EMIs and card bills?"',
                        SocialVideos::SECTION_PLACEMENT => 'The section heading, e.g. "Loan clarity, one reel at a time."',
                        default => null,
                    }),
                TextInput::make('subheading')
                    ->columnSpanFull()
                    ->helperText(fn (callable $get) => match ($get('placement')) {
                        'loan_enquiry_form' => 'The small label above the form itself, e.g. "Instant :product". The rate and loan ceiling below it come from the loan product\'s own fields.',
                        'home_quick_enquiry' => 'The small note under the mobile number field, e.g. "We only need your number to call you back. No forms and no documents at this stage."',
                        SocialVideos::SECTION_PLACEMENT => 'The small badge above the heading, e.g. "As seen on social".',
                        'home_debt_consolidation' => 'The highlighted second line of the heading, e.g. "See whether one loan would really cost you less."',
                        default => null,
                    }),
                Textarea::make('description')
                    ->rows(3)
                    ->columnSpanFull()
                    ->helperText(fn (callable $get) => match ($get('placement')) {
                        'home_flexi_hybrid_ticker' => 'The scrolling marquee text, e.g. "Flexi Hybrid Term Loan (Overdraft) — Bajaj Finance // Tata Capital // Aditya Birla Finance // Piramal Finance".',
                        SocialVideos::SECTION_PLACEMENT => 'The line under the heading. The videos themselves are managed under Content → Social media videos.',
                        'home_debt_consolidation' => 'The paragraph under the heading. Never promise savings: the assessment decides whether consolidating saves money. Leave the button link blank to send visitors to the free assessment.',
                        default => null,
                    }),
                self::bulletPointsRepeater(),
                self::detailPointsRepeater(),
                FileUpload::make('image_path')
                    ->label('Image')
                    ->image()
                    ->disk('public')
                    ->directory('marketing-sections')
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                    ->maxSize(5120)
                    ->helperText('Optional. JPG or PNG, up to 5MB.'),
                TextInput::make('image_alt')
                    ->label('Image alt text')
                    ->helperText('Describes the image for screen readers and search engines.'),
                TextInput::make('cta_label')
                    ->label('Button label')
                    ->helperText(fn (callable $get) => in_array($get('placement'), ['loan_enquiry_form', 'home_quick_enquiry'], true)
                        ? 'The submit button on the enquiry form, e.g. "Submit Enquiry".'
                        : ($get('placement') === SocialVideos::SECTION_PLACEMENT
                            ? 'Optional. A button beside the heading, e.g. "Follow us on Instagram". Shown only when a button link is set too. Follow icons for every profile under Settings → Social media appear automatically.'
                            : null)),
                TextInput::make('cta_url')
                    ->label('Button link')
                    ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                        if ($value && ! preg_match('#^(https?://|/)#i', (string) $value)) {
                            $fail('The button link must start with http://, https:// or /.');
                        }
                    })
                    ->helperText('A full URL, e.g. https://fynnedge.com/loans, or a site-relative path like /eligibility.'),
                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),
                Select::make('status')
                    ->options(PublishStatus::class)
                    ->default(PublishStatus::Draft)
                    ->required()
                    ->live(),
                DateTimePicker::make('published_at')
                    ->helperText('Leave blank to publish immediately once status is Published.')
                    ->visible(fn (callable $get) => $get('status') === PublishStatus::Published->value),
                DateTimePicker::make('expires_at')
                    ->label('Expires at')
                    ->helperText('Optional. The section stops appearing publicly after this time.'),
                HindiTranslationSection::make([
                    TextInput::make('heading_hi')
                        ->label('Heading (Hindi)')
                        ->columnSpanFull()
                        ->helperText(fn (callable $get): ?string => $get('placement') === 'loan_enquiry_form'
                            ? 'Keep :product where the loan name should appear, as in the English heading.'
                            : null),
                    TextInput::make('subheading_hi')
                        ->label('Subheading (Hindi)')
                        ->columnSpanFull()
                        ->helperText(fn (callable $get): ?string => $get('placement') === 'loan_enquiry_form'
                            ? 'Keep :product where the loan name should appear, as in the English subheading.'
                            : null),
                    Textarea::make('description_hi')
                        ->label('Description (Hindi)')
                        ->rows(3)
                        ->columnSpanFull(),
                    self::bulletPointsRepeater(hindi: true),
                    self::detailPointsRepeater(hindi: true),
                    TextInput::make('image_alt_hi')
                        ->label('Image alt text (Hindi)'),
                    TextInput::make('cta_label_hi')
                        ->label('Button label (Hindi)'),
                ])->columns(2),
            ]);
    }

    /**
     * The ✓ bullet points of the homepage Debt Consolidation feature, after
     * the audience line that Debt Consolidation Settings decides.
     */
    private static function bulletPointsRepeater(bool $hindi = false): Repeater
    {
        $maxLength = HomeDebtConsolidationContent::BULLET_POINT_MAX_LENGTH;

        $repeater = Repeater::make($hindi ? 'bullet_points_hi' : 'bullet_points')
            ->label($hindi ? 'Bullet points (Hindi)' : 'Bullet points (✓ list under the paragraph)')
            ->simple(
                TextInput::make('text')
                    ->required()
                    ->maxLength($hindi ? self::hindiMaxLength($maxLength) : $maxLength),
            )
            ->addActionLabel('Add bullet point')
            ->maxItems(HomeDebtConsolidationContent::MAX_POINTS)
            ->reorderableWithButtons()
            ->visible(self::isHomeDebtConsolidation(...))
            ->columnSpanFull();

        if ($hindi) {
            return $repeater->defaultItems(0)->helperText(self::HINDI_POINTS_HELPER_TEXT);
        }

        return self::startWithBuiltInPoints($repeater, HomeDebtConsolidationContent::defaultBulletPoints(), HomeDebtConsolidationContent::bulletPointsToStore(...))
            ->helperText('The ✓ points under the paragraph. The first point, who the service is for, is added automatically from Debt Consolidation Settings, so it is not in this list. Add, change, remove or reorder the rest here. Remove every point to go back to the built-in ones.');
    }

    /**
     * The numbered points in the "Your assessment shows" panel of the
     * homepage Debt Consolidation feature.
     */
    private static function detailPointsRepeater(bool $hindi = false): Repeater
    {
        $titleMaxLength = HomeDebtConsolidationContent::DETAIL_POINT_TITLE_MAX_LENGTH;
        $detailMaxLength = HomeDebtConsolidationContent::DETAIL_POINT_DETAIL_MAX_LENGTH;

        $repeater = Repeater::make($hindi ? 'detail_points_hi' : 'detail_points')
            ->label($hindi ? '"Your assessment shows" points (Hindi)' : '"Your assessment shows" points (numbered list on the right)')
            ->components([
                TextInput::make('title')
                    ->label($hindi ? 'Title (Hindi)' : 'Title')
                    ->required()
                    ->maxLength($hindi ? self::hindiMaxLength($titleMaxLength) : $titleMaxLength)
                    ->live(onBlur: true),
                Textarea::make('detail')
                    ->label($hindi ? 'Detail line (Hindi)' : 'Detail line')
                    ->helperText($hindi ? null : 'Optional. The smaller line under the title.')
                    ->rows(2)
                    ->maxLength($hindi ? self::hindiMaxLength($detailMaxLength) : $detailMaxLength),
            ])
            ->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null) ? (string) $state['title'] : null)
            ->addActionLabel('Add point')
            ->maxItems(HomeDebtConsolidationContent::MAX_POINTS)
            ->reorderableWithButtons()
            ->collapsible()
            ->visible(self::isHomeDebtConsolidation(...))
            ->columnSpanFull();

        if ($hindi) {
            return $repeater->defaultItems(0)->helperText(self::HINDI_POINTS_HELPER_TEXT);
        }

        return self::startWithBuiltInPoints($repeater, HomeDebtConsolidationContent::defaultDetailPoints(), HomeDebtConsolidationContent::detailPointsToStore(...))
            ->helperText('The points in the "Your assessment shows" panel beside the text. They are numbered 1, 2, 3… in this order. Remove every point to go back to the built-in ones.');
    }

    /**
     * Opens an English list with the built-in points while nothing is saved,
     * so an editor adds to them instead of retyping them, and saves a list
     * that is still exactly the built-in points as empty, so the page keeps
     * following the built-in wording and its Hindi.
     *
     * @param  list<mixed>  $builtInPoints
     * @param  Closure(?array<array-key, mixed>): ?array<int, mixed>  $pointsToStore
     */
    private static function startWithBuiltInPoints(Repeater $repeater, array $builtInPoints, Closure $pointsToStore): Repeater
    {
        return $repeater
            ->default($builtInPoints)
            ->afterStateHydrated(function (Repeater $component) use ($builtInPoints): void {
                if (blank($component->getRawState())) {
                    $component->rawState($builtInPoints);
                }

                // Replaces the repeater's own hook, so its items are made here.
                $component->hydrateItems();
            })
            // Replaces the repeater's own mutation, so its items are listed here.
            ->mutateDehydratedStateUsing(fn (Repeater $component, ?array $state): ?array => $pointsToStore($component->dehydrateItems($state)));
    }

    private static function isHomeDebtConsolidation(Get $get): bool
    {
        return $get('placement') === HomeDebtConsolidationContent::PLACEMENT;
    }

    /**
     * Hindi runs longer than its English: 1.5 times the limit, rounded up to 5.
     */
    private static function hindiMaxLength(int $englishMaxLength): int
    {
        return (int) (ceil($englishMaxLength * 1.5 / 5) * 5);
    }
}
