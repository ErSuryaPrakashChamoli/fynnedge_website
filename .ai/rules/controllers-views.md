---
paths:
  - 'app/Support/Seo/CrawlerPolicy.php,app/Support/Seo/RobotsTxt.php,app/Filament/Pages/RobotsTxtSettings.php,app/Http/Controllers/RobotsController.php,resources/views/robots.blade.php'
---

# Controllers Views

## robots.txt is admin-managed (Admin → SEO & Performance → robots.txt); built-in paths are stored as opt-outs
Since 2026-12-07 every robots.txt setting lives on RobotsTxtSettings (the AI toggle and extra directives moved off SeoAnalytics; never add them back there, or the two pages overwrite each other). RobotsTxt::render() is the ONE renderer for the route and the admin preview. Precedence: indexing OFF → blanket Disallow; else mode `custom` serves the admin's file (invalid lines dropped, empty falls back); else generated from CrawlerPolicy. CrawlerPolicy is an instance (saved() or new CrawlerPolicy($formState)); every list falls back to its constant until saved. BUILT_IN_DISALLOWED_PATHS are stored as `robots_excluded_paths` (what the admin UNticked), never as the full list, so a private route added to the constant later is disallowed on sites that already saved. A crawler named in two lists gets merged groups and the most permissive wins, so blocked > AI > search is enforced in the policy and validated in the form.
