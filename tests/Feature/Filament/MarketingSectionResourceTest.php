<?php

use App\Enums\PublishStatus;
use App\Filament\RelationManagers\RestorableAuditLogsRelationManager;
use App\Filament\Resources\MarketingSections\Pages\CreateMarketingSection;
use App\Filament\Resources\MarketingSections\Pages\EditMarketingSection;
use App\Filament\Resources\MarketingSections\Pages\ListMarketingSections;
use App\Models\MarketingSection;
use App\Models\User;
use App\Support\SocialVideos\SocialVideos;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
});

it('lists marketing sections', function () {
    MarketingSection::factory()->count(2)->create();

    Livewire::test(ListMarketingSections::class)->assertSuccessful();
});

it('creates a marketing section for a homepage placement', function () {
    Livewire::test(CreateMarketingSection::class)
        ->fillForm([
            'placement' => 'home_finance_cta',
            'heading' => 'Talk to a loan specialist today',
            'description' => 'Free, no-obligation guidance.',
            'cta_label' => 'Check Eligibility',
            'cta_url' => '/eligibility',
            'status' => PublishStatus::Published->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(MarketingSection::query()->where('placement', 'home_finance_cta')->exists())->toBeTrue();
});

it('creates the marketing section that words the social media videos section', function () {
    Livewire::test(CreateMarketingSection::class)
        ->fillForm([
            'placement' => SocialVideos::SECTION_PLACEMENT,
            'heading' => 'Money tips in a minute',
            'subheading' => 'Fresh from our feed',
            'status' => PublishStatus::Published->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(MarketingSection::query()->where('placement', SocialVideos::SECTION_PLACEMENT)->value('heading'))->toBe('Money tips in a minute');
});

it('shows the homepage finance CTA once a marketing section is published for it, replacing the hardcoded default', function () {
    MarketingSection::factory()->published()->create([
        'placement' => 'home_finance_cta',
        'heading' => 'Talk to a loan specialist today',
        'description' => 'Free, no-obligation guidance.',
        'cta_label' => 'Speak to us',
        'cta_url' => '/contact',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Talk to a loan specialist today')
        ->assertSee('Speak to us')
        ->assertDontSee('Not sure which loan or lender fits your profile?');
});

it('leaves the hardcoded homepage CTA in place when no marketing section is published for that placement', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Not sure which loan or lender fits your profile?');
});

it('restores a marketing section to a previous version from its history', function () {
    $section = MarketingSection::factory()->create(['heading' => 'Original heading']);
    $section->update(['heading' => 'Changed heading']);

    $updateLog = $section->auditLogs()->where('action', 'updated')->sole();

    Livewire::test(RestorableAuditLogsRelationManager::class, [
        'ownerRecord' => $section,
        'pageClass' => EditMarketingSection::class,
    ])
        ->callTableAction('restore', $updateLog);

    expect($section->fresh()->heading)->toBe('Original heading');
});

it('opens a saved homepage Debt Consolidation section with the built-in points ready to edit', function () {
    $undoRepeaterFake = Repeater::fake();
    $section = MarketingSection::factory()->create(['placement' => 'home_debt_consolidation']);

    Livewire::test(EditMarketingSection::class, ['record' => $section->getRouteKey()])
        ->assertFormFieldVisible('bullet_points')
        ->assertFormFieldVisible('detail_points')
        ->assertSchemaStateSet(function (array $state): void {
            expect($state['bullet_points'])->toBe([
                ['text' => 'Free to check, and no credit report is pulled'],
                ['text' => 'Compares the total cost, not just the EMI'],
                ['text' => 'Nothing goes to a lender without your consent'],
            ]);
            expect(array_column($state['detail_points'], 'title'))->toBe([
                'What you pay in total today, and after consolidating',
                'Foreclosure charges, processing fees and GST',
                'When those costs are recovered',
                'Whether the new EMI fits your income',
            ]);
        });

    $undoRepeaterFake();
});

it('starts a new homepage Debt Consolidation section with the built-in points', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateMarketingSection::class)
        ->fillForm(['placement' => 'home_debt_consolidation'])
        ->assertSchemaStateSet(function (array $state): void {
            expect($state['bullet_points'])->toHaveCount(3)
                ->and($state['detail_points'])->toHaveCount(4);
        });

    $undoRepeaterFake();
});

it('saves built-in points left unchanged as empty, so the homepage keeps following them', function () {
    $section = MarketingSection::factory()->create(['placement' => 'home_debt_consolidation']);

    Livewire::test(EditMarketingSection::class, ['record' => $section->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($section->fresh())
        ->bullet_points->toBeNull()
        ->detail_points->toBeNull();
});

it('saves an added point together with the points already in each list', function () {
    $undoRepeaterFake = Repeater::fake();
    $section = MarketingSection::factory()->create(['placement' => 'home_debt_consolidation']);

    Livewire::test(EditMarketingSection::class, ['record' => $section->getRouteKey()])
        ->fillForm(fn (array $state): array => [
            'bullet_points' => [...$state['bullet_points'], ['text' => 'Answers within one working day']],
            'detail_points' => [...$state['detail_points'], ['title' => 'Whether your credit score is affected', 'detail' => null]],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $section->refresh();
    expect($section->bullet_points)->toBe([
        'Free to check, and no credit report is pulled',
        'Compares the total cost, not just the EMI',
        'Nothing goes to a lender without your consent',
        'Answers within one working day',
    ]);
    expect($section->detail_points)->toHaveCount(5)
        ->and($section->detail_points[0])->toBe(['title' => 'What you pay in total today, and after consolidating', 'detail' => 'Interest on every loan and card, with each rupee of principal counted once.'])
        ->and($section->detail_points[4])->toBe(['title' => 'Whether your credit score is affected', 'detail' => null]);
    $undoRepeaterFake();
});

it('requires a title on every "Your assessment shows" point', function () {
    $undoRepeaterFake = Repeater::fake();
    $section = MarketingSection::factory()->create(['placement' => 'home_debt_consolidation']);

    Livewire::test(EditMarketingSection::class, ['record' => $section->getRouteKey()])
        ->fillForm(['detail_points' => [0 => ['title' => '', 'detail' => 'A detail line without a title.']]])
        ->call('save')
        ->assertHasFormErrors(['detail_points.0.title' => 'required']);

    expect($section->fresh()->detail_points)->toBeNull();
    $undoRepeaterFake();
});

it('does not save the point lists once the section moves to another placement', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateMarketingSection::class)
        ->fillForm([
            'placement' => 'home_debt_consolidation',
            'bullet_points' => [3 => ['text' => 'Answers within one working day']],
        ])
        ->fillForm([
            'placement' => 'home_finance_cta',
            'heading' => 'Talk to a loan specialist today',
            'status' => PublishStatus::Published->value,
        ])
        ->assertFormFieldHidden('bullet_points')
        ->assertFormFieldHidden('detail_points')
        ->call('create')
        ->assertHasNoFormErrors();

    expect(MarketingSection::query()->where('placement', 'home_finance_cta')->sole())
        ->bullet_points->toBeNull()
        ->detail_points->toBeNull();
    $undoRepeaterFake();
});
