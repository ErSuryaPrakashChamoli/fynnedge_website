<?php

use App\Enums\LoanCategory;
use App\Models\ContactEnquiry;
use App\Models\LoanProduct;
use App\Modules\Analytics\Services\CampaignAttribution;

/**
 * The lead every example sends: the loan-page enquiry form, posted the way the
 * visitor's browser posts it, with no campaign tags of its own.
 */
function sendLoanEnquiryLater(LoanProduct $product): void
{
    test()->postJson("/loans/{$product->slug}/enquiry", [
        'name' => 'Rahul Sharma',
        'phone' => '9876543210',
        'loan_amount' => 500000,
    ])->assertCreated();
}

function campaignTestProduct(): LoanProduct
{
    return LoanProduct::factory()->published()->state(['category' => LoanCategory::PersonalLoan])->withCalculatorLimits()->create();
}

it('credits a lead sent from a later, untagged page to the campaign the visit landed with', function () {
    $product = campaignTestProduct();
    $this->get('/contact?utm_source=google&utm_medium=cpc&utm_campaign=diwali&utm_term=personal+loan&utm_content=banner-a')->assertOk();
    $this->get('/contact')->assertOk();

    sendLoanEnquiryLater($product);

    expect(ContactEnquiry::query()->sole()->only(CampaignAttribution::TAGS))->toBe([
        'utm_source' => 'google',
        'utm_medium' => 'cpc',
        'utm_campaign' => 'diwali',
        'utm_term' => 'personal loan',
        'utm_content' => 'banner-a',
    ]);
});

it('replaces every tag when the visit lands from a second campaign, so two campaigns never mix', function () {
    $product = campaignTestProduct();
    $this->get('/contact?utm_source=google&utm_campaign=diwali&utm_term=personal+loan')->assertOk();
    $this->get('/contact?utm_source=facebook&utm_campaign=holi')->assertOk();

    sendLoanEnquiryLater($product);

    expect(ContactEnquiry::query()->sole()->only(CampaignAttribution::TAGS))->toBe([
        'utm_source' => 'facebook',
        'utm_medium' => null,
        'utm_campaign' => 'holi',
        'utm_term' => null,
        'utm_content' => null,
    ]);
});

it('stores no campaign for a visit that arrived without tags', function () {
    $product = campaignTestProduct();
    $this->get('/contact')->assertOk();

    sendLoanEnquiryLater($product);

    expect(ContactEnquiry::query()->sole()->only(CampaignAttribution::TAGS))->each->toBeNull();
});

it('keeps tags as plain text of at most 100 characters and drops blank or malformed ones', function () {
    $product = campaignTestProduct();
    $this->get('/contact?'.http_build_query([
        'utm_source' => ' <b>google</b> ',
        'utm_medium' => ['cpc'],
        'utm_campaign' => str_repeat('a', 150),
        'utm_term' => '   ',
    ]))->assertOk();

    sendLoanEnquiryLater($product);

    expect(ContactEnquiry::query()->sole()->only(CampaignAttribution::TAGS))->toBe([
        'utm_source' => 'google',
        'utm_medium' => null,
        'utm_campaign' => str_repeat('a', 100),
        'utm_term' => null,
        'utm_content' => null,
    ]);
});
