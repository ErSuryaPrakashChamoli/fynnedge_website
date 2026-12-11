# Search Console coverage reports, December 2026

Audit and fixes for the four Search Console **Page indexing** reports exported
on 10 December 2026 (sitemap filter "All known pages"):

| Report | URLs |
| --- | ---: |
| Page with redirect | 74 |
| Excluded by 'noindex' tag | 62 |
| Not found (404) | 49 |
| Blocked by robots.txt | 29 |
| **Total** | **214** (214 distinct URLs) |

The per-URL audit is in [gsc-coverage-audit-2026-12.csv](gsc-coverage-audit-2026-12.csv).
It has one row per URL, with the root cause, action, live status, canonical,
robots verdict and verification for each. How the redirect, robots and slash
rules work is in [url-architecture.md](url-architecture.md).

**Status: implemented and verified locally, not deployed.** Nothing on the
live site has changed. The fixes take effect when the release is deployed and
`php artisan migrate` runs.

## 1. How it was checked

- **Every URL was requested live on 2026-12-11** through Cloudflare (the
  public IP Googlebot uses), hop by hop. For each one we recorded the status,
  the redirect target, the final page's canonical, its meta robots and its
  `X-Robots-Tag`. The office network resolves `fynnedge.com` straight to the
  origin server, so every result was re-checked through Cloudflare. The two
  agreed for every URL; the only differences were the `www` and `http://`
  behaviour noted below.
- **Every URL was evaluated against the live robots.txt** the way Googlebot
  reads it: longest match wins, and `Allow` wins a tie.
- **The live sitemap was validated.** It has 525 URLs, is well-formed and has
  no duplicates. Every URL is `https://fynnedge.com`, with no `www`, no
  trailing slash and no query string, and 493 URLs carry a `lastmod`.
- **`php artisan seo:audit --base-url=https://fynnedge.com`** covered all 525
  sitemap pages (status, canonical, noindex) plus every internal link on them
  that is not itself a sitemap page.
- The seven `/loans/*/apply` URLs in the reports were requested once in the
  first pass. **Each request opens a new, empty journey session**, which is
  why robots.txt blocks them. They were excluded from every later check (see
  section 6).

## 2. Results by category

| Category | URLs | Meaning |
| --- | ---: | --- |
| Intentional exclusion | 112 | Correctly not indexed; leave as is |
| No action required | 73 | Already correct on the live site; the report shows an old crawl |
| Redirect required | 17 | **Fixed:** 301 to the equivalent page |
| Fix required | 12 | 5 retired articles **fixed** (410 Gone); 7 WordPress feed/archive URLs **not approved**, left as 404 |
| Restore page | 0 | No deleted page needed restoring |

### Excluded by 'noindex' tag (62)

- **25 loan landing pages: no action.** They served `noindex` when Google
  crawled them (10–28 Oct 2026). That came from each page's own SEO robots
  setting at the time. Today all 25 answer 200 with `index, follow`, have a
  canonical pointing at themselves, and are in the sitemap. Search Console
  shows the old crawl.
- **18 `/language/…` URLs: intentional.** They are 302s to those same
  landing pages. For a temporary redirect, Google reports the target's status,
  so they inherited its `noindex` at the time.
- **13 funnel and portal URLs: intentional.** These are 6 `/journey/<id>`,
  6 `/loans/*/apply` and `/existing-customer`. They are `noindex, nofollow`
  and blocked in robots.txt.
- **6 WordPress URLs: not approved, still 404.** These are 4 post feeds
  (`/<post>/feed/`), the date archive `/2026/02/25/` and
  `/metform-form/new-form-1762087063/`.

### Not found (404) (49)

- **24 no action.** The October 2026 deploy already fixed these with one-hop
  301s and 410s. The report predates it.
- **15 fixed with 301s and 4 with 410s.** See section 3.
- **1 not approved, still 404:** the WordPress post feed
  `/axis-bank-credit-card-rules-…/feed/`.
- **5 intentional 404s:**
  - `/mutual-fund/`, `/debit-card/` and `/review/` (business decision,
    October 2026);
  - `/lander`, a parked-domain URL from before launch;
  - `/cdn-cgi/l/email-protection`. Cloudflare's Email Obfuscation adds this
    link to every page that shows an email address. It is not a page.

### Blocked by robots.txt (29)

- **23 intentional:** 22 `/language/…` URLs and `/loans/home-loan/apply`.
- **6 are not blocked by today's robots.txt.** They were crawled between 16
  and 25 Sep 2026. Two are now **fixed with redirects** (`/emi-calculator/`
  and an old business-loan article) and one **with a 410** (an old investing
  article). Of the other three:
  - `/contact/` already 301s to `/contact`.
  - `/?type=m?type%3Dm` answers 200 with canonical `https://fynnedge.com`.
  - `/;` is a malformed external link that correctly answers 404.

### Page with redirect (74)

- **All 74 are correct, permanent states. No action.**
  - **52 `/language/…` URLs:** the language switch, a 302 action. It is a
    POST form since 30 Oct 2026, blocked in robots.txt, and never in the
    sitemap.
  - **`https://www.fynnedge.com/`:** a one-hop 301 to the apex.
  - **21 old URLs:** each 301s in one hop to a live, self-canonical,
    indexable page. Google lists a URL that redirects here forever. That is
    expected, not an error.
- **Review recommended:** three old article URLs 301 to the `/resources`
  listing page, which Google may treat as a soft 404. They are
  `/savings-account-or-digital-wallet-…` (with and without the trailing
  slash) and `/the-investment-comparison-guide/`. These rows were added in the
  admin, not in code.

## 3. Corrected URLs

All rows ship in migration `2026_12_11_071928_add_december_2026_coverage_report_redirects`.
The business approved them on 2026-12-11.

Each destination was checked live through Cloudflare on 2026-12-11. Each one
answers 200 in one hop, has a canonical pointing at itself, is `index,
follow` and is in the sitemap. Each source answers 404 today, so no admin row
or live page is replaced. The migration skips any source that already has a
row, so an admin's own row always wins.

| # | Reported URL | Before (live 11 Dec) | After deploy |
| ---: | --- | --- | --- |
| 1 | `/loans/personal-loans/personal-loan-for-wedding-fynnedge-marriage-loan` | 404 (the slug was renamed with no redirect) | 301 → `/loans/personal-loans/personal-wedding-loan-personal-marriage-loan` |
| 2 | `/car-loan-calculator/` | 404 | 301 → `/calculators/emi/car-loan` |
| 3 | `/car-loan-calculator-3/` | 404 | 301 → `/calculators/emi/car-loan` |
| 4 | `/home-loan-calculator/` | 404 | 301 → `/calculators/emi/home-loan` |
| 5 | `/business-loan-calculator/` | 404 | 301 → `/calculators/emi/business-loan` |
| 6 | `/business-loan-calculator-2/` | 404 | 301 → `/calculators/emi/business-loan` |
| 7 | `/emi-calculator/` | 404 | 301 → `/calculators` |
| 8 | `/business-loan-2/` | 404 | 301 → `/loans/business-loan` |
| 9 | `/flexi-hybrid-loan/` | 404 | 301 → `/loans/flexi-hybrid-term-loan` |
| 10 | `/blogs/` | 404 | 301 → `/resources` |
| 11 | `/how-to-take-a-low-interest-personal-loan-in-india-all-you-need-to-know/` | 404 | 301 → `/loans/personal-loans` |
| 12 | `/eligibility-for-personal-loan-with-a-low-cibil-score/` | 404 | 301 → `/resources/can-i-avail-a-personal-loan-with-a-low-cibil-score` |
| 13 | `/how-to-get-the-best-car-loan-interest-rates-in-india-in-2026-and-drive-your-dream-car-smartly/` | 404 | 301 → `/loans/car-loan` |
| 14 | `/reasons-to-apply-for-personal-loans-for-an-amount-up-to-₹10-lakhs/` | 404 | 301 → `/loans/personal-loans/10-lakh-personal-loan` |
| 15 | `/use-of-your-cibil-score-for-getting-a-low-interest-rate-loan/` | 404 | 301 → `/resources/credit-score-and-why-it-matters` |
| 16 | `/why-your-loan-gets-rejected-and-how-to-fix-it-in-2026/` | 404 (also linked from one of our own articles) | 301 → `/resources/improve-loan-approval-chances` |
| 17 | `/how-to-get-the-best-business-loan-interest-rates-in-india-in-2026/` | 404 | 301 → `/loans/business-loan` |
| 18 | `/axis-bank-credit-card-rules-august-2026-charges-benefits-and-their-impact-on-your-credit-score/` | 404 | 410 Gone |
| 19 | `/when-to-use-personal-loan-online-rather-than-home-loan/` | 404 | 410 Gone |
| 20 | `/business-loan-vs-business-line-of-credit-which-is-preferable-for-your-business/` | 404 | 410 Gone |
| 21 | `/selecting-the-right-low-interest-loan/` | 404 | 410 Gone |
| 22 | `/strategic-wealth-creation-why-goal-based-investing-is-the-future-of-personal-finance/` | 404 | 410 Gone |

Row 14 is stored percent-encoded
(`…up-to-%e2%82%b910-lakhs`). Crawlers send `₹` encoded, and the redirect
matcher compares the raw path, so a row stored as `₹` would never match.

### Before and after, per report

Expected status codes once the release is deployed. The "before" column is
the live site on 2026-12-11.

| Report | Before | After deploy |
| --- | --- | --- |
| Not found (404) (49) | 25 × 404, 15 × 301, 9 × 410 | 6 × 404 (5 intentional, 1 not-approved feed), 30 × 301, 13 × 410 |
| Blocked by robots.txt (29) | 23 × 302, 4 × 404, 1 × 301, 1 × 200 | 23 × 302, 1 × 404 (`/;`), 3 × 301, 1 × 410, 1 × 200 |
| Excluded by 'noindex' tag (62) | 32 × 200, 24 × 302, 6 × 404 | unchanged (the 6 × 404 are the not-approved WordPress URLs) |
| Page with redirect (74) | 52 × 302, 22 × 301 | unchanged (correct) |

## 4. Verification

| Check | Result |
| --- | --- |
| HTTP status of all 214 URLs, live | Done 2026-12-11 (CSV column `live_status_2026_12_11`) |
| Redirect destinations and chains, live | Every existing redirect is one hop to a 200. No chains, and no redirect leads to a 404 |
| Canonicals, live | Every final 200 page has a self-referencing canonical. Home with a query string (`/?type=m`, `/?s=…`) has canonical `https://fynnedge.com` |
| Robots directives, live | Important pages are `index, follow` with no `X-Robots-Tag`. The funnel and portal are `noindex, nofollow` |
| robots.txt, live | Blocks only action and private paths. None of the 525 sitemap URLs is blocked |
| Sitemap, live | Valid. Every URL answers 200 with a self-referencing canonical and indexable robots (`seo:audit`); see section 5, item 10, for one transient 500 |
| Important pages indexable | Yes, for all 525 sitemap URLs, including loan, city, credit score, calculator and article pages |
| The 22 corrected URLs, local | `tests/Feature/RedirectsTest.php` requests each one, in the exact form Search Console reported, through the HTTP kernel with the migration applied. Each answers its 301 or 410 in one hop. All 98 tests in the file pass; the SEO checklist suites (218 tests) pass |
| The 22 corrected URLs, live | **Not yet. Needs the deploy** (section 7) |

## 5. Still open: needs hosting, admin or business action

Each item was verified live on 2026-12-11. None can be fixed from the
repository alone, or each was not approved this time.

1. **Cloudflare: `http://` answers 522.**
   - `http://fynnedge.com/…` and `http://www.fynnedge.com/…` time out at
     Cloudflare. The origin does redirect to https when reached directly, but
     Cloudflare cannot reach the origin on port 80.
   - Fix: Cloudflare → SSL/TLS → Edge Certificates → **Always Use HTTPS: On**.
     The http→https redirect then happens at the edge.
2. **Cloudflare: `https://www.fynnedge.com/<any path>` answers 403.** Only
   the bare `www` root redirects. Add the single `www` redirect rule described
   in url-architecture.md → "Production changes", step 2.
3. **The static robots.txt is still on the server** (last modified 30 Oct).
   Its rules match the generated robots.txt, but it hides the admin's
   robots.txt settings. Remove it as in url-architecture.md, step 1.
4. **`/index.php` serves a full copy of the site (not approved this time).**
   - `/index.php` and `/index.php/<any path>` answer 200, each with a canonical
     pointing at the `/index.php/…` URL. The `/index.php` home page contains
     482 distinct `/index.php/…` links.
   - Nothing links there today, but one external link would let Google crawl a
     duplicate of every page.
   - Recommended: a one-hop 301 to the clean URL in `HandleRedirects`.
5. **Seven WordPress feed, archive and form URLs (not approved this time).**
   These are 5 `/<post>/feed/` URLs, `/2026/02/25/` and
   `/metform-form/new-form-1762087063/`. They answer 404. A 410 (as
   `/comments/feed` got in October) would drop them sooner.
6. **Redirect rows for non-ASCII URLs (not approved this time).**
   - An admin who pastes a URL with `₹` or Hindi characters into Admin →
     Redirects gets a row that never matches. Crawlers send those characters
     percent-encoded, and the matcher does not decode them.
   - Recommended: decode valid UTF-8 in `UrlPath::normalize()`.
7. **Six broken or redirecting links in page content. Edit these in the
   admin:**

   | Page | Link today | Change to |
   | --- | --- | --- |
   | `/loans/personal-loans/personal-loans-in-bhopal` | `http://fynnedge.com/loans/personal-loans/personal-loan-for-debt-consolidation` (http, so 522 today) | `/loans/personal-loans/personal-loan-for-debt-consolidation` |
   | `/loans/personal-loans/personal-loans-in-coimbatore` | `https://fynnedge.com/personal-loan/?utm_source=chatgpt.com` (redirect) | `/loans/personal-loans` |
   | `/resources/factors-affecting-personal-loan-eligibility-in-india` | `/why-your-loan-gets-rejected-and-how-to-fix-it-in-2026/` (404 until deploy) | `/resources/improve-loan-approval-chances` |
   | `/resources/personal-loan-vs-credit-card-which-of-them-is-the-right-choice-for-you` | `/personal-loan/` (redirect) | `/loans/personal-loans` |
   | `/resources/how-businesses-in-noida-can-opt-for-working-capital-term-loans-or-overdrafts` | `/resources/instant personal loan` (link text typed as the URL; 404) | `/instant-personal-loan-in-noida` |
   | same page | `/resources/EMI calculator personal loan` (404) | `/calculators/emi/personal-loan` |

8. **Old URLs sent to the `/resources` listing.** These are
   `/savings-account-or-digital-wallet-…` and
   `/the-investment-comparison-guide/`. Google may treat a redirect to a
   listing page as a soft 404. Point each one at a specific article, or turn
   it into a 410 row, in Admin → Redirects.
9. **Renaming a slug creates no redirect.** That is how the wedding page
   started returning 404. Until the app does this automatically, add a 301 in
   Admin → Redirects whenever a published page's slug changes.
10. **A transient 500.** `/loans/term-loan/term-loan-in-nagpur` answered 500
    once during the `seo:audit` run on 2026-12-11. It answered 200 on four
    later requests, including one with a Googlebot user agent. Check the
    production `storage/logs/laravel.log` for 11 Dec 2026, between 12:26 and
    12:34 IST.
11. **Seven empty journey sessions created by this audit.** The first pass
    requested the reported `/loans/*/apply` URLs before they were excluded.
    Journey sessions are never pruned. Delete them in the admin if they get in
    the way:
    - `152868e9-1f00-43b0-bfc7-b61a5ab720d7`
    - `add78085-e011-441c-9bb7-980ad1877d68`
    - `f4596235-187a-47df-8538-01cd660e6a6e`
    - `ac3f2537-61ff-4181-824a-9efc935dbf4a`
    - `6aec27e9-626d-4cb5-8d04-efd397ff4414`
    - `5c7a2d88-226f-4288-ab66-4fd8af9d39dc`
    - `ddc29815-8a25-4810-87b2-47fdf95086ba`
12. **`/cdn-cgi/l/email-protection`.** Cloudflare's Email Address Obfuscation
    (Scrape Shield) adds this link to pages that show an email address.
    Google's 404 for it is harmless. To make the 404 go away, turn the
    obfuscation off.
13. **Hindi pages are not separately indexable** (unchanged product decision).
    Hindi is a cookie on the same URL. Googlebot always sees English, and the
    site emits no `hreflang`. Indexable Hindi pages would need their own URLs.

## 6. Recommendations for Search Console

1. Deploy, then run the checks in section 7.
2. **Not found (404) → Validate fix.** The 15 redirected URLs will move to
   "Page with redirect", which is the correct permanent status. The 410s and
   the 6 intentional 404s drop out as Google recrawls.
3. **Excluded by 'noindex' tag → Validate fix.** The 25 landing pages now
   serve `index, follow`. The remaining entries are intentional and will stay.
4. **Leave "Page with redirect" and "Blocked by robots.txt" alone.** Their
   entries are correct permanent states. `/language/` URLs age out slowly now
   that nothing links to them.
5. **URL Inspection → Test live URL** for one landing page from the noindex
   report (for example `/loans/gold-loan/gold-loan-for-agricultural-needs`),
   then **Request indexing**.
6. Expect weeks, not days. Google recrawls old URLs slowly.

## 7. Deploy and post-deploy checks

1. Deploy as usual, then run `php artisan migrate --force` (adds the 22 rows)
   and `php artisan optimize:clear`.
2. On the server, run `php artisan seo:audit --base-url=https://fynnedge.com`.
3. Spot-check from outside the office network (or with `--resolve` to a
   Cloudflare IP):

```bash
curl -sI https://fynnedge.com/loans/personal-loans/personal-loan-for-wedding-fynnedge-marriage-loan | grep -iE '^(HTTP|location)'  # 301 -> /loans/personal-loans/personal-wedding-loan-personal-marriage-loan
curl -sI https://fynnedge.com/car-loan-calculator/  | grep -iE '^(HTTP|location)'   # 301 -> /calculators/emi/car-loan
curl -sI https://fynnedge.com/emi-calculator/       | grep -iE '^(HTTP|location)'   # 301 -> /calculators
curl -sI 'https://fynnedge.com/reasons-to-apply-for-personal-loans-for-an-amount-up-to-%E2%82%B910-lakhs/' | grep -iE '^(HTTP|location)'  # 301 -> /loans/personal-loans/10-lakh-personal-loan
curl -sI https://fynnedge.com/selecting-the-right-low-interest-loan/ | head -1    # 410
curl -sI https://fynnedge.com/mutual-fund/          | head -1                     # 404 (unchanged)
```

**Rollback:** run `php artisan migrate:rollback --step=1`. It removes only the
rows still exactly as shipped, so a row an admin edited is kept. You can also
switch individual rows off in Admin → Redirects.
