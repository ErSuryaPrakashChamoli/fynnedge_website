<?php

use App\Models\Redirect;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Experian asked (December 2026) not to be named publicly: FynnEdge reaches it
 * through a third party, not direct empanelment. Its public name is now "Exp"
 * (BureauName::publicLabel()) and its page moved to /credit-score/exp
 * (BureauName::slug()).
 *
 * 1. /credit-score/experian 301s to /credit-score/exp. A source that already
 *    has a row, active or not, is left alone: that row is an admin's decision.
 * 2. The Privacy Policy and Credit Report Terms listed Experian among the
 *    bureaus. Deploys only run migrations, so LegalPageSeeder's new wording
 *    reaches the live `pages` rows here. Only those exact phrases change, in
 *    English and Hindi, so a page an admin has reworded is left as it is. The
 *    query builder skips the model's Hindi auto-translation, which would
 *    otherwise retranslate a whole Hindi body whose English phrase changed.
 */
return new class extends Migration
{
    private const SOURCE = '/credit-score/experian';

    private const DESTINATION = '/credit-score/exp';

    /**
     * @var array<string, string>
     */
    private const LEGAL_PHRASES = [
        'CIBIL, Experian, Equifax or CRIF' => 'CIBIL, Equifax or CRIF',
        'CIBIL, Experian, Equifax and CRIF' => 'CIBIL, Equifax and CRIF',
        'CIBIL, Experian, Equifax या CRIF' => 'CIBIL, Equifax या CRIF',
        'CIBIL, Experian, Equifax और CRIF' => 'CIBIL, Equifax और CRIF',
    ];

    public function up(): void
    {
        Redirect::query()->firstOrCreate(
            ['source_path' => self::SOURCE],
            [
                'destination' => self::DESTINATION,
                'status_code' => Redirect::PERMANENT,
                'is_active' => true,
                'notes' => 'Experian asked not to be named publicly (December 2026); its credit score page is now "Exp" at /credit-score/exp.',
            ],
        );

        $this->replaceInPages(self::LEGAL_PHRASES);
    }

    /**
     * Removes the row only if it is still exactly as this migration created
     * it, so an admin's edit survives a rollback, and puts the phrases back.
     */
    public function down(): void
    {
        Redirect::query()
            ->where('source_path', self::SOURCE)
            ->where('destination', self::DESTINATION)
            ->where('status_code', Redirect::PERMANENT)
            ->delete();

        Redirect::forgetCache();

        $this->replaceInPages(array_flip(self::LEGAL_PHRASES));
    }

    /**
     * @param  array<string, string>  $phrases
     */
    private function replaceInPages(array $phrases): void
    {
        DB::table('pages')
            ->where(function ($query) use ($phrases): void {
                foreach (array_keys($phrases) as $phrase) {
                    $query->orWhere('body', 'like', '%'.$phrase.'%')->orWhere('body_hi', 'like', '%'.$phrase.'%');
                }
            })
            ->orderBy('id')
            ->get(['id', 'body', 'body_hi'])
            ->each(function (object $page) use ($phrases): void {
                DB::table('pages')->where('id', $page->id)->update([
                    'body' => $page->body === null ? null : strtr($page->body, $phrases),
                    'body_hi' => $page->body_hi === null ? null : strtr($page->body_hi, $phrases),
                ]);
            });
    }
};
