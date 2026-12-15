<?php

namespace App\Support\Pages;

use App\Models\MarketingSection;
use App\Support\Localization\Phrasebook;

/**
 * The two lists on the homepage Debt Consolidation feature: the ✓ bullet
 * points under the paragraph, and the numbered "Your assessment shows" points
 * in the side panel. An admin edits them on the home_debt_consolidation
 * marketing section (`bullet_points`, `detail_points`), and an empty list
 * falls back to the built-in points below, as every placement falls back to
 * its built-in wording.
 *
 * The first ✓ point, who the service is for, is never stored here: it follows
 * the applicant types switched on in Debt Consolidation Settings, so it cannot
 * claim an audience the service has stopped accepting.
 *
 * A list that is exactly the built-in points is saved as empty, so the row
 * keeps following the built-in wording and its lang/hi.json Hindi.
 */
final class HomeDebtConsolidationContent
{
    public const PLACEMENT = 'home_debt_consolidation';

    public const MAX_POINTS = 8;

    public const BULLET_POINT_MAX_LENGTH = 120;

    public const DETAIL_POINT_TITLE_MAX_LENGTH = 120;

    public const DETAIL_POINT_DETAIL_MAX_LENGTH = 200;

    /**
     * @return list<string>
     */
    public static function defaultBulletPoints(): array
    {
        return [
            'Free to check, and no credit report is pulled',
            'Compares the total cost, not just the EMI',
            'Nothing goes to a lender without your consent',
        ];
    }

    /**
     * @return list<array{title: string, detail: string}>
     */
    public static function defaultDetailPoints(): array
    {
        return [
            ['title' => 'What you pay in total today, and after consolidating', 'detail' => 'Interest on every loan and card, with each rupee of principal counted once.'],
            ['title' => 'Foreclosure charges, processing fees and GST', 'detail' => 'The cost of switching is added before any saving is shown.'],
            ['title' => 'When those costs are recovered', 'detail' => 'The break-even month, so you know how long it takes to come out ahead.'],
            ['title' => 'Whether the new EMI fits your income', 'detail' => 'Checked against the share of income lenders usually allow.'],
        ];
    }

    /**
     * The ✓ points shown after the audience line, in the visitor's language:
     * the section's Hindi list when it has one, otherwise each English point
     * through lang/hi.json, so unchanged built-in points stay in Hindi.
     *
     * @return list<string>
     */
    public static function bulletPoints(?MarketingSection $section): array
    {
        $points = self::filledBulletPoints($section?->bullet_points) ?: self::defaultBulletPoints();

        return Phrasebook::translate($points);
    }

    /**
     * The numbered "Your assessment shows" points, in the visitor's language.
     * A point's detail line may be blank.
     *
     * @return list<array{title: string, detail: ?string}>
     */
    public static function detailPoints(?MarketingSection $section): array
    {
        $points = self::filledDetailPoints($section?->detail_points) ?: self::defaultDetailPoints();

        return Phrasebook::translate($points);
    }

    /**
     * The ✓ points to save from the admin form: null when they are blank or
     * exactly the built-in points.
     *
     * @param  array<array-key, mixed>|null  $points
     * @return list<string>|null
     */
    public static function bulletPointsToStore(?array $points): ?array
    {
        $points = self::filledBulletPoints($points);

        return in_array($points, [[], self::defaultBulletPoints()], true) ? null : $points;
    }

    /**
     * The numbered points to save from the admin form: null when they are
     * blank or exactly the built-in points.
     *
     * @param  array<array-key, mixed>|null  $points
     * @return list<array{title: string, detail: ?string}>|null
     */
    public static function detailPointsToStore(?array $points): ?array
    {
        $points = self::filledDetailPoints($points);

        return in_array($points, [[], self::defaultDetailPoints()], true) ? null : $points;
    }

    /**
     * @param  array<array-key, mixed>|null  $points
     * @return list<string>
     */
    private static function filledBulletPoints(?array $points): array
    {
        return collect($points ?? [])
            ->filter(fn (mixed $point): bool => is_string($point) && filled($point))
            ->map(fn (string $point): string => trim($point))
            ->values()
            ->all();
    }

    /**
     * Points without a title are dropped; a blank detail is kept as null.
     *
     * @param  array<array-key, mixed>|null  $points
     * @return list<array{title: string, detail: ?string}>
     */
    private static function filledDetailPoints(?array $points): array
    {
        return collect($points ?? [])
            ->filter(fn (mixed $point): bool => is_array($point) && is_string($point['title'] ?? null) && filled($point['title']))
            ->map(fn (array $point): array => [
                'title' => trim($point['title']),
                'detail' => is_string($point['detail'] ?? null) && filled($point['detail']) ? trim($point['detail']) : null,
            ])
            ->values()
            ->all();
    }
}
