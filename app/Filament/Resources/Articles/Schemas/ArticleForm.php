<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Enums\ImageButtonPosition;
use App\Enums\LoanCategory;
use App\Enums\PublishStatus;
use App\Filament\Resources\Authors\AuthorResource;
use App\Filament\Schemas\HindiTranslationSection;
use App\Filament\Schemas\HtmlBodyEditor;
use App\Filament\Schemas\SeoFormSection;
use App\Models\Article;
use App\Models\Author;
use App\Models\PromoBar;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Overview')
                    ->columns(2)
                    ->components([
                        TextInput::make('title')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $state, callable $set) => $set('slug', Str::slug($state))),
                        TextInput::make('slug')
                            ->required()
                            ->unique(Article::class, 'slug', ignoreRecord: true),
                        TextInput::make('excerpt')
                            ->maxLength(160)
                            ->columnSpanFull(),
                        Select::make('author_id')
                            ->label('Author')
                            ->relationship(
                                'author',
                                'name',
                                // Active authors, plus the current one even if since deactivated.
                                fn (Builder $query, ?Article $record): Builder => $query
                                    ->where(fn (Builder $query): Builder => $query->where('is_active', true)->when($record?->author_id, fn (Builder $query, int $id): Builder => $query->orWhere('id', $id)))
                                    ->orderBy('name'),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Author $author): string => $author->name.($author->designation ? ' — '.$author->designation : '').($author->is_active ? '' : ' (inactive)'))
                            ->placeholder('No byline')
                            ->searchable()
                            ->preload()
                            ->helperText(fn (): string => Author::query()->active()->exists()
                                ? 'Shown as a byline with photo, and in an "About the author" box.'
                                : 'No authors yet — add them under Blog & Content → Authors.')
                            ->suffixAction(
                                Action::make('manageAuthors')
                                    ->icon(Heroicon::OutlinedUserPlus)
                                    ->tooltip('Manage authors')
                                    ->url(fn (): string => AuthorResource::getUrl('index'))
                                    ->openUrlInNewTab()
                                    ->visible(fn (): bool => AuthorResource::canAccess()),
                            ),
                        FileUpload::make('image_path')
                            ->label('Cover image')
                            ->image()
                            ->disk('public')
                            ->directory('articles')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(5120)
                            ->helperText('Optional. Shown on the resources card and at the top of the article. Recommended 1600 × 900px (16:9), JPG/PNG/WebP up to 5MB. To place images within the text, use the attach button in the editor toolbar below.'),
                        TextInput::make('image_alt')
                            ->label('Cover image alt text')
                            ->maxLength(255)
                            ->helperText('Describe the image for screen readers and search engines.'),
                        Fieldset::make('Button on cover image')
                            ->columns(2)
                            ->columnSpanFull()
                            ->components([
                                TextInput::make('image_button_label')
                                    ->label('Button text')
                                    ->placeholder('Check eligibility')
                                    ->maxLength(40)
                                    ->requiredWith('image_button_url')
                                    ->helperText('Optional. Shown on the cover image, on the blog card and the article page. Needs a cover image.'),
                                TextInput::make('image_button_url')
                                    ->label('Button link')
                                    ->maxLength(255)
                                    ->requiredWith('image_button_label')
                                    ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                                        if (filled($value) && ! PromoBar::isSafeCtaUrl($value)) {
                                            $fail('The button link must start with https://, http://, /, tel: or mailto:.');
                                        }
                                    })
                                    ->helperText('A site path like /eligibility, a full URL, tel:+91… or mailto:….'),
                                Select::make('image_button_position')
                                    ->label('Button position')
                                    ->options(ImageButtonPosition::class)
                                    ->default(ImageButtonPosition::BottomRight)
                                    ->selectablePlaceholder(false)
                                    ->required(),
                                Toggle::make('image_button_opens_new_tab')
                                    ->label('Open the link in a new tab')
                                    ->inline(false),
                            ]),
                        Select::make('category')
                            ->options(LoanCategory::class)
                            ->helperText('Leave blank to show as a general resource across all loan types.'),
                        Select::make('status')
                            ->options(PublishStatus::class)
                            ->default(PublishStatus::Draft)
                            ->required()
                            ->live(),
                        Toggle::make('show_on_home')
                            ->label('Show on home page')
                            ->default(true)
                            ->helperText('When on, this article can appear in the home page\'s "Latest articles" section (the 3 newest published ones are shown).'),
                        DateTimePicker::make('published_at')
                            ->visible(fn (callable $get) => $get('status') === PublishStatus::Published->value),
                        DateTimePicker::make('expires_at')
                            ->helperText('Optional. The article stops appearing publicly after this time.'),
                    ]),

                Section::make('Content')
                    ->components(HtmlBodyEditor::make('body', attachmentsDirectory: 'articles/inline')),

                SeoFormSection::make(),

                HindiTranslationSection::make([
                    TextInput::make('title_hi')
                        ->label('Title (Hindi)'),
                    TextInput::make('excerpt_hi')
                        ->label('Excerpt (Hindi)')
                        ->maxLength(240),
                    TextInput::make('image_alt_hi')
                        ->label('Cover image alt text (Hindi)')
                        ->maxLength(500),
                    TextInput::make('image_button_label_hi')
                        ->label('Cover image button text (Hindi)')
                        ->maxLength(60),
                    ...HtmlBodyEditor::make('body_hi', attachmentsDirectory: 'articles/inline', label: 'Body (Hindi)'),
                ]),
            ]);
    }
}
