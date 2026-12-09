<?php

namespace App\Models\Concerns;

use App\Support\Pages\PageSections;
use Illuminate\Support\Collection;

/**
 * For a page row whose admin can add extra content sections around the page's
 * main "About" content: a `sections` json column (cast to array) holding a
 * list of `{heading, body}`, with a `sections_hi` twin that HasTranslations
 * serves to Hindi visitors. The English list may also hold the main content
 * marker (PageSections), which says where the main content sits among the
 * sections; without one the main content comes first.
 *
 * @property array<int, mixed>|null $sections
 */
trait HasContentSections
{
    /**
     * Whether rich-editor HTML holds anything a visitor would see once the
     * editor's empty markup (`<p></p>`, `&nbsp;`) is stripped. Images, embeds
     * and tables count as content on their own.
     */
    public static function hasVisibleContent(?string $html): bool
    {
        return trim(html_entity_decode(strip_tags((string) $html, '<img><iframe><video><table>')), " \n\r\t\v\0\u{A0}") !== '';
    }

    /**
     * The sections to show above and below the main content, each in the
     * admin's order. Where the main content goes is read from the English
     * list, so Hindi visitors see it in the same place: the Hindi list is
     * split after as many sections as precede the marker in English. A
     * section without visible content is left out, and a blank heading
     * becomes null so the page shows the content without a heading above it.
     *
     * @return array{sections_before: list<array{heading: ?string, body: string}>, sections_after: list<array{heading: ?string, body: string}>}
     */
    public function sectionsAroundMainContent(): array
    {
        $sections = collect(is_array($this->sections) ? $this->sections : [])
            ->reject(fn (mixed $item): bool => PageSections::isMainContent($item))
            ->values();
        $position = $this->mainContentPosition();

        return [
            'sections_before' => self::visibleSections($sections->take($position)),
            'sections_after' => self::visibleSections($sections->slice($position)),
        ];
    }

    /**
     * How many sections come before the main content in the English list.
     */
    private function mainContentPosition(): int
    {
        $english = $this->castAttribute('sections', $this->getAttributes()['sections'] ?? null);
        $position = 0;

        foreach (is_array($english) ? $english : [] as $item) {
            if (PageSections::isMainContent($item)) {
                return $position;
            }

            $position++;
        }

        return 0;
    }

    /**
     * @param  Collection<int, mixed>  $sections
     * @return list<array{heading: ?string, body: string}>
     */
    private static function visibleSections(Collection $sections): array
    {
        return $sections
            ->filter(fn (mixed $section): bool => is_array($section)
                && is_string($section['body'] ?? null)
                && self::hasVisibleContent($section['body']))
            ->map(fn (array $section): array => [
                'heading' => filled($section['heading'] ?? null) ? trim((string) $section['heading']) : null,
                'body' => $section['body'],
            ])
            ->values()
            ->all();
    }
}
