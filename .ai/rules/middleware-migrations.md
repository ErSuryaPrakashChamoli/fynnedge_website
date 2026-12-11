---
paths:
  - 'app/Models/Redirect.php,app/Http/Middleware/HandleRedirects.php,database/migrations/**'
---

# Middleware Migrations

## Non-ASCII redirect sources must be stored percent-encoded
HandleRedirects matches Redirect::normalizePath($request->getPathInfo()), the RAW path: crawlers send "₹" as "%E2%82%B9", and UrlPath::normalize() only lowercases, never decodes. A row stored as "/…-up-to-₹10-lakhs" (as Search Console displays it) never matches; store "/…-up-to-%e2%82%b910-lakhs" (see 2026_12_11_071928 migration) and test it with the encoded URL via getExactPath(). Decoding in normalize() was proposed (only valid UTF-8, or /%FF breaks the deferred not_found_urls insert on MySQL) but not approved on 2026-12-11.
