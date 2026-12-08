---
paths:
  - 'app/Filament/Schemas/SeoFormSection.php,app/Models/Concerns/Seoable.php,app/Models/SeoMeta.php,resources/views/components/layouts/app.blade.php'
---

# Models Views Components Layouts

## Meta keywords live on seo_metas.keywords and every SEO view passes :keywords
SeoFormSection has a "Meta keywords" TagsInput (separator ',') stored as a comma string in seo_metas.keywords (no _hi twin: crawlers never get the Hindi cookie). Seoable::seoKeywords() trims, drops blanks and case-insensitive repeats and returns null when empty; the layout renders <meta name="keywords"> only when filled, and a Page SEO row's keywords win like its title. Every seoable view (about, careers, debt-consolidation/show, faqs/index, loans/*, pages/show, resources/show, credit-score/show) passes :keywords="$x->seoKeywords()" — add it to any new SEO-aware view or the field silently does nothing there. Google and Bing ignore the tag for ranking; the helper text says so.
