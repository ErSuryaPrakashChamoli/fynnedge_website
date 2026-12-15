<?php

namespace App\Filament\Schemas;

use App\Modules\Analytics\Services\CampaignAttribution;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;

/**
 * The read-only "Campaign (UTM)" block on a lead's admin screen: the utm_*
 * tags its visit arrived with ({@see CampaignAttribution}). Entries, not
 * inputs, so saving the screen can never rewrite them.
 */
final class CampaignTagsSection
{
    public static function make(): Section
    {
        return Section::make('Campaign (UTM)')
            ->description('The campaign tags on the link the visitor arrived by, kept for the rest of their visit. Empty when they arrived without a tagged link.')
            ->columns(3)
            ->components(array_map(
                fn (string $tag): TextEntry => TextEntry::make($tag)
                    ->label('UTM '.str($tag)->after('utm_'))
                    ->placeholder('—'),
                CampaignAttribution::TAGS,
            ));
    }
}
