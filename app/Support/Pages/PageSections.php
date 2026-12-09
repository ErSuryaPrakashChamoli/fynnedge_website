<?php

namespace App\Support\Pages;

/**
 * The marker that places a page's main content (its "About" heading and body)
 * among the extra content sections an admin added (HasContentSections). It is
 * stored as an item of its own in the English `sections` list, so moving it up
 * or down in the admin's list moves the main content on the page. The marker
 * holds no text, so Hindi auto-translation leaves it untouched.
 */
final class PageSections
{
    public const MAIN_CONTENT_KEY = 'main_content';

    /**
     * @return array{main_content: true}
     */
    public static function mainContentMarker(): array
    {
        return [self::MAIN_CONTENT_KEY => true];
    }

    public static function isMainContent(mixed $item): bool
    {
        return is_array($item) && ($item[self::MAIN_CONTENT_KEY] ?? false) === true;
    }
}
