<x-layouts.app :title="$content['meta_title']" :description="$content['meta_description']" :robots="$robots">
    <section class="mx-auto max-w-7xl px-6 py-14 lg:px-8">
        <x-ui.breadcrumbs :trail="[__('Calculators') => route('calculators.index'), __(':loan Prepayment Calculator', ['loan' => $category->getLabel()]) => null]" />

        <h1 class="mt-5 text-balance font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
            {{ $content['heading'] }}
        </h1>
        <p class="mt-3 text-ink-muted text-justify hyphens-auto">
            {{ $content['description'] }}
        </p>

        <div class="mt-10">
            <livewire:loan-prepayment-calculator :category="$category->value" :key="'prepay-'.$category->value" />
        </div>

        <x-site.calculator-explainer
            :heading="$about['heading']"
            :body="$about['body']"
            :sections-before="$about['sections_before']" :sections-after="$about['sections_after']"
            :eligibility-url="$eligibilityUrl"
            :apply-url="$applyUrl"
        />
    </section>
</x-layouts.app>
