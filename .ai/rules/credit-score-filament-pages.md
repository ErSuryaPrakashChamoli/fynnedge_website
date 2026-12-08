---
paths:
  - 'app/Models/CreditScorePage.php,app/Filament/Resources/CreditScorePages/**,app/Http/Controllers/CreditScoreController.php,resources/views/credit-score/show.blade.php,app/Filament/Pages/CreditScorePageSettings.php'
---

# Credit Score Filament Pages

## Credit Score Pages hold the SEO content AND the page's SEO meta; Settings meta is the fallback
Since 2026-12-08 (user request) Content → Credit Score Pages edits, per bureau: the SEO content below the check (HtmlBodyEditor with CreditScorePageForm::TOOLBAR — H1–H3, lists, tables, links, images to public disk credit-score-pages/, hr — and a 32rem-tall editor), an SEO section (CreditScorePage uses Seoable; SeoFormSection::make(editsRobots: false)) and, on edit only, the "Allow search engines to index this page" switch, which writes CreditScoreIndexing (same setting as Website Settings → Credit Score Page) in EditCreditScorePage::afterSave() and is shown/saved only for CreditScorePageSettings::canAccess(). Title/description precedence: Page SEO row → CreditScorePage seoMeta → Setting credit_score_page.{bureau} meta_title/meta_description. Robots never comes from seoMeta here (indexing is opt-in via CreditScoreIndexing); the sitemap uses the record's canonical. Load the row once with CreditScorePage::forBureau() and pass it to aboutFor(). Never use seoTitle() for these pages: it falls back to the section heading.
