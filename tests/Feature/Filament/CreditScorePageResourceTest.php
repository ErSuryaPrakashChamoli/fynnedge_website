<?php

use App\Filament\Resources\CreditScorePages\Pages\CreateCreditScorePage;
use App\Filament\Resources\CreditScorePages\Pages\EditCreditScorePage;
use App\Filament\Resources\CreditScorePages\Pages\ListCreditScorePages;
use App\Models\CreditScorePage;
use App\Models\Setting;
use App\Models\User;
use App\Modules\CreditScore\Enums\BureauName;
use App\Support\Pages\CreditScoreIndexing;
use App\Support\Pages\CreditScorePageContent;
use Database\Seeders\RoleSeeder;
use Dom\HTMLDocument;
use Filament\Forms\Components\RichEditor;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
});

it('lists one row per credit score page', function () {
    $pages = collect(BureauName::cases())->map(fn (BureauName $bureau) => CreditScorePage::factory()->create(['bureau' => $bureau]));

    Livewire::test(ListCreditScorePages::class)->assertCanSeeTableRecords($pages);
});

it('creates the About content for a bureau page', function () {
    Livewire::test(CreateCreditScorePage::class)
        ->fillForm(['bureau' => 'experian', 'title' => 'About Experian', 'body' => '<p>New Experian copy.</p>'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(CreditScorePage::query()->where('bureau', 'experian')->first())
        ->title->toBe('About Experian')
        ->body->toContain('New Experian copy.');
});

it('edits one bureau page without changing another', function () {
    $cibil = CreditScorePage::factory()->create(['bureau' => BureauName::Cibil, 'body' => '<p>CIBIL copy.</p>']);
    $crif = CreditScorePage::factory()->create(['bureau' => BureauName::Crif, 'body' => '<p>CRIF copy.</p>']);

    Livewire::test(EditCreditScorePage::class, ['record' => $cibil->getRouteKey()])
        ->fillForm(['body' => '<p>Changed CIBIL copy.</p>'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($cibil->fresh()->body)->toContain('Changed CIBIL copy.')
        ->and($crif->fresh()->body)->toBe('<p>CRIF copy.</p>');
});

it('requires a bureau that has no page row yet', function () {
    CreditScorePage::factory()->create(['bureau' => BureauName::Cibil]);

    Livewire::test(CreateCreditScorePage::class)
        ->fillForm(['bureau' => 'cibil', 'body' => '<p>Duplicate.</p>'])
        ->call('create')
        ->assertHasFormErrors(['bureau' => 'unique']);
});

it('rejects a bureau that is not a real credit score page', function () {
    Livewire::test(CreateCreditScorePage::class)
        ->fillForm(['bureau' => 'check-cibil', 'body' => '<p>Nowhere to show this.</p>'])
        ->call('create')
        ->assertHasFormErrors(['bureau']);

    expect(CreditScorePage::query()->count())->toBe(0);
});

it('gives the content editors headings, lists, tables, links and image uploads in a taller writing area', function (string $field) {
    $page = CreditScorePage::factory()->create(['bureau' => BureauName::Cibil]);

    Livewire::test(EditCreditScorePage::class, ['record' => $page->getRouteKey()])
        ->assertFormFieldExists($field, fn (RichEditor $editor): bool => $editor->hasToolbarButton(['h1', 'h2', 'h3', 'paragraph', 'bulletList', 'orderedList', 'table', 'link', 'attachFiles', 'horizontalRule'])
            && $editor->getFileAttachmentsDiskName() === 'public'
            && $editor->getFileAttachmentsDirectory() === 'credit-score-pages'
            && str_contains($editor->getExtraInputAttributes()['style'] ?? '', 'min-height'));
})->with(['English content' => 'body', 'Hindi content' => 'body_hi']);

it('shows SEO content saved from the editor below the credit score check, with its headings, lists, tables, links and images', function () {
    $page = CreditScorePage::factory()->create(['bureau' => BureauName::Cibil, 'body' => null]);
    $body = '<h1>Credit score guide</h1><h2>What is a CIBIL score?</h2><h3>How it is worked out</h3>'
        .'<p>Read our <a href="/loans/personal-loan">personal loan guide</a> or <a href="https://www.rbi.org.in" target="_blank">the RBI website</a>.</p>'
        .'<ul><li><p>Pay on time</p></li></ul>'
        .'<table><tbody><tr><th><p>Score</p></th></tr><tr><td><p>750+</p></td></tr></tbody></table>'
        .'<img src="/storage/credit-score-pages/score-bands.png" alt="Score bands chart">';

    Livewire::test(EditCreditScorePage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['title' => 'Understanding your CIBIL score', 'body' => $body])
        ->call('save')
        ->assertHasNoFormErrors();

    $html = $this->get('/credit-score/cibil')->getContent();
    $content = HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelector('#main-content .rich-text');
    expect($content)->not->toBeNull();
    expect($content->querySelector('h1')?->textContent)->toBe('Credit score guide');
    expect($content->querySelector('h2')?->textContent)->toBe('What is a CIBIL score?');
    expect($content->querySelector('h3')?->textContent)->toBe('How it is worked out');
    expect($content->querySelector('a[href="/loans/personal-loan"]')?->textContent)->toBe('personal loan guide');
    expect($content->querySelector('a[href="https://www.rbi.org.in"]')?->textContent)->toBe('the RBI website');
    expect($content->querySelector('ul li')?->textContent)->toBe('Pay on time');
    expect($content->querySelector('table td')?->textContent)->toBe('750+');
    expect($content->querySelector('img')?->getAttribute('alt'))->toBe('Score bands chart');
    expect($html)->toContain('Understanding your CIBIL score');
});

it('saves the page\'s SEO title, meta description and keywords, which win over the Website Settings defaults', function () {
    Setting::set(CreditScorePageContent::settingKey(BureauName::Cibil), [
        'meta_title' => 'Default CIBIL title',
        'meta_description' => 'Default CIBIL description.',
    ]);
    $page = CreditScorePage::factory()->create(['bureau' => BureauName::Cibil]);

    Livewire::test(EditCreditScorePage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['seoMeta' => [
            'title' => 'Free CIBIL Score Check Online',
            'description' => 'Check your CIBIL score free in two minutes.',
            'keywords' => ['cibil score', 'free credit score'],
        ]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->fresh()->seoMeta->keywords)->toBe('cibil score,free credit score');
    $this->get('/credit-score/cibil')
        ->assertSee('<title>Free CIBIL Score Check Online</title>', false)
        ->assertSee('<meta name="description" content="Check your CIBIL score free in two minutes.">', false)
        ->assertSee('<meta name="keywords" content="cibil score, free credit score">', false)
        ->assertDontSee('Default CIBIL');
});

it('switches search engine indexing for the page from its edit screen, in place of a robots setting', function (bool $wasIndexable, bool $indexable) {
    CreditScoreIndexing::setIndexable(BureauName::Equifax, $wasIndexable);
    $page = CreditScorePage::factory()->create(['bureau' => BureauName::Equifax]);

    Livewire::test(EditCreditScorePage::class, ['record' => $page->getRouteKey()])
        ->assertFormFieldHidden('seoMeta.robots')
        ->assertSchemaStateSet(['indexable' => $wasIndexable])
        ->fillForm(['indexable' => $indexable])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(CreditScoreIndexing::isIndexable(BureauName::Equifax))->toBe($indexable);
    $this->get('/credit-score/equifax')
        ->assertSee('<meta name="robots" content="'.($indexable ? 'index, follow' : 'noindex, nofollow').'">', false);
})->with([
    'turned on' => [false, true],
    'turned off' => [true, false],
]);

it('keeps the indexing switch from an admin who may not change the Credit Score Page settings', function () {
    $this->seed(RoleSeeder::class);
    Role::findByName('Marketing')->revokePermissionTo('View:CreditScorePageSettings');
    $marketing = User::factory()->create(['is_admin' => true]);
    $marketing->syncRoles(['Marketing']);
    CreditScoreIndexing::setIndexable(BureauName::Crif, true);
    $page = CreditScorePage::factory()->create(['bureau' => BureauName::Crif]);
    $this->actingAs($marketing);

    Livewire::test(EditCreditScorePage::class, ['record' => $page->getRouteKey()])
        ->assertFormFieldHidden('indexable')
        ->fillForm(['body' => '<p>Marketing copy.</p>', 'indexable' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(CreditScoreIndexing::isIndexable(BureauName::Crif))->toBeTrue();
    expect($page->fresh()->body)->toContain('Marketing copy.');
});
