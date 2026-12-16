<x-layouts.portal :title="__('Refresh my :bureau score', ['bureau' => $bureau->publicLabel()])" :customer="$customer">
    <div class="grid gap-8 lg:grid-cols-[1fr_1.1fr] lg:items-start">
        <div class="flex flex-col gap-4 text-sm text-ink-muted">
            <p>{{ __('A refresh asks :bureau for your latest score. We send a one-time code to your registered mobile and ask for your consent again — signing in alone never starts a credit check.', ['bureau' => $bureau->publicLabel()]) }}</p>
            @if ($eligibility->latestSuccess)
                <p>{{ __('Your last saved report is from :date. It stays available whatever the result of this refresh.', ['date' => $eligibility->latestSuccess->completed_at->translatedFormat('d M Y')]) }}</p>
            @endif
            <a href="{{ route('portal.credit-score') }}" class="font-medium text-accent underline">{{ __('Back to my credit score') }}</a>
        </div>

        <div>
            @if ($eligibility->isAvailable())
                <livewire:credit-score-check :bureau="$bureau->slug()" context="portal" />
            @else
                <x-portal.refresh-status :eligibility="$eligibility" />
            @endif
        </div>
    </div>
</x-layouts.portal>
