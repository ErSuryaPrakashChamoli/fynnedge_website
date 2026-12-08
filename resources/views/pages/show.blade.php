<x-layouts.app handles-faqs :title="$page->seoTitle()" :description="$page->seoDescription()" :keywords="$page->seoKeywords()" :canonical="$page->seoCanonicalUrl()" :og-image="$page->seoOgImageUrl()" :social="$page->seoSocial()" :robots="$page->seoRobots()" :structured-data="$page->seoStructuredData()" :page-type="$page->seoPageType()" :schema-template="$page->seoSchemaTemplate()">
    <section class="mx-auto max-w-7xl px-6 py-14 lg:px-8">
        <x-ui.breadcrumbs :trail="[$page->title => null]" />

        <h1 class="mt-5 text-balance font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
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

        @if (($grievanceLevels ?? collect())->isNotEmpty())
            {{-- min-w matches the lender comparison table's approach: without it the
                 four columns squeezed into a phone and wrapped "Turn-around Time"
                 onto three lines. It now takes a readable width and scrolls inside
                 this container, leaving the page itself unscrollable. --}}
            <div data-reveal="zoom" class="mt-10 overflow-x-auto rounded-2xl border border-line">
                <table class="w-full min-w-[42rem] text-left text-sm">
                    <thead class="bg-surface-2 text-xs font-semibold uppercase tracking-wide text-ink-faint">
                        <tr>
                            <th class="whitespace-nowrap px-5 py-3">{{ __('Level') }}</th>
                            <th class="whitespace-nowrap px-5 py-3">{{ __('Turn-around Time') }}</th>
                            <th class="px-5 py-3">{{ __('Name & Designation') }}</th>
                            <th class="px-5 py-3">{{ __('Contact') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($grievanceLevels as $level)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 align-top font-medium text-ink">{{ $level->level }}</td>
                                <td class="whitespace-nowrap px-5 py-4 align-top text-ink-muted">{{ $level->turnaround_time }}</td>
                                <td class="px-5 py-4 align-top">
                                    <p class="text-ink">{{ __('Name:') }} <span class="font-semibold">{{ $level->contact_name }}</span></p>
                                    <p class="mt-1 text-ink-muted">{{ __('Designation:') }} {{ $level->designation }}</p>
                                </td>
                                <td class="px-5 py-4 align-top text-ink-muted">
                                    @if ($level->address)
                                        <p>{{ __('Address:') }} {{ $level->address }}</p>
                                    @endif
                                    @if ($level->phone)
                                        <p class="mt-1">{{ __('Phone:') }} <span class="font-semibold text-ink">{{ $level->phone }}</span></p>
                                    @endif
                                    @if ($level->email)
                                        <p class="mt-1">{{ __('Email:') }} <a href="mailto:{{ $level->email }}" class="text-accent">{{ $level->email }}</a></p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-site.faq-accordion :faqs="$faqs" />
        <x-site.faq-json-ld :faqs="$faqs" />

        {{-- Last in the page's own content, under the FAQs: when this content last changed. --}}
        <x-site.updated-at :at="$page->updated_at" class="mt-12" />
    </section>
</x-layouts.app>
