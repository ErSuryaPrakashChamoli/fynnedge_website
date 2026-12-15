<?php

namespace App\Http\Middleware;

use App\Modules\Analytics\Services\CampaignAttribution;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remembers the campaign (UTM) tags of a tagged landing page for the rest of
 * the visit, so a lead the visitor sends from any later page is credited to
 * that campaign ({@see CampaignAttribution}). Runs before the controller, so
 * the landing request's own form or journey start already sees them. A
 * request without tags (a later page, a form post, a Livewire update)
 * changes nothing.
 */
class CaptureCampaignAttribution
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        CampaignAttribution::capture($request);

        return $next($request);
    }
}
