<?php

namespace App\Filament\Schemas;

use App\Support\Pages\PageSections;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;

class ContentSectionsRepeater
{
    /**
     * The longest English section heading. The Hindi one gets 1.5 times as
     * many characters, as every Hindi admin field does.
     */
    public const HEADING_MAX_LENGTH = 150;

    public const MAIN_CONTENT_LABEL = 'Main content (the heading and content above)';

    /**
     * The "Add section" list of extra content sections, saved to a json column
     * as a list of `{heading, body}` (see HasContentSections). The page shows
     * them in this order around its main content, each under its own H2. A
     * whole section (heading and content together) moves up or down with the
     * arrow buttons on its header, or by dragging it.
     *
     * The English list always holds one "Main content" item, the PageSections
     * marker: it has no fields and cannot be deleted, and moving it moves the
     * page's main heading and content among the sections. A list saved before
     * the marker existed gets it at the top, where the main content was. The
     * Hindi list never shows it: Hindi follows the English placement.
     *
     * The body is the visual editor only: HtmlBodyEditor's "Edit as HTML" mode
     * reads the editor's raw value through the one instance it built, which a
     * repeater item's copy does not share. Images go to the public disk for
     * the reason HtmlBodyEditor gives. The Hindi list is never required, like
     * every Hindi field.
     *
     * @param  list<list<string>>|null  $toolbar  null keeps the editor's default toolbar
     */
    public static function make(string $field = 'sections', string $attachmentsDirectory = 'rich-content', ?array $toolbar = null, bool $hindi = false): Repeater
    {
        $isSection = fn (Get $get): bool => ! $get(PageSections::MAIN_CONTENT_KEY);

        $body = RichEditor::make('body')
            ->label($hindi ? 'Content (Hindi)' : 'Content')
            ->required(! $hindi)
            ->visible($isSection)
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsDirectory($attachmentsDirectory)
            ->fileAttachmentsVisibility('public')
            ->extraInputAttributes(['style' => 'min-height: 16rem'])
            ->helperText($hindi ? null : 'The section heading above is already an H2, so use H3 for headings inside this content.')
            ->when($toolbar !== null, fn (RichEditor $editor): RichEditor => $editor->toolbarButtons($toolbar))
            ->columnSpanFull();

        $mainContentMarker = $hindi ? [] : [
            Hidden::make(PageSections::MAIN_CONTENT_KEY)
                ->dehydrated(fn (mixed $state): bool => (bool) $state)
                ->dehydrateStateUsing(fn (): bool => true),
            Text::make('The heading and content above show here on the page. Move this item with the ↑ ↓ arrows to show them higher or lower among your sections.')
                ->visible(fn (Get $get): bool => ! $isSection($get)),
        ];

        return Repeater::make($field)
            ->label($hindi ? 'More sections (Hindi)' : 'More sections')
            ->helperText($hindi
                ? 'Leave empty to show the English sections to Hindi visitors. Hindi sections follow the English order, and the main content sits where it does in the English list.'
                : 'Add as many sections as you need. They show on the page in this order. Use the ↑ ↓ arrows on a section to move the whole section up or down — "Main content" moves the heading and content above the same way. Collapse the sections to see the order at a glance. A section with no content is not shown.')
            ->addActionLabel('Add section')
            ->defaultItems(0)
            ->reorderableWithButtons()
            ->collapsible()
            ->itemLabel(fn (array $state): ?string => match (true) {
                PageSections::isMainContent($state) => self::MAIN_CONTENT_LABEL,
                filled($state['heading'] ?? null) => (string) $state['heading'],
                default => null,
            })
            ->afterStateHydrated(function (Repeater $component) use ($hindi): void {
                // Replaces the repeater's own hook, so its item keys are made first.
                $component->hydrateItems();
                $component->rawState(self::placeMainContentMarker($component, $hindi));
            })
            ->deleteAction(fn (Action $action): Action => $action->visible(
                fn (array $arguments, Repeater $component): bool => $component->isDeletable()
                    && ! PageSections::isMainContent($component->getRawState()[$arguments['item'] ?? ''] ?? null),
            ))
            ->components([
                ...$mainContentMarker,
                TextInput::make('heading')
                    ->label($hindi ? 'Section heading (Hindi)' : 'Section heading')
                    ->helperText($hindi ? null : 'Optional — leave blank to show the content without a heading.')
                    ->maxLength($hindi ? (int) ceil(self::HEADING_MAX_LENGTH * 1.5) : self::HEADING_MAX_LENGTH)
                    ->visible($isSection)
                    ->live(onBlur: true),
                $body,
            ])
            ->columnSpanFull();
    }

    /**
     * The hydrated items with exactly one main content marker in the English
     * list (kept where it was saved, else added at the top), and none in the
     * Hindi list.
     *
     * @return array<array-key, mixed>
     */
    private static function placeMainContentMarker(Repeater $component, bool $hindi): array
    {
        $items = $component->getRawState() ?? [];
        $markers = array_filter($items, PageSections::isMainContent(...));

        if ($hindi) {
            return array_diff_key($items, $markers);
        }

        if ($markers !== []) {
            return array_diff_key($items, array_slice($markers, 1, preserve_keys: true));
        }

        $key = $component->generateUuid();

        return $key === null
            ? [PageSections::mainContentMarker(), ...array_values($items)]
            : [$key => PageSections::mainContentMarker()] + $items;
    }
}
