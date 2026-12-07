@use('App\Enums\ImageButtonPosition')
@props(['article'])

{{-- The editor's optional button in one corner of an article's cover image. Place it inside the image's `relative` wrapper. --}}
@if ($imageButtonUrl = $article->imageButtonUrl())
    <a
        href="{{ $imageButtonUrl }}"
        @if ($article->image_button_opens_new_tab) target="_blank" rel="noopener" @endif
        data-image-button="{{ $article->imageButtonPosition()->value }}"
        {{ $attributes->class([
            'absolute z-10 inline-block max-w-[calc(100%-1.5rem)] truncate rounded-full bg-accent px-4 py-2 text-sm font-medium tracking-tight text-white shadow-md transition duration-150 hover:bg-accent-strong focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white motion-reduce:transition-none',
            match ($article->imageButtonPosition()) {
                ImageButtonPosition::TopLeft => 'top-3 left-3 sm:top-4 sm:left-4',
                ImageButtonPosition::TopRight => 'top-3 right-3 sm:top-4 sm:right-4',
                ImageButtonPosition::BottomLeft => 'bottom-3 left-3 sm:bottom-4 sm:left-4',
                ImageButtonPosition::BottomRight => 'bottom-3 right-3 sm:bottom-4 sm:right-4',
            },
        ]) }}
    >{{ $article->image_button_label }}</a>
@endif
