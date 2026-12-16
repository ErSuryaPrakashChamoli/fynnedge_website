<?php

use App\Enums\PublishStatus;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Setting;
use App\Modules\Cibil\Services\CibilSettings;
use App\Modules\Experian\Services\ExperianSettings;
use App\Support\UrlPath;
use Livewire\Livewire;

/**
 * Experian asked (December 2026) not to be named publicly. Visitors and
 * customers see "Exp" at /credit-score/exp; only the admin panel says Experian.
 */

/**
 * Every place an HTML document names Experian, in any case, with a little
 * context, so a failure shows where the name leaked.
 *
 * @return list<string>
 */
function experianMentionsIn(string $html): array
{
    preg_match_all('/.{0,60}experian.{0,60}/i', $html, $matches);

    return $matches[0];
}

it('never names Experian in the page source, the Livewire state included', function (string $path) {
    fakeAreachSms();
    fakeSurepassExperian();
    Setting::set(ExperianSettings::PUBLIC_SCORE_ENABLED, true);

    $response = $this->get($path);

    $response->assertOk();
    expect(experianMentionsIn($response->getContent()))->toBe([]);
})->with(['/', '/credit-score/exp']);

it('names the Exp page in the header menu and marks it as the current page there', function () {
    $response = $this->get('/credit-score/exp');

    $response->assertOk()->assertSee('Free Exp Score');
    expect($response->getContent())->toMatch('/href="'.preg_quote(route('credit-score.show', ['bureau' => 'exp']), '/').'"\s+aria-current="page"/');
});

it('keeps Experian unnamed on the CIBIL page while Experian answers it, through to the details step', function () {
    fakeAreachSms();
    fakeSurepassCibil();
    fakeSurepassExperian();
    Setting::set(CibilSettings::PUBLIC_SCORE_ENABLED, true);
    Setting::set(CibilSettings::PUBLIC_SCORE_USE_EXPERIAN, true);

    $details = Livewire::test('credit-score-check', ['bureau' => 'cibil'])
        ->set('mobileNumber', '9000000001')
        ->call('sendOtp')
        ->set('otpCode', lastTextedOtp())
        ->call('verifyOtp');

    $details->assertSet('step', 'details')->assertSet('disclosedSource', 'exp');
    expect(experianMentionsIn($details->html()))->toBe([]);
});

it('sends the old /credit-score/experian URL to /credit-score/exp with one permanent redirect', function () {
    $response = $this->get('/credit-score/experian');

    $response->assertMovedPermanently()->assertRedirect(url('/credit-score/exp'));
    expect(UrlPath::isRoutable('/credit-score/exp'))->toBeTrue();
});

it('answers 404 at /credit-score/experian once its redirect is removed, so the old URL never serves the page', function () {
    Redirect::query()->where('source_path', '/credit-score/experian')->delete();
    Redirect::forgetCache();

    $this->get('/credit-score/experian')->assertNotFound();
});

it('keeps showing FAQs an admin pinned to the Experian page on /credit-score/exp', function () {
    Faq::factory()->create(['question' => 'Pinned to the Exp page?', 'status' => PublishStatus::Published, 'placements' => ['credit-score.show:experian']]);

    $this->get('/credit-score/exp')->assertOk()->assertSee('Pinned to the Exp page?');
    $this->get('/credit-score/cibil')->assertOk()->assertDontSee('Pinned to the Exp page?');
});

it('drops Experian from the bureau lists on the live legal pages, in English and Hindi, and leaves other wording alone', function () {
    $privacy = Page::factory()->create([
        'slug' => 'privacy-policy',
        'body' => '<p>The bureaus you may know as CIBIL, Experian, Equifax or CRIF.</p>',
        'body_hi' => '<p>वे ब्यूरो जिन्हें आप CIBIL, Experian, Equifax या CRIF के नाम से जानते होंगे।</p>',
    ]);
    $terms = Page::factory()->create([
        'slug' => 'credit-report-terms',
        'body' => '<p>Commonly known by names like CIBIL, Experian, Equifax and CRIF.</p>',
        'body_hi' => '<p>आम तौर पर CIBIL, Experian, Equifax और CRIF जैसे नामों से जानी जाने वाली।</p>',
    ]);
    $reworded = Page::factory()->create(['slug' => 'disclaimer', 'body' => '<p>Experian, CIBIL and others.</p>']);

    (require database_path('migrations/2026_12_16_064433_rename_experian_credit_score_page_to_exp.php'))->up();

    expect($privacy->refresh())
        ->body->toBe('<p>The bureaus you may know as CIBIL, Equifax or CRIF.</p>')
        ->body_hi->toBe('<p>वे ब्यूरो जिन्हें आप CIBIL, Equifax या CRIF के नाम से जानते होंगे।</p>');
    expect($terms->refresh())
        ->body->toBe('<p>Commonly known by names like CIBIL, Equifax and CRIF.</p>')
        ->body_hi->toBe('<p>आम तौर पर CIBIL, Equifax और CRIF जैसे नामों से जानी जाने वाली।</p>');
    expect($reworded->refresh()->body)->toBe('<p>Experian, CIBIL and others.</p>');
});
