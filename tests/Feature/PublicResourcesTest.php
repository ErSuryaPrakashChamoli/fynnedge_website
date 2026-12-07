<?php

use App\Enums\ImageButtonPosition;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Support\Localization\SiteLocale;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Storage;

/**
 * A published article with a cover image and a button on it, merged with $attributes.
 *
 * @param  array<string, mixed>  $attributes
 */
function articleWithImageButton(array $attributes = []): Article
{
    Storage::fake('public');
    Storage::disk('public')->put('articles/cover.jpg', 'fake-image');

    return Article::factory()->published()->create([
        'slug' => 'guide-with-button',
        'title' => 'Guide with a button',
        'image_path' => 'articles/cover.jpg',
        'image_button_label' => 'Check eligibility',
        'image_button_url' => '/eligibility',
        ...$attributes,
    ]);
}

function imageButtonIn(string $html): ?Element
{
    return HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelector('#main-content a[data-image-button]');
}

it('shows the Resources nav link once an article is published', function () {
    Article::factory()->published()->create();

    $this->get('/')->assertOk()->assertSee(route('resources.index'), false);
});

it('renders the resources index with only published articles', function () {
    $published = Article::factory()->published()->create(['title' => 'How EMIs Work']);
    $draft = Article::factory()->create(['title' => 'Draft Guide', 'status' => PublishStatus::Draft]);

    $response = $this->get('/resources');

    $response->assertOk();
    $response->assertSee($published->title);
    $response->assertDontSee($draft->title);
});

it('lists the newest article first even when it has no publish date', function () {
    Article::factory()->published()->create(['title' => 'Older Dated Guide', 'published_at' => now()->subDay()]);
    Article::factory()->published()->create(['title' => 'Newest Undated Guide', 'published_at' => null]);

    $this->get('/resources')->assertOk()->assertSeeInOrder(['Newest Undated Guide', 'Older Dated Guide']);
});

it('shows a date on an article card even when no publish date was set', function () {
    $article = Article::factory()->published()->create(['published_at' => null, 'created_at' => now()->subDays(3)]);

    $this->get('/resources')->assertOk()->assertSee($article->created_at->format('d M Y'));
});

it('shows the cover image on the resources card and the article page when one is set', function () {
    Storage::fake('public');
    Storage::disk('public')->put('articles/cover.jpg', 'fake-image');

    $article = Article::factory()->published()->create([
        'slug' => 'guide-with-cover',
        'image_path' => 'articles/cover.jpg',
        'image_alt' => 'Coins stacked beside a notebook',
    ]);

    $this->get('/resources')
        ->assertOk()
        ->assertSee($article->imageUrl(), false)
        ->assertSee('alt="Coins stacked beside a notebook"', false);

    $this->get('/resources/guide-with-cover')
        ->assertOk()
        ->assertSee($article->imageUrl(), false)
        ->assertSee('alt="Coins stacked beside a notebook"', false);
});

it('renders a published article by slug', function () {
    $article = Article::factory()->published()->create(['slug' => 'how-emis-work']);

    $this->get('/resources/how-emis-work')->assertOk()->assertSee($article->title);
});

it('404s for a draft article on the public site', function () {
    Article::factory()->create(['slug' => 'draft-guide', 'status' => PublishStatus::Draft]);

    $this->get('/resources/draft-guide')->assertNotFound();
});

it('shows the cover image button on the blog card and the article page as its own link, keeping the card linked to the article', function () {
    $article = articleWithImageButton(['image_button_opens_new_tab' => true]);

    $listing = $this->get('/resources')->getContent();
    $page = $this->get('/resources/guide-with-button')->getContent();

    foreach ([$listing, $page] as $html) {
        $button = imageButtonIn($html);
        expect($button?->getAttribute('href'))->toBe('/eligibility');
        expect($button->textContent)->toBe('Check eligibility');
        expect($button->getAttribute('target'))->toBe('_blank');
        expect($button->getAttribute('rel'))->toBe('noopener');
    }
    $cardLink = HTMLDocument::createFromString($listing, LIBXML_NOERROR)
        ->querySelector('#main-content a[href="'.route('resources.show', $article).'"]');
    expect($cardLink?->textContent)->toBe('Guide with a button');
});

it('puts the cover image button in the corner the editor picked', function (ImageButtonPosition $position, array $expectedClasses) {
    articleWithImageButton(['image_button_position' => $position]);

    $button = imageButtonIn($this->get('/resources/guide-with-button')->getContent());

    expect($button)->not->toBeNull();
    foreach ($expectedClasses as $class) {
        expect($button->classList->contains($class))->toBeTrue("Expected the button to have the {$class} class.");
    }
    expect($button->hasAttribute('target'))->toBeFalse();
})->with([
    'top left' => [ImageButtonPosition::TopLeft, ['top-3', 'left-3']],
    'top right' => [ImageButtonPosition::TopRight, ['top-3', 'right-3']],
    'bottom left' => [ImageButtonPosition::BottomLeft, ['bottom-3', 'left-3']],
    'bottom right' => [ImageButtonPosition::BottomRight, ['bottom-3', 'right-3']],
]);

it('shows no cover image button when there is nothing safe to show', function (array $attributes) {
    articleWithImageButton($attributes);

    $response = $this->get('/resources/guide-with-button');

    expect(imageButtonIn($response->getContent()))->toBeNull();
    $response->assertDontSee('javascript:', false);
})->with([
    'a stored link a browser would run as script' => [['image_button_url' => 'javascript:alert(1)']],
    'no cover image' => [['image_path' => null]],
    'no button text' => [['image_button_label' => null]],
]);

it('escapes markup typed into the cover image button text', function () {
    articleWithImageButton(['image_button_label' => '<b onmouseover="alert(1)">Apply</b>']);

    $this->get('/resources/guide-with-button')
        ->assertSee('&lt;b onmouseover', false)
        ->assertDontSee('<b onmouseover', false);
});

it('shows the Hindi cover image button text to Hindi visitors', function () {
    articleWithImageButton(['image_button_label_hi' => 'पात्रता जांचें']);

    $html = $this->withUnencryptedCookie(SiteLocale::COOKIE, 'hi')->get('/resources/guide-with-button')->getContent();

    expect(imageButtonIn($html)?->textContent)->toBe('पात्रता जांचें');
});
