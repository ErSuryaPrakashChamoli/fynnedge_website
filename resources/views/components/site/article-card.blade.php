@props(['article'])

{{-- The title link stretches over the whole card (after:inset-0), so the card stays clickable
     while the cover image button is a separate link, never one nested inside another. --}}
<div data-reveal="up stagger" class="group relative">
    <x-ui.card class="card-lift h-full transition-colors transition-shadow group-hover:bg-accent-soft group-hover:shadow-md group-hover:animate-card-swing">
        {{-- sizes: the image box inside a card in the 1/2/3-column grids on the homepage and /resources. --}}
        @if ($article->imageUrl())
            <div class="relative mb-5">
                <picture class="block">
                    @if ($imageSrcset = $article->imageSrcset())
                        <source type="image/webp" srcset="{{ $imageSrcset }}" sizes="(min-width: 1280px) 332px, (min-width: 1024px) calc(33vw - 95px), (min-width: 640px) calc(50vw - 94px), calc(100vw - 98px)">
                    @endif
                    <img
                        src="{{ $article->imageUrl() }}"
                        alt="{{ $article->image_alt ?? '' }}"
                        loading="lazy"
                        class="block aspect-video w-full rounded-xl object-cover"
                    >
                </picture>
                <x-site.article-image-button :article="$article" />
            </div>
        @endif
        <p class="font-mono text-xs text-ink-faint">{{ $article->publishedOn()->translatedFormat('d M Y') }}</p>
        <p class="mt-3 font-display text-xl font-semibold text-ink group-hover:text-accent">
            <a href="{{ route('resources.show', $article) }}" class="after:absolute after:inset-0 after:rounded-2xl focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-accent">{{ $article->title }}</a>
        </p>
        @if ($article->excerpt)
            <p class="mt-2 text-sm text-ink-muted">{{ $article->excerpt }}</p>
        @endif
        @if ($cardAuthor = $article->publicAuthor())
            <p class="mt-3 flex items-center gap-2 text-xs text-ink-faint">
                @if ($cardAuthorPhoto = $cardAuthor->photoUrl())
                    <img src="{{ $cardAuthorPhoto }}" alt="" width="20" height="20" loading="lazy" decoding="async" class="h-5 w-5 rounded-full object-cover">
                @endif
                <span>{{ __('Written by') }} <span class="font-medium text-ink-muted">{{ $cardAuthor->name }}</span></span>
            </p>
        @endif
        <span class="mt-4 inline-flex items-center gap-1 text-sm font-medium text-accent">
            {{ __('Read more') }}
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8h10m0 0-4-4m4 4-4 4" /></svg>
        </span>
    </x-ui.card>
</div>
