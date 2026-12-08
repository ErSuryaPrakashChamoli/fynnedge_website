<x-layouts.app :title="$page->seoTitle()" :description="$page->seoDescription()" :keywords="$page->seoKeywords()" :canonical="$page->seoCanonicalUrl()" :og-image="$page->seoOgImageUrl()" :social="$page->seoSocial()" :robots="$page->seoRobots()" :structured-data="$page->seoStructuredData()" :page-type="$page->seoPageType('AboutPage')" :schema-template="$page->seoSchemaTemplate()">
    <section class="mx-auto max-w-7xl px-6 py-14 lg:px-8">
        <x-ui.breadcrumbs :trail="[$page->title => null]" />

        <h1 class="mt-5 max-w-2xl text-balance font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
            {{ $page->title }}
        </h1>
        @if ($page->excerpt)
            <p class="mt-3 text-lg text-ink-muted text-justify hyphens-auto">{{ $page->excerpt }}</p>
        @endif

        @if ($page->body)
            <div class="rich-text mt-10 max-w-none text-ink-muted text-justify hyphens-auto">
                {!! $page->body !!}
            </div>
        @endif
    </section>

    {{-- Founder message --}}
    <section class="border-t border-line bg-surface">
        <div data-reveal="left" class="mx-auto grid max-w-7xl gap-10 px-6 py-16 lg:grid-cols-[1fr_320px] lg:items-center lg:gap-16 lg:px-8">
            <div>
                <svg viewBox="0 0 32 24" fill="currentColor" class="h-8 w-8 text-accent-soft" aria-hidden="true"><path d="M0 24V14.4C0 6.4 4.8 1.1 12.6 0l1 3.4C9 4.7 6.5 7.6 6.1 12H13v12H0Zm18.8 0V14.4c0-8 4.8-13.3 12.6-14.4l1 3.4c-4.6 1.3-7.1 4.2-7.5 8.6H32v12H18.8Z" /></svg>

                <h2 class="mt-4 text-balance font-display text-2xl font-semibold leading-snug tracking-tight text-ink sm:text-3xl">
                    {{ $content['founder_heading'] }}
                    <span class="text-accent">{{ $content['founder_heading_accent'] }}</span>
                </h2>

                @if ($content['founder_points'] !== [])
                    <div class="mt-6 flex flex-col gap-4">
                        @foreach ($content['founder_points'] as $point)
                            <div class="flex items-start gap-3">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-accent"></span>
                                <p class="text-ink-muted">{{ $point['text'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                <p class="mt-6 font-display text-xl italic text-accent">{{ $content['founder_quote'] }}</p>

                <div class="mt-8">
                    <p class="font-display text-base font-semibold text-ink">{{ $founderName ?? __('[Founder name]') }}</p>
                    <p class="mt-1 text-sm text-ink-faint">{{ $content['founder_role'] }}</p>
                </div>
            </div>

            @if ($founderPhotoUrl)
                <picture class="block">
                    @if ($founderPhotoSrcset)
                        <source type="image/webp" srcset="{{ $founderPhotoSrcset }}" sizes="280px">
                    @endif
                    <img
                        src="{{ $founderPhotoUrl }}"
                        alt="{{ $founderName ?? $content['founder_role'] }}"
                        class="mx-auto aspect-[4/5] w-full max-w-[280px] rounded-2xl border border-line object-cover"
                    >
                </picture>
            @else
                <div class="mx-auto flex aspect-[4/5] w-full max-w-[280px] flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-line-strong bg-surface-2 text-center">
                    <span class="flex h-20 w-20 items-center justify-center rounded-full bg-accent-soft text-accent" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="currentColor" class="h-10 w-10"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.4 0-9 2.2-9 5v3h18v-3c0-2.8-4.6-5-9-5Z" /></svg>
                    </span>
                    <p class="px-6 text-xs text-ink-faint">{{ __('Founder photo coming soon') }}</p>
                </div>
            @endif
        </div>
    </section>

    {{-- Mission & vision --}}
    <section class="border-t border-line bg-surface-2">
        <div class="mx-auto grid max-w-7xl gap-6 px-6 py-16 sm:grid-cols-2 lg:px-8">
            <x-ui.card data-reveal="zoom stagger" class="card-lift transition-colors transition-shadow hover:bg-accent-soft hover:shadow-md hover:animate-card-swing">
                <x-ui.badge tone="accent">{{ $content['mission_label'] }}</x-ui.badge>
                <p class="mt-4 text-balance font-display text-xl font-semibold text-ink">{{ $content['mission_title'] }}</p>
                <p class="mt-3 text-sm text-ink-muted">{{ $content['mission_body'] }}</p>
            </x-ui.card>
            <x-ui.card data-reveal="zoom stagger" class="card-lift transition-colors transition-shadow hover:bg-accent-soft hover:shadow-md hover:animate-card-swing">
                <x-ui.badge tone="pass">{{ $content['vision_label'] }}</x-ui.badge>
                <p class="mt-4 text-balance font-display text-xl font-semibold text-ink">{{ $content['vision_title'] }}</p>
                <p class="mt-3 text-sm text-ink-muted">{{ $content['vision_body'] }}</p>
            </x-ui.card>
        </div>
    </section>

    {{-- Why FynnEdge --}}
    <section class="border-t border-line bg-surface">
        <div class="mx-auto max-w-7xl px-6 py-16 lg:px-8">
            <x-site.why-fynnedge />
        </div>
    </section>

    {{-- Life at FynnEdge --}}
    <section class="border-t border-line bg-surface-2">
        <div data-reveal="right" class="mx-auto max-w-7xl px-6 py-16 lg:px-8">
            <p class="font-mono text-xs font-semibold uppercase tracking-[0.14em] text-accent">{{ $content['life_eyebrow'] }}</p>
            <h2 class="mt-3 max-w-xl text-balance font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                {{ $content['life_heading'] }}
            </h2>
            <p class="mt-3 text-ink-muted text-justify hyphens-auto">{{ $content['life_description'] }}</p>

            @if ($companyPhotos->isNotEmpty())
                <div class="relative mt-8 overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_5%,black_95%,transparent)]">
                    <div class="flex w-max animate-marquee-reverse items-center gap-4 hover:[animation-play-state:paused] motion-reduce:animate-none">
                        @for ($copy = 0; $copy < 2; $copy++)
                            <div class="flex shrink-0 items-center gap-4" @if ($copy === 1) aria-hidden="true" @endif>
                                @foreach ($companyPhotos as $photo)
                                    <img
                                        src="{{ $photo->photoUrl() }}"
                                        alt="{{ $photo->photo_alt ?: ($photo->caption ?: __('Life at FynnEdge')) }}"
                                        class="h-48 w-64 shrink-0 rounded-xl object-cover"
                                        loading="lazy"
                                    >
                                @endforeach
                            </div>
                        @endfor
                    </div>
                </div>
            @endif

            @if ($content['values'] !== [])
                <div class="mt-10 grid gap-6 sm:grid-cols-3">
                    @foreach ($content['values'] as $value)
                        <div data-reveal="up stagger">
                            <p class="font-display text-lg font-semibold text-ink">{{ $value['title'] }}</p>
                            @if ($value['body'] ?? '')
                                <p class="mt-2 text-sm text-ink-muted">{{ $value['body'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Work with us --}}
    <section class="border-t border-line bg-accent">
        <div data-reveal="zoom" class="mx-auto max-w-7xl px-6 py-16 text-center lg:px-8">
            <h2 class="mx-auto max-w-xl text-balance font-display text-2xl font-semibold text-white sm:text-3xl">
                {{ $content['work_heading'] }}
            </h2>
            <p class="mx-auto mt-3 max-w-lg text-white/80">{{ $content['work_description'] }}</p>
            <x-ui.button tag="a" :href="route('careers')" variant="inverse" class="mt-6">
                {{ $content['work_button_label'] }}
            </x-ui.button>
        </div>
    </section>
</x-layouts.app>
