<?php

use App\Enums\PublishStatus;
use App\Models\CreditScorePage;
use App\Models\Faq;
use App\Models\Setting;
use App\Modules\CreditScore\Enums\BureauName;
use App\Support\Localization\SiteLocale;
use App\Support\Pages\CreditScoreIndexing;
use App\Support\Pages\CreditScorePageContent;
use App\Support\Pages\PageSections;

it('gives every bureau page its own heading, content, meta tags and robots value', function () {
    Setting::set(CreditScorePageContent::settingKey(BureauName::Cibil), [
        'heading' => 'TEST CIBIL PAGE',
        'meta_title' => 'What is CIBIL Score?',
        'meta_description' => 'Learn about CIBIL score.',
    ]);
    Setting::set(CreditScorePageContent::settingKey(BureauName::Experian), [
        'heading' => 'TEST EXPERIAN PAGE',
        'meta_title' => 'How to Check Experian Score',
        'meta_description' => 'Learn how to check your Experian score.',
    ]);
    CreditScorePage::factory()->create(['bureau' => BureauName::Cibil, 'title' => 'About CIBIL', 'body' => '<p>TEST CONTENT CIBIL</p>']);
    CreditScorePage::factory()->create(['bureau' => BureauName::Experian, 'title' => 'About Experian', 'body' => '<p>TEST CONTENT EXPERIAN</p>']);
    CreditScoreIndexing::setIndexable(BureauName::Cibil, true);

    $cibil = $this->get('/credit-score/cibil');
    $experian = $this->get('/credit-score/exp');

    $cibil->assertSee(['<title>What is CIBIL Score?', 'Learn about CIBIL score.', '<meta name="robots" content="index, follow">'], false)
        ->assertSee(['TEST CIBIL PAGE', 'About CIBIL', 'TEST CONTENT CIBIL'])
        ->assertDontSee(['TEST EXPERIAN PAGE', 'TEST CONTENT EXPERIAN', 'How to Check Experian Score']);
    $experian->assertSee(['<title>How to Check Experian Score', 'Learn how to check your Experian score.', '<meta name="robots" content="noindex, nofollow">'], false)
        ->assertSee(['TEST EXPERIAN PAGE', 'About Experian', 'TEST CONTENT EXPERIAN'])
        ->assertDontSee(['TEST CIBIL PAGE', 'TEST CONTENT CIBIL', 'What is CIBIL Score?']);
});

it('falls back to the Website Settings meta title and description when the page\'s SEO section leaves them blank', function () {
    Setting::set(CreditScorePageContent::settingKey(BureauName::Experian), [
        'meta_title' => 'Check Your Experian Score',
        'meta_description' => 'Free Experian score in minutes.',
    ]);
    CreditScorePage::factory()->create(['bureau' => BureauName::Experian])
        ->seoMeta()->create(['keywords' => 'experian score']);

    $this->get('/credit-score/exp')
        ->assertSee('<title>Check Your Experian Score</title>', false)
        ->assertSee('<meta name="description" content="Free Experian score in minutes.">', false)
        ->assertSee('<meta name="keywords" content="experian score">', false);
});

it('points the page and its sitemap entry at the canonical URL its SEO section sets', function () {
    CreditScoreIndexing::setIndexable(BureauName::Cibil, true);
    CreditScorePage::factory()->create(['bureau' => BureauName::Cibil])
        ->seoMeta()->create(['canonical_url' => url('/cibil-score-guide')]);

    $this->get('/credit-score/cibil')->assertSee('<link rel="canonical" href="'.url('/cibil-score-guide').'">', false);
    expect($this->get('/sitemap.xml')->getContent())
        ->toContain('<loc>'.url('/cibil-score-guide').'</loc>')
        ->not->toContain('<loc>'.route('credit-score.show', ['bureau' => 'cibil']).'</loc>');
});

it('uses the default heading when a page row has none', function () {
    CreditScorePage::factory()->create(['bureau' => BureauName::Equifax, 'title' => null, 'body' => '<p>Equifax body.</p>']);

    $this->get('/credit-score/equifax')->assertSee(['About the Equifax score', 'Equifax body.']);
});

it('hides the About section when the body is only empty editor markup', function () {
    CreditScorePage::factory()->create(['bureau' => BureauName::Crif, 'title' => 'About CRIF', 'body' => '<p>&nbsp;</p>']);

    $this->get('/credit-score/crif')->assertOk()->assertDontSee('About CRIF');
});

it('shows the added sections even when the main content is empty, leaving out a section with no content', function () {
    CreditScorePage::factory()->create([
        'bureau' => BureauName::Crif,
        'title' => 'About CRIF',
        'body' => '<p>&nbsp;</p>',
        'sections' => [
            ['heading' => 'CRIF score ranges', 'body' => '<p>CRIF scores run from 300 to 900.</p>'],
            ['heading' => 'Empty CRIF section', 'body' => '<p></p>'],
            ['heading' => null, 'body' => '<p>Unheaded CRIF note.</p>'],
        ],
    ]);

    $this->get('/credit-score/crif')
        ->assertOk()
        ->assertSeeInOrder(['CRIF score ranges', 'CRIF scores run from 300 to 900.', 'Unheaded CRIF note.'])
        ->assertDontSee('About CRIF')
        ->assertDontSee('Empty CRIF section');
});

it('shows Hindi visitors the Hindi sections, and the English ones while there are none', function () {
    CreditScorePage::factory()->create([
        'bureau' => BureauName::Cibil,
        'sections' => [['heading' => 'What affects your score', 'body' => '<p>Repayment history.</p>']],
        'sections_hi' => [['heading' => 'आपके स्कोर पर क्या असर डालता है', 'body' => '<p>भुगतान इतिहास।</p>']],
    ]);
    CreditScorePage::factory()->create([
        'bureau' => BureauName::Experian,
        'sections' => [['heading' => 'Experian score ranges', 'body' => '<p>Experian ranges.</p>']],
    ]);

    $this->withUnencryptedCookie(SiteLocale::COOKIE, 'hi')->get('/credit-score/cibil')
        ->assertSee(['आपके स्कोर पर क्या असर डालता है', 'भुगतान इतिहास।'])
        ->assertDontSee('What affects your score');
    $this->withUnencryptedCookie(SiteLocale::COOKIE, 'hi')->get('/credit-score/exp')
        ->assertSee(['Experian score ranges', 'Experian ranges.']);
});

it('shows the main content where the admin moved it among the sections, and in the same place for Hindi visitors', function () {
    CreditScorePage::factory()->create([
        'bureau' => BureauName::Cibil,
        'title' => 'Main CIBIL heading',
        'body' => '<p>Main CIBIL body.</p>',
        'sections' => [
            ['heading' => 'Section one', 'body' => '<p>Section one body.</p>'],
            PageSections::mainContentMarker(),
            ['heading' => 'Section two', 'body' => '<p>Section two body.</p>'],
        ],
        'sections_hi' => [
            ['heading' => 'खंड एक', 'body' => '<p>खंड एक का विवरण।</p>'],
            ['heading' => 'खंड दो', 'body' => '<p>खंड दो का विवरण।</p>'],
        ],
    ]);

    $this->get('/credit-score/cibil')
        ->assertSeeInOrder(['Section one', 'Section one body.', 'Main CIBIL heading', 'Main CIBIL body.', 'Section two', 'Section two body.']);
    $this->withUnencryptedCookie(SiteLocale::COOKIE, 'hi')->get('/credit-score/cibil')
        ->assertSeeInOrder(['खंड एक', 'Main CIBIL body.', 'खंड दो']);
});

it('opens an opted-in page to search engines in robots.txt and the sitemap, and no other page', function () {
    CreditScoreIndexing::setIndexable(BureauName::Experian, true);

    $robots = $this->get('/robots.txt')->getContent();
    $sitemap = $this->get('/sitemap.xml')->getContent();

    expect($robots)->toContain("Disallow: /credit-score/\n")
        ->toContain("Allow: /credit-score/exp\n")
        ->not->toContain('experian')
        ->not->toContain('Allow: /credit-score/cibil');
    expect($sitemap)->toContain('<loc>'.route('credit-score.show', ['bureau' => 'exp']).'</loc>')
        ->not->toContain(route('credit-score.show', ['bureau' => 'cibil']));
});

it('shows an FAQ pinned to one bureau page only there, and one pinned to every page on all of them', function () {
    Faq::factory()->create(['question' => 'Only on CIBIL?', 'status' => PublishStatus::Published, 'placements' => ['credit-score.show:cibil']]);
    Faq::factory()->create(['question' => 'On every score page?', 'status' => PublishStatus::Published, 'placements' => ['credit-score.show']]);

    $this->get('/credit-score/cibil')->assertSee(['Only on CIBIL?', 'On every score page?']);
    $this->get('/credit-score/crif')->assertSee('On every score page?')->assertDontSee('Only on CIBIL?');
});
