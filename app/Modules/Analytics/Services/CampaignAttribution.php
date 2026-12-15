<?php

namespace App\Modules\Analytics\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The campaign (UTM) tags a visit arrived with, kept for the rest of that visit
 * so whichever form the visitor finally fills in is credited to the campaign
 * that brought them — not only a form on the exact page the ad linked to.
 *
 * A visitor lands on /?utm_source=google&utm_campaign=diwali, reads two pages
 * and enquires from /loans/personal-loan: that enquiry, the credit score check,
 * the online application and the debt consolidation case all store
 * google / diwali.
 *
 * Rules:
 *  - Last campaign wins: a landing that carries any tag replaces the whole
 *    stored set, so tags from two campaigns are never mixed on one lead. A
 *    page without tags leaves the stored set alone.
 *  - Kept in the visitor's existing Laravel session (no new cookie), so it
 *    lasts as long as the session does (config session.lifetime of inactivity).
 *  - Tags come from the link the visitor followed, like every analytics tool:
 *    they describe how a visit was tagged, never who the visitor is, and are
 *    cleaned (tags stripped, 100 characters) before they are kept.
 */
final class CampaignAttribution
{
    public const SESSION_KEY = 'campaign_attribution';

    /** The tags kept, in the order every lead table stores them. */
    public const TAGS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    public const MAX_LENGTH = 100;

    /**
     * Remembers the request's tags for the rest of the visit, when it carries any.
     */
    public static function capture(Request $request): void
    {
        $tags = self::clean($request->query());

        if ($tags === [] || ! $request->hasSession()) {
            return;
        }

        $request->session()->put(self::SESSION_KEY, $tags);
    }

    /**
     * The tags to store on a lead created during this request: the request's
     * own tags when it carries any, otherwise the ones its visit landed with.
     * Every tag key is present; a tag the visit never had is null.
     *
     * @return array{utm_source: ?string, utm_medium: ?string, utm_campaign: ?string, utm_term: ?string, utm_content: ?string}
     */
    public static function forLead(?Request $request = null): array
    {
        $request ??= request();
        $tags = self::clean($request->query());

        if ($tags === []) {
            // The request's own session on a page or form post; the app's session
            // store (the same one, as Livewire components read it) otherwise. A
            // stateless API request has no started session, so it finds nothing.
            $stored = ($request->hasSession() ? $request->session() : session()->driver())->get(self::SESSION_KEY);
            $tags = is_array($stored) ? self::clean($stored) : [];
        }

        return [...array_fill_keys(self::TAGS, null), ...$tags];
    }

    /**
     * Whether a record already carries any campaign tag.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function hasAny(array $attributes): bool
    {
        return self::clean($attributes) !== [];
    }

    /**
     * Only the known tags, as trimmed strings without markup, capped at
     * MAX_LENGTH; anything blank or not a string (?utm_source[]=x) is dropped.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<string, string>
     */
    private static function clean(array $values): array
    {
        $tags = [];

        foreach (self::TAGS as $tag) {
            $value = $values[$tag] ?? null;

            if (! is_string($value)) {
                continue;
            }

            $value = trim(Str::limit(trim(strip_tags($value)), self::MAX_LENGTH, ''));

            if ($value !== '') {
                $tags[$tag] = $value;
            }
        }

        return $tags;
    }
}
