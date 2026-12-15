<?php

namespace App\Modules\Journey\Actions;

use App\Models\LoanProduct;
use App\Modules\Analytics\Enums\AnalyticsEventKey;
use App\Modules\Analytics\Services\AnalyticsEventDispatcher;
use App\Modules\Analytics\Services\CampaignAttribution;
use App\Modules\Journey\Enums\JourneyDefinitionStatus;
use App\Modules\Journey\Models\JourneyDefinition;
use App\Modules\Journey\Models\JourneySession;
use App\Modules\Journey\Services\JourneyStepResolver;
use Illuminate\Http\Request;

class StartJourneySession
{
    public function __construct(
        private readonly JourneyStepResolver $resolver,
        private readonly AnalyticsEventDispatcher $analytics,
    ) {}

    public function handle(LoanProduct $loanProduct, Request $request): ?JourneySession
    {
        $definition = JourneyDefinition::query()
            ->where('loan_product_id', $loanProduct->id)
            ->where('status', JourneyDefinitionStatus::Active)
            ->latest('version')
            ->first();

        if (! $definition) {
            return null;
        }

        $firstStep = $this->resolver->firstStep($definition);

        $session = JourneySession::query()->create([
            'loan_product_id' => $loanProduct->id,
            'journey_definition_id' => $definition->id,
            'current_step_id' => $firstStep?->id,
            // The tags the visit landed with, even when "Apply" was clicked on a later, untagged page.
            ...CampaignAttribution::forLead($request),
            'referrer' => $request->headers->get('referer'),
            'landing_page' => $request->fullUrl(),
        ]);

        $this->analytics->track(AnalyticsEventKey::JourneyStarted, session: $session);

        return $session;
    }
}
