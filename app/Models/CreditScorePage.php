<?php

namespace App\Models;

use App\Models\Concerns\HasContentSections;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Seoable;
use App\Modules\CreditScore\Enums\BureauName;
use Database\Factories\CreditScorePageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin-editable SEO content, one row per /credit-score/{bureau} page, keyed
 * by its bureau (the page's path under /credit-score) so every page's content
 * is independent — the same shape as CalculatorPage. Its heading and rich body
 * render below the check form, among any extra sections the admin added
 * (HasContentSections), and its SEO section (seo_metas, via Seoable)
 * sets the page's meta tags, falling back to the meta title and description in
 * CreditScorePageContent, which also keeps the heading and intro above the
 * check form.
 */
#[Fillable(['bureau', 'title', 'body', 'sections', 'title_hi', 'body_hi', 'sections_hi'])]
class CreditScorePage extends Model
{
    /** @use HasFactory<CreditScorePageFactory> */
    use HasContentSections, HasFactory, HasPublicId, HasTranslations, Seoable;

    protected function casts(): array
    {
        return [
            'bureau' => BureauName::class,
            'sections' => 'array',
            'sections_hi' => 'array',
        ];
    }

    /**
     * The bureau page's row with its SEO settings, or null when an admin has
     * not created one yet.
     */
    public static function forBureau(BureauName $bureau): ?self
    {
        return self::query()->with('seoMeta.schemaTemplate')->where('bureau', $bureau->value)->first();
    }

    /**
     * The content below the check for a bureau page, from its row
     * (forBureau()): the main heading and body, and the extra sections above
     * and below it. A
     * body that is blank once the editor's empty markup is stripped counts as
     * no content, so the page hides it instead of showing a heading with
     * nothing under it.
     *
     * @return array{heading: string, body: ?string, sections_before: list<array{heading: ?string, body: string}>, sections_after: list<array{heading: ?string, body: string}>}
     */
    public static function aboutFor(BureauName $bureau, ?self $page): array
    {
        return [
            'heading' => filled($page?->title) ? $page->title : self::defaultHeading($bureau),
            'body' => self::hasVisibleContent($page?->body) ? $page->body : null,
            ...($page?->sectionsAroundMainContent() ?? ['sections_before' => [], 'sections_after' => []]),
        ];
    }

    public static function defaultHeading(BureauName $bureau): string
    {
        return 'About the '.$bureau->publicLabel().' score';
    }

    /**
     * @return list<string>
     */
    public function translatableAttributes(): array
    {
        return [
            'title',
            'body',
            'sections',
        ];
    }
}
