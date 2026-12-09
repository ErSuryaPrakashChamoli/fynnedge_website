{{-- The extra content sections an admin added below a page's main content
     (HasContentSections::contentSections()): each section's heading as an H2,
     when it has one, then its rich body. Renders nothing for an empty list. --}}
@props([
    'sections' => [],
])

@if ($sections)
    <div {{ $attributes->class(['flex flex-col gap-10']) }}>
        @foreach ($sections as $section)
            <section>
                @if ($section['heading'])
                    <h2 class="font-display text-2xl font-semibold text-ink">{{ $section['heading'] }}</h2>
                @endif
                <div @class(['rich-text max-w-none text-ink-muted text-justify hyphens-auto', 'mt-4' => $section['heading']])>
                    {!! $section['body'] !!}
                </div>
            </section>
        @endforeach
    </div>
@endif
