<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * How /robots.txt is produced, chosen in Admin → SEO & Performance →
 * robots.txt. Either way the sitewide indexing switch still wins: while it is
 * off the file is a blanket `Disallow: /` (see App\Support\Seo\RobotsTxt).
 */
enum RobotsTxtMode: string implements HasDescription, HasLabel
{
    case Generated = 'generated';
    case Custom = 'custom';

    public function getLabel(): string
    {
        return match ($this) {
            self::Generated => 'Build it from the settings on this page (recommended)',
            self::Custom => 'Write the whole file by hand',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Generated => 'Stays in step with the website by itself: new private pages, the credit score pages opted in to search and the sitemap address are added for you.',
            self::Custom => 'The file is exactly the text you write, line for line. Nothing is added or kept up to date for you, so check it after every website change.',
        };
    }
}
