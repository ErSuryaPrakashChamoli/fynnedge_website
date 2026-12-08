<?php

namespace App\Models;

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
 * render below the check form, and its SEO section (seo_metas, via Seoable)
 * sets the page's meta tags, falling back to the meta title and description in
 * CreditScorePageContent, which also keeps the heading and intro above the
 * check form.
 */
#[Fillable(['bureau', 'title', 'body', 'title_hi', 'body_hi'])]
class CreditScorePage extends Model
{
    /** @use HasFactory<CreditScorePageFactory> */
    use HasFactory, HasPublicId, HasTranslations, Seoable;

    protected function casts(): array
    {
        return [
            'bureau' => BureauName::class,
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
     * The content section for a bureau page, from its row (forBureau()). A
     * body that is blank once the editor's empty markup is stripped counts as
     * no content, so the page hides the section instead of showing a heading
     * with nothing under it.
     *
     * @return array{heading: string, body: ?string}
     */
    public static function aboutFor(BureauName $bureau, ?self $page): array
    {
        $body = trim(html_entity_decode(strip_tags((string) $page?->body, '<img><iframe><video><table>')), " \n\r\t\v\0\u{A0}") !== ''
            ? $page->body
            : null;

        return [
            'heading' => filled($page?->title) ? $page->title : self::defaultHeading($bureau),
            'body' => $body,
        ];
    }

    public static function defaultHeading(BureauName $bureau): string
    {
        return 'About the '.$bureau->getLabel().' score';
    }

    /**
     * @return list<string>
     */
    public function translatableAttributes(): array
    {
        return [
            'title',
            'body',
        ];
    }
}
