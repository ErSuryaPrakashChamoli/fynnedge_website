<?php

namespace App\Providers;

use App\Enums\ContentCacheSection;
use App\Enums\LoanCategory;
use App\Models\LoanProduct;
use App\Models\NavigationLink;
use App\Models\Page;
use App\Models\Setting;
use App\Modules\Cibil\Services\CibilSettings;
use App\Modules\Cibil\Services\SurepassCibilService;
use App\Modules\CreditBureau\Contracts\CreditBureauProvider;
use App\Modules\CreditBureau\Services\SurepassClient;
use App\Modules\CreditScore\Contracts\CreditScoreProvider;
use App\Modules\CreditScore\Enums\BureauName;
use App\Modules\Equifax\Services\EquifaxSettings;
use App\Modules\Equifax\Services\SurepassEquifaxService;
use App\Modules\Experian\Services\ExperianSettings;
use App\Modules\Experian\Services\SurepassExperianService;
use App\Modules\FynnOn\Listeners\QueueLeadsForFynnOn;
use App\Modules\MobileOtp\Contracts\SmsProvider;
use App\Support\Analytics\TrackingScripts;
use App\Support\ApiClients\AuthenticateApiClient;
use App\Support\Contact\OfficeMap;
use App\Support\ContentCache\ContentCache;
use App\Support\Media\ResponsiveImage;
use App\Support\Rates\RateBook;
use App\Support\Seo\Sitemap;
use App\Support\Theme\SiteThemeStyles;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\ViewErrorBag;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Per request/job: RateBook memoises the published rates it read, and
        // a long-lived worker must not carry one request's memo into the next.
        $this->app->scoped(RateBook::class);

        // Per request/job too: the content cache memoises the section versions
        // and values it read, and its pending invalidations.
        $this->app->scoped(ContentCache::class);

        $this->app->bind(
            CreditBureauProvider::class,
            fn () => $this->app->make(config('services.credit_bureau.provider')),
        );

        $this->app->bind(
            CreditScoreProvider::class,
            fn () => $this->app->make(config('services.credit_score.provider')),
        );

        // Equifax may have its own Surepass token (SUREPASS_EQUIFAX_TOKEN); unset, it shares CRIF's.
        $this->app->when(SurepassEquifaxService::class)
            ->needs(SurepassClient::class)
            ->give(fn (): SurepassClient => EquifaxSettings::surepassClient());

        // Experian likewise (SUREPASS_EXPERIAN_TOKEN); unset, it shares CRIF's.
        $this->app->when(SurepassExperianService::class)
            ->needs(SurepassClient::class)
            ->give(fn (): SurepassClient => ExperianSettings::surepassClient());

        // CIBIL: its own token ONLY (SUREPASS_CIBIL_TOKEN) — never the shared one.
        $this->app->when(SurepassCibilService::class)
            ->needs(SurepassClient::class)
            ->give(fn (): SurepassClient => CibilSettings::surepassClient());

        // Resolved by name from config/mobile_otp.php, so swapping or adding an SMS
        // gateway never touches a controller, action or form. An unknown name fails
        // loudly rather than falling back to anything that might not really send.
        $this->app->bind(SmsProvider::class, function (): SmsProvider {
            $name = (string) config('mobile_otp.sms_provider');
            $class = config("mobile_otp.providers.{$name}");

            if (! is_string($class)) {
                throw new InvalidArgumentException("Unknown mobile OTP SMS provider [{$name}]. Check MOBILE_OTP_SMS_PROVIDER.");
            }

            return $this->app->make($class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // New website leads → FynnOn LMS (queued; inert until FYNNON_LMS_URL/TOKEN are set).
        QueueLeadsForFynnOn::register();

        // The `api-client` guard (config/auth.php): API keys of other systems.
        Auth::viaRequest('api-key', new AuthenticateApiClient);

        // /credit-score/{bureau} and the portal's refresh URL carry the bureau's
        // public slug, which for Experian is "exp" (BureauName::slug()). Only
        // a slug answers: /credit-score/experian is a redirects row.
        Route::bind('bureau', fn (string $slug): BureauName => BureauName::fromSlug($slug) ?? abort(404));

        // Gold Loan, Two Wheeler, Term, Tractor and Mudra loans are excluded here to keep
        // this list short — they stay listed everywhere else (home, /loans, header mega-menu).
        // Cached as rows (the header and the footer each ran this query on
        // every page) and hydrated into models for the views.
        View::composer(
            ['components.site.header', 'components.site.footer'],
            fn ($view) => $view->with('loanProducts', LoanProduct::hydrate(ContentCache::remember(
                'navigation-loan-products',
                [ContentCacheSection::LoanCatalog],
                fn (): array => LoanProduct::query()->published()->orderedForDisplay()
                    ->whereNotIn('category', [
                        LoanCategory::GoldLoan,
                        LoanCategory::TwoWheelerLoan,
                        LoanCategory::TermLoan,
                        LoanCategory::TractorLoan,
                        LoanCategory::MudraLoan,
                    ])
                    ->toBase()
                    ->get()
                    ->map(fn (object $row): array => (array) $row)
                    ->all(),
                scheduled: [LoanProduct::class],
            ))),
        );

        // The `web` group's ShareErrorsFromSession shares $errors with every view, and
        // the footer's newsletter form reads it. A missing page (no route, so no web
        // group) or a Gone rule's 410 still renders this layout, so give it an empty
        // bag. A request that went through the web group keeps its real one.
        View::composer('components.layouts.app', function (): void {
            if (! View::shared('errors')) {
                View::share('errors', new ViewErrorBag);
            }
        });

        // Shared across header, footer and the base layout (browser tab title) so the
        // name/logo/tagline/favicon an admin sets on the Settings page stays in sync
        // everywhere it appears, instead of three independently hard-coded copies.
        // Visitor text (tagline, disclaimer, address) is read in the visitor's
        // language via Setting::localized(); the brand and legal names stay as set.
        View::composer(
            ['components.site.header', 'components.site.footer', 'components.layouts.app'],
            fn ($view) => $view->with('siteBranding', [
                'name' => Setting::get('site_name', 'FynnEdge'),
                'tagline' => Setting::localized('site_tagline', 'Simplifying Loan, Amplifying Trust'),
                'logoUrl' => static::settingFileUrl('site_logo') ?? asset('fynnedge-icon.png'),
                // The small WebP copies of an uploaded logo (null for an SVG or before
                // they exist), so the 36px header logo isn't the full upload.
                'logoSrcset' => ResponsiveImage::srcset(Setting::get('site_logo'), widths: ResponsiveImage::LOGO_WIDTHS),
                'faviconUrl' => static::settingFileUrl('site_favicon') ?? asset('favicon.ico'),
                'faviconIsCustom' => (bool) Setting::get('site_favicon'),
                'defaultOgImageUrl' => static::settingFileUrl('seo_default_og_image'),
            ]),
        );

        View::composer(
            'components.site.footer',
            fn ($view) => $view->with('socialLinks', [
                'Instagram' => Setting::get('social_instagram'),
                'Facebook' => Setting::get('social_facebook'),
                'WhatsApp' => Setting::get('social_whatsapp'),
                'LinkedIn' => Setting::get('social_linkedin'),
                'X' => Setting::get('social_x'),
                'YouTube' => Setting::get('social_youtube'),
            ]),
        );

        View::composer(
            'components.site.footer',
            fn ($view) => $view->with('contactDetails', [
                'address' => Setting::localized('contact_address'),
                'phone' => Setting::get('contact_phone'),
                'email' => Setting::get('contact_email'),
            ]),
        );

        View::composer(
            'components.site.footer',
            fn ($view) => $view->with('grievanceContact', [
                'phone' => Setting::get('grievance_phone'),
                'email' => Setting::get('grievance_email'),
            ]),
        );

        View::composer(
            'components.site.footer',
            fn ($view) => $view->with('footerLegal', [
                'name' => Setting::get('footer_legal_name', 'FynnEdge Advisory (OPC) Pvt Ltd'),
                'disclaimer' => Setting::localized('footer_disclaimer', 'Loan approval is subject to lender policies, documentation and underwriting. Eligibility results shown on this site are indicative, not a guarantee of approval.'),
            ]),
        );

        // The office map card, switched on/off under Settings → Contact channels.
        // Left off /contact, which already shows the same map at full width.
        View::composer(
            'components.site.footer',
            fn ($view) => $view->with('footerMap', request()->routeIs('contact') ? null : OfficeMap::forFooter()),
        );

        // The footer's hardcoded Company/Legal links point at `pages` rows that
        // 404 unless published, so it only renders the ones live right now —
        // one query for all of them, never one per link.
        View::composer(
            'components.site.footer',
            fn ($view) => $view->with(
                'livePageSlugs',
                Page::query()->published()->whereIn('slug', Sitemap::publicPageSlugs())->pluck('slug')->all(),
            ),
        );

        // Admin-managed links appended alongside the footer's existing hardcoded
        // Company/Legal columns — never a replacement for them. Empty by default,
        // so an unconfigured install renders exactly as before.
        View::composer(
            'components.site.footer',
            fn ($view) => $view->with(
                'navigationLinks',
                NavigationLink::query()->active()->forLocation('footer')->whereNull('parent_id')->orderBy('sort_order')->get(),
            ),
        );

        // Analytics, verification and custom tracking tags, from the SEO & Analytics
        // settings page. Composed here — onto the one layout every public page uses —
        // rather than in each view, so a tag is injected exactly once per page and no
        // Blade file ever holds a measurement/container ID.
        View::composer(
            'components.layouts.app',
            fn ($view) => $view->with([
                'trackingHead' => TrackingScripts::head(),
                'trackingBodyStart' => TrackingScripts::bodyStart(),
                'trackingBodyEnd' => TrackingScripts::bodyEnd(),
            ]),
        );

        // Renders once, in the <head>, as a scoped <style> block overriding the
        // header/footer/main-content CSS variables an admin set on the Settings
        // page's Appearance section. Empty string (nothing rendered) when unset.
        View::composer(
            'components.layouts.app',
            fn ($view) => $view->with('siteThemeStyles', SiteThemeStyles::render()),
        );

        // Generous enough for a real applicant working through a multi-step journey with
        // back navigation, tight enough to blunt scripted spam against the eligibility
        // and application flow. Uncapped under the test runner so a large suite hitting
        // these routes from the same client IP within one process doesn't self-throttle.
        RateLimiter::for('public-forms', fn (Request $request) => app()->runningUnitTests()
            ? Limit::none()
            : Limit::perMinute(60)->by($request->ip()));

        // Tighter than the contact form: a newsletter signup triggers an email to an
        // address the submitter chose, so an unthrottled endpoint is a mail-bombing
        // tool aimed at third parties, not just a spam problem for us.
        RateLimiter::for('newsletter', fn (Request $request) => app()->runningUnitTests()
            ? Limit::none()
            : [Limit::perMinute(5)->by($request->ip()), Limit::perDay(20)->by($request->ip())]);

        RateLimiter::for('contact-form', fn (Request $request) => app()->runningUnitTests()
            ? Limit::none()
            : Limit::perMinute(5)->by($request->ip()));

        // Few fields, no session, JSON in and JSON out: the public enquiry forms are
        // the cheapest endpoints on the site to script against, so they get a per-IP
        // cap on top of the per-number cap inside RecordEnquiry. Both are needed — one
        // IP can walk through many numbers, and many IPs can hammer one number.
        RateLimiter::for('enquiry-forms', fn (Request $request) => app()->runningUnitTests()
            ? Limit::none()
            : [Limit::perMinute(5)->by($request->ip()), Limit::perDay(30)->by($request->ip())]);

        // The public OTP API. Sending costs money and lands on a stranger's phone, so
        // it is capped like the enquiry forms; RequestMobileOtp adds its own per-number
        // and per-IP hourly caps and the resend cooldown on top. Verifying is cheaper
        // but is where guessing happens — each challenge also locks after
        // mobile_otp.max_attempts wrong codes.
        RateLimiter::for('mobile-otp-send', fn (Request $request) => app()->runningUnitTests()
            ? Limit::none()
            : [Limit::perMinute(5)->by('minute:'.$request->ip()), Limit::perDay(30)->by('day:'.$request->ip())]);

        // The Equifax internal API (routes/equifax.php): per signed-in employee, so
        // one person's script cannot spend the Surepass balance or hammer report
        // reads. Not lifted under tests — the limit itself is tested.
        RateLimiter::for('equifax-api', fn (Request $request) => Limit::perMinute(30)->by('equifax:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        // The Experian internal API (routes/experian.php), on its own counter.
        RateLimiter::for('experian-api', fn (Request $request) => Limit::perMinute(30)->by('experian:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        // The CIBIL internal API (routes/cibil.php), on its own counter.
        RateLimiter::for('cibil-api', fn (Request $request) => Limit::perMinute(30)->by('cibil:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        // The external CIBIL API (routes/external.php): per API client (its service
        // account), so one system's runaway loop cannot spend the Surepass balance.
        RateLimiter::for('debt-consolidation-api', fn (Request $request) => Limit::perMinute(60)->by('debt-consolidation-api:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('cibil-external-api', fn (Request $request) => Limit::perMinute(60)->by('cibil-external:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('mobile-otp-verify', fn (Request $request) => app()->runningUnitTests()
            ? Limit::none()
            : [Limit::perMinute(10)->by('minute:'.$request->ip()), Limit::perHour(60)->by('hour:'.$request->ip())]);

        // The customer portal (/my-profile): per signed-in customer, so one
        // session cannot script report reads, PDF downloads or profile writes.
        RateLimiter::for('customer-portal', fn (Request $request) => app()->runningUnitTests()
            ? Limit::none()
            : Limit::perMinute(60)->by('customer-portal:'.($request->user('customer')?->getAuthIdentifier() ?? $request->ip())));
    }

    private static function settingFileUrl(string $key): ?string
    {
        $path = Setting::get($key);

        return $path ? Storage::disk('public')->url($path) : null;
    }
}
