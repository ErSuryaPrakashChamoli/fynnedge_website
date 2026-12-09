<x-layouts.app handles-faqs :title="$content['meta_title']" :description="$content['meta_description']" :robots="$robots">
    <section class="mx-auto max-w-7xl px-6 py-14 lg:px-8">
        <x-ui.breadcrumbs :trail="[__('Calculators') => route('calculators.index'), __(':loan EMI Calculator', ['loan' => $category->getLabel()]) => null]" />

        <h1 class="mt-5 text-balance font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
            {{ $content['heading'] }}
        </h1>
        <p class="mt-3 text-ink-muted text-justify hyphens-auto">
            {{ $content['description'] }}
        </p>

        <div class="mt-10">
            @if ($category->isHybridRepayment())
                <livewire:flexi-hybrid-calculator :key="'calc-'.$category->value" />
            @else
                <livewire:emi-calculator :category="$category->value" :key="'calc-'.$category->value" />
            @endif
        </div>

        {{-- The standard EMI calculator renders its own "About" panel; only the Flexi Hybrid one needs it here. --}}
        @if ($about)
            <x-site.calculator-explainer :heading="$about['heading']" :body="$about['body']" :sections-before="$about['sections_before']" :sections-after="$about['sections_after']" />
        @endif
    </section>
</x-layouts.app>
