---
paths:
  - 'resources/views/components/site/article-card.blade.php,resources/views/components/site/article-image-button.blade.php,resources/views/resources/show.blade.php,app/Models/Article.php,app/Filament/Resources/Articles/**'
---

# Articles

## Article card is a stretched title link; the cover image button is its own link
Articles can carry an optional button on the cover image (image_button_label/_hi, image_button_url, image_button_position = ImageButtonPosition corner, image_button_opens_new_tab), drawn by x-site.article-image-button on the blog card and the article page. To avoid nested <a>, x-site.article-card's root is a `relative` div and the title <a> stretches over the card (after:absolute after:inset-0); the button sits above it with z-10. Never wrap the card in an <a> again: the HTML5 parser would split the links and the card would lose its article link. Article::imageButtonUrl() re-checks the link against PromoBar::isSafeCtaUrl() on every render and returns null with no cover or no text. Pinned by PublicResourcesTest ("as its own link…") and ArticleImageUploadTest.
