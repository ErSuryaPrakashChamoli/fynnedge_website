@php
    $author ??= null;
@endphp
<x-layouts.app :title="$article->seoTitle()" :description="$article->seoDescription()" :keywords="$article->seoKeywords()" :canonical="$article->seoCanonicalUrl()" :og-image="$article->seoOgImageUrl() ?? $article->imageUrl()" :social="$article->seoSocial()" :robots="$article->seoRobots()" :structured-data="$article->seoStructuredData()" :page-type="$article->seoPageType()" :schema-template="$article->seoSchemaTemplate()" og-type="article">
    <section class="mx-auto max-w-7xl px-6 py-14 lg:px-8">
        <x-ui.breadcrumbs :trail="[__('Resources') => route('resources.index'), $article->title => null]" />

        <p class="mt-5 font-mono text-xs text-ink-faint">{{ $article->publishedOn()->translatedFormat('d M Y') }}</p>
        <h1 class="mt-3 text-balance font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
            {{ $article->title }}
        </h1>
        @if ($article->excerpt)
            <p class="mt-3 text-lg text-ink-muted text-justify hyphens-auto">{{ $article->excerpt }}</p>
        @endif

        <x-site.article-byline :author="$author" class="mt-5" />

        {{-- Near the top of the article, so it can be the page's Largest Contentful Paint: never lazy. --}}
        @if ($article->imageUrl())
            @php
                $imageSrcset = $article->imageSrcset();
                $imageSize = $article->imageDimensions();
            @endphp
            <div class="relative mt-8">
                <picture class="block">
                    @if ($imageSrcset)
                        <source type="image/webp" srcset="{{ $imageSrcset }}" sizes="(min-width: 1280px) 1216px, (min-width: 1024px) calc(100vw - 64px), calc(100vw - 48px)">
                    @endif
                    <img
                        src="{{ $article->imageUrl() }}"
                        alt="{{ $article->image_alt ?? '' }}"
                        @if ($imageSize) width="{{ $imageSize[0] }}" height="{{ $imageSize[1] }}" @endif
                        class="block max-h-[28rem] w-full rounded-2xl object-cover"
                    >
                </picture>
                <x-site.article-image-button :article="$article" />
            </div>
        @endif

        @if ($article->body)
            <div class="rich-text mt-10 max-w-none text-ink-muted text-justify hyphens-auto">
                {!! $article->body !!}
            </div>
        @endif

        <x-site.article-author-box :author="$author" class="mt-12" />

        {{-- Newsletter CTA: after the article, before the schema block, so it reads
             as the natural next step rather than interrupting the article. --}}
        <x-site.newsletter-form
            class="mt-12"
            source="blog"
            :source-url="route('resources.show', $article, absolute: false)"
            :heading="__('Enjoyed this article?')"
            :description="__('Get practical financial insights, loan tips and useful money guidance from FynnEdge directly in your inbox.')"
        />

        <script type="application/ld+json">
            {!! json_encode(array_filter([
                '@@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $article->title,
                'description' => $article->excerpt,
                'datePublished' => $article->publishedOn()->toIso8601String(),
                'dateModified' => $article->updated_at->toIso8601String(),
                'image' => $article->seoOgImageUrl() ?? $article->imageUrl(),
                // The named author when one is assigned (Blog & Content → Authors); otherwise FynnEdge itself.
                'author' => $author ? array_filter([
                    '@type' => 'Person',
                    'name' => $author->name,
                    'jobTitle' => $author->designation,
                    'image' => $author->photoUrl(),
                    'url' => route('resources.authors.show', $author->slug),
                    'sameAs' => $author->profile_url ? [$author->profile_url] : null,
                ]) : ['@id' => \App\Support\Seo\SchemaGraph::organizationId()],
                'publisher' => ['@id' => \App\Support\Seo\SchemaGraph::organizationId()],
                'mainEntityOfPage' => ['@id' => ($article->seoCanonicalUrl() ?: url()->current()).'#webpage'],
            ])) !!}
        </script>

        {{-- Last in the page's own content, under the newsletter box: when this article last changed. --}}
        <x-site.updated-at :at="$article->updated_at" class="mt-12" />
    </section>
</x-layouts.app>
