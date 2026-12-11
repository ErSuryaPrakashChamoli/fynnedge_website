<?php

use App\Models\Redirect;
use Illuminate\Database\Migrations\Migration;

/**
 * The URLs of the Search Console Page indexing reports of 10 December 2026
 * ("Not found (404)", "Blocked by robots.txt") that need a row, per the audit
 * in docs/seo/gsc-coverage-audit-2026-12.csv. The business approved every row
 * below on 2026-12-11.
 *
 * Each destination was checked on the live site through Cloudflare on
 * 2026-12-11: it answers 200 in one hop, its canonical is itself, it is
 * `index, follow` and it is in the sitemap. They use the LIVE slugs.
 *
 *   - REDIRECTS: the old URL has a page on this site about the same thing.
 *     The first rows are exact equivalents (a renamed landing page, old
 *     WordPress calculators and duplicate slugs); the article rows point at the
 *     live page on the article's topic.
 *   - GONE: retired WordPress articles with no equivalent page.
 *
 * HandleRedirects matches the RAW request path, and a crawler sends "₹" as
 * "%E2%82%B9", so that source is stored percent-encoded (normalised to lower
 * case, like every source). Stored as "₹" it would never match a request.
 *
 * A source that already has a row, active or not, is left alone: that row is
 * an admin's decision and wins (same rule as the October 2026 migrations).
 */
return new class extends Migration
{
    private const NOTE = 'Search Console coverage reports, Dec 2026: ';

    /**
     * @var array<string, array{0: string, 1: string}> source path => [destination, what the old page was]
     */
    private const REDIRECTS = [
        '/loans/personal-loans/personal-loan-for-wedding-fynnedge-marriage-loan' => ['/loans/personal-loans/personal-wedding-loan-personal-marriage-loan', 'the wedding loan landing page before its slug was renamed'],
        '/car-loan-calculator' => ['/calculators/emi/car-loan', 'old WordPress car loan calculator'],
        '/car-loan-calculator-3' => ['/calculators/emi/car-loan', 'duplicate WordPress slug of the car loan calculator'],
        '/home-loan-calculator' => ['/calculators/emi/home-loan', 'old WordPress home loan calculator'],
        '/business-loan-calculator' => ['/calculators/emi/business-loan', 'old WordPress business loan calculator'],
        '/business-loan-calculator-2' => ['/calculators/emi/business-loan', 'duplicate WordPress slug of the business loan calculator'],
        '/emi-calculator' => ['/calculators', 'old WordPress EMI calculator; /calculators is the EMI calculator hub'],
        '/business-loan-2' => ['/loans/business-loan', 'duplicate WordPress slug of the business loan page'],
        '/flexi-hybrid-loan' => ['/loans/flexi-hybrid-term-loan', 'old WordPress flexi hybrid loan page'],
        '/blogs' => ['/resources', 'old WordPress blog index; /resources is the article index'],
        '/how-to-take-a-low-interest-personal-loan-in-india-all-you-need-to-know' => ['/loans/personal-loans', 'retired article; topic page approved as equivalent'],
        '/eligibility-for-personal-loan-with-a-low-cibil-score' => ['/resources/can-i-avail-a-personal-loan-with-a-low-cibil-score', 'retired article; the live article covers the same question'],
        '/how-to-get-the-best-car-loan-interest-rates-in-india-in-2026-and-drive-your-dream-car-smartly' => ['/loans/car-loan', 'retired article; topic page approved as equivalent'],
        '/reasons-to-apply-for-personal-loans-for-an-amount-up-to-%e2%82%b910-lakhs' => ['/loans/personal-loans/10-lakh-personal-loan', 'retired article "…up to ₹10 lakhs"; topic page approved as equivalent'],
        '/use-of-your-cibil-score-for-getting-a-low-interest-rate-loan' => ['/resources/credit-score-and-why-it-matters', 'retired article; the live article covers the same subject'],
        '/why-your-loan-gets-rejected-and-how-to-fix-it-in-2026' => ['/resources/improve-loan-approval-chances', 'retired article, still linked from /resources/factors-affecting-personal-loan-eligibility-in-india; the live article covers the same subject'],
        '/how-to-get-the-best-business-loan-interest-rates-in-india-in-2026' => ['/loans/business-loan', 'retired article; topic page approved as equivalent'],
    ];

    /**
     * @var array<string, string> source path => what the old page was
     */
    private const GONE = [
        '/axis-bank-credit-card-rules-august-2026-charges-benefits-and-their-impact-on-your-credit-score' => 'retired WordPress article, no equivalent page',
        '/when-to-use-personal-loan-online-rather-than-home-loan' => 'retired WordPress article, no equivalent page',
        '/business-loan-vs-business-line-of-credit-which-is-preferable-for-your-business' => 'retired WordPress article, no equivalent page',
        '/selecting-the-right-low-interest-loan' => 'retired WordPress article, no equivalent page',
        '/strategic-wealth-creation-why-goal-based-investing-is-the-future-of-personal-finance' => 'retired WordPress article, no equivalent page',
    ];

    public function up(): void
    {
        foreach (self::REDIRECTS as $source => [$destination, $note]) {
            Redirect::query()->firstOrCreate(
                ['source_path' => $source],
                ['destination' => $destination, 'status_code' => Redirect::PERMANENT, 'is_active' => true, 'notes' => self::NOTE.$note],
            );
        }

        foreach (self::GONE as $source => $note) {
            Redirect::query()->firstOrCreate(
                ['source_path' => $source],
                ['destination' => null, 'status_code' => Redirect::GONE, 'is_active' => true, 'notes' => self::NOTE.$note],
            );
        }
    }

    /**
     * Removes only rows still exactly as this migration created them, so an
     * admin's edit to one of them survives a rollback.
     */
    public function down(): void
    {
        foreach (self::REDIRECTS as $source => [$destination]) {
            Redirect::query()
                ->where('source_path', $source)
                ->where('destination', $destination)
                ->where('status_code', Redirect::PERMANENT)
                ->delete();
        }

        foreach (array_keys(self::GONE) as $source) {
            Redirect::query()
                ->where('source_path', $source)
                ->whereNull('destination')
                ->where('status_code', Redirect::GONE)
                ->delete();
        }

        Redirect::forgetCache();
    }
};
