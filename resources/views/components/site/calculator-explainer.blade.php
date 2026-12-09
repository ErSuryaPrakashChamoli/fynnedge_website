@props([
    'heading' => __('About this calculator'),
    'body' => null,
    'sectionsBefore' => [],
    'sectionsAfter' => [],
    'eligibilityUrl' => null,
    'applyUrl' => null,
    'applyLabel' => __('Apply for this loan'),
])

@if ($body || $sectionsBefore || $sectionsAfter || $eligibilityUrl || $applyUrl)
    <div data-reveal="fade" class="mt-14 border-t border-line pt-10">
        <x-site.content-sections :sections="$sectionsBefore" />

        @if ($body)
            <h2 @class(['font-display text-2xl font-semibold text-ink', 'mt-10' => $sectionsBefore])>{{ $heading }}</h2>
            <div class="rich-text mt-4 max-w-none text-ink-muted text-justify hyphens-auto">
                {!! $body !!}
            </div>
        @endif

        <x-site.content-sections :sections="$sectionsAfter" :class="$body || $sectionsBefore ? 'mt-10' : ''" />

        @if ($eligibilityUrl || $applyUrl)
            <div class="mt-8 flex flex-wrap gap-3">
                @if ($eligibilityUrl)
                    <x-ui.button tag="a" :href="$eligibilityUrl" size="lg">{{ __('Check Your Eligibility') }}</x-ui.button>
                @endif
                @if ($applyUrl)
                    <x-ui.button tag="a" :href="$applyUrl" variant="secondary" size="lg">{{ $applyLabel }}</x-ui.button>
                @endif
            </div>
        @endif
    </div>
@endif
