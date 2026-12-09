<?php

namespace App\Models;

use App\Models\Concerns\HasContentSections;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasTranslations;
use App\Support\Calculators\CalculatorCatalog;
use Database\Factories\CalculatorPageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin-editable page copy, one row per calculator page in
 * CalculatorCatalog, keyed by its path under /calculators (`gst`,
 * `emi/home-loan`, `eligibility/personal-loan` …) so every page's content is
 * independent. Loan calculators without a row fall back to the loan type's
 * LoanProduct::calculator_explanation (then summary), which EMI, Eligibility
 * and Prepayment pages of the same loan type share.
 *
 * The row can also override the page's own headline, introduction and meta
 * title/description; blank fields keep the shared wording from
 * CalculatorPagesContent (Website Settings → Calculators Page). Extra content
 * sections the admin adds render above or below the "About" body, wherever
 * the admin placed it (HasContentSections).
 */
#[Fillable(['calculator_key', 'heading', 'description', 'meta_title', 'meta_description', 'title', 'body', 'sections', 'heading_hi', 'description_hi', 'meta_title_hi', 'meta_description_hi', 'title_hi', 'body_hi', 'sections_hi'])]
class CalculatorPage extends Model
{
    /** @use HasFactory<CalculatorPageFactory> */
    use HasContentSections, HasFactory, HasPublicId, HasTranslations;

    public const CONTENT_FIELDS = ['heading', 'description', 'meta_title', 'meta_description'];

    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'sections_hi' => 'array',
        ];
    }

    /**
     * Gives every page in CalculatorCatalog a (blank) row, so the admin list
     * shows each calculator ready to edit. Blank rows change nothing on the
     * site: every empty field falls back to its shared default.
     */
    public static function ensureRowForEveryCalculator(): void
    {
        $existing = self::query()->pluck('calculator_key')->all();

        foreach (array_diff(array_keys(CalculatorCatalog::pages()), $existing) as $pageKey) {
            self::query()->create(['calculator_key' => $pageKey]);
        }
    }

    /**
     * The page's shared heading copy with this page's own filled-in fields
     * laid over it, so each calculator page can read differently.
     *
     * @param  array<string, string>  $content
     * @return array<string, string>
     */
    public static function contentFor(string $pageKey, array $content): array
    {
        $page = self::query()->where('calculator_key', $pageKey)->first();

        foreach (self::CONTENT_FIELDS as $field) {
            if (filled($page?->{$field})) {
                $content[$field] = trim($page->{$field});
            }
        }

        return $content;
    }

    /**
     * The "About" section for a calculator page, and the extra sections the
     * admin added above and below it. A body that is blank once the editor's empty markup is
     * stripped counts as no content, so the page can hide the section instead
     * of showing a heading with nothing under it. The fallback body (the loan
     * type's shared explanation) never brings sections with it.
     *
     * @return array{heading: string, body: ?string, sections_before: list<array{heading: ?string, body: string}>, sections_after: list<array{heading: ?string, body: string}>}
     */
    public static function aboutFor(string $pageKey, string $defaultHeading, ?string $fallbackBody = null): array
    {
        $page = self::query()->where('calculator_key', $pageKey)->first();

        $body = collect([$page?->body, $fallbackBody])
            ->first(fn (?string $html): bool => self::hasVisibleContent($html));

        return [
            'heading' => filled($page?->title) ? $page->title : $defaultHeading,
            'body' => $body,
            ...($page?->sectionsAroundMainContent() ?? ['sections_before' => [], 'sections_after' => []]),
        ];
    }

    /**
     * @return list<string>
     */
    public function translatableAttributes(): array
    {
        return [
            'heading',
            'description',
            'meta_title',
            'meta_description',
            'title',
            'body',
            'sections',
        ];
    }
}
