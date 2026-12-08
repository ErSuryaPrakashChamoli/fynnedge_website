<x-layouts.app handles-faqs handles-video-testimonials :title="$landingPage->seoTitle()" :description="$landingPage->seoDescription()" :keywords="$landingPage->seoKeywords()" :canonical="$landingPage->seoCanonicalUrl()" :og-image="$landingPage->seoOgImageUrl()" :social="$landingPage->seoSocial()" :robots="$landingPage->seoRobots()" :structured-data="$landingPage->seoStructuredData()" :page-type="$landingPage->seoPageType()" :schema-template="$landingPage->seoSchemaTemplate()" :schema-nodes="$schemaNodes">
    {{--
        Same microdata + data-ai-context treatment as loans/show.blade.php —
        see the comment there for why the FAQ accordion is deliberately left
        out of the microdata.
    --}}
    {{--
        Same hero-with-form treatment as loans/show.blade.php. The landing page's
        own title is what :product resolves to in the admin-editable heading, so
        "Apply for a :product" reads as this page's subject rather than the
        parent product's. The lead still points at the parent loan product;
        source_url is what preserves which of the two pages it came from.
    --}}
    <div itemscope itemtype="https://schema.org/Service">
        <link itemprop="url" href="{{ route('loans.landing-pages.show', ['loanProduct' => $loanProduct, 'landingPage' => $landingPage]) }}">
        <meta itemprop="serviceType" content="{{ $loanProduct->category->getLabel() }}">

        <x-site.loan-enquiry
            :loan-product="$loanProduct"
            :label="$landingPage->title"
            :description="$landingPage->excerpt ?: $loanProduct->summary"
        >
            <x-slot:breadcrumbs>
                <x-ui.breadcrumbs :trail="[
                    __('Loans') => route('loans.index'),
                    $loanProduct->name => route('loans.show', $loanProduct),
                    $landingPage->title => null,
                ]" />
            </x-slot:breadcrumbs>

            <x-ui.button tag="a" :href="route('loans.apply', $loanProduct)">
                {{ $landingPage->cta_label ?: __('Check Your Eligibility') }}
            </x-ui.button>
            <x-ui.button tag="a" :href="route('loans.show', $loanProduct)" variant="secondary">
                {{ __(':product overview', ['product' => $loanProduct->name]) }}
            </x-ui.button>
        </x-site.loan-enquiry>

    <article class="mx-auto max-w-7xl px-6 pb-14 lg:px-8">
        @if ($landingPage->body)
            <div data-reveal="fade" class="rich-text mt-12 max-w-none text-ink-muted text-justify hyphens-auto">
                {!! \App\Support\Rates\RateText::render($landingPage->body) !!}
            </div>
        @endif

        @if ($otherLocations->isNotEmpty())
            <nav data-reveal="fade" class="mt-12" aria-label="{{ __(':product in other cities', ['product' => $loanProduct->name]) }}" data-ai-context="Other cities">
                <h2 class="font-display text-xl font-semibold text-ink">{{ __(':product in other cities', ['product' => $loanProduct->name]) }}</h2>
                <p class="mt-2 text-sm text-ink-faint">{{ __('The same partner lenders and eligibility check are available across these metro and prime cities.') }}</p>
                <ul class="mt-6 flex flex-wrap gap-2">
                    @foreach ($otherLocations as $location)
                        <li>
                            <a href="{{ route('loans.landing-pages.show', ['loanProduct' => $loanProduct, 'landingPage' => $location]) }}" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-surface px-4 py-2 text-sm text-ink-muted transition-colors hover:border-accent hover:text-accent">
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 17.5s5.5-4.6 5.5-9.25a5.5 5.5 0 1 0-11 0C4.5 12.9 10 17.5 10 17.5Z" /><circle cx="10" cy="8.25" r="1.9" /></svg>
                                {{ $location->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if ($calculatorSupported)
            <div data-reveal="down" class="mt-12" data-ai-context="EMI Calculator">
                <h2 class="font-display text-xl font-semibold text-ink">{{ __(':product EMI calculator', ['product' => $landingPage->title]) }}</h2>
                <p class="mt-2 text-sm text-ink-faint">{{ __('Estimate your monthly instalment and see the full year-by-year principal and interest breakdown.') }}</p>
                <div class="mt-6">
                    {{--
                        show-loan-details is false for the same reason it is on
                        loans/show.blade.php: this page already renders the FAQ
                        accordion, its JSON-LD, the lender comparison and the
                        related content that the calculator's "About this loan"
                        panel would otherwise repeat. Leaving it on emitted a
                        second FAQPage node carrying the *same* #faq @id as the
                        one below, and showed every FAQ twice.
                    --}}
                    <livewire:emi-calculator :category="$loanProduct->category->value" :show-loan-details="false" :key="'calc-'.$landingPage->id" />
                </div>
            </div>
        @endif


        <x-site.lender-comparison-table :offers="$loanProduct->lenderProducts" :loan-product="$loanProduct" />

        <x-site.why-fynnedge class="mt-12" :heading="__('You could go directly to a bank. But why apply for a :product through us?', ['product' => $landingPage->title])" />

        <x-site.testimonials :testimonials="$testimonials" />

        <x-site.video-testimonials embedded class="mt-12" />

        <x-site.faq-accordion :faqs="$faqs" data-ai-context="Frequently Asked Questions" />
        <x-site.faq-json-ld :faqs="$faqs" />

        {{-- Last in the page's own content, under the FAQs: when this content last changed. --}}
        <x-site.updated-at :at="$landingPage->updated_at" class="mt-12" />
    </article>
    </div>
</x-layouts.app>
