<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\PortalIntegration;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PortalIntegrationController extends Controller
{
    protected function portalOrFail(string $portal): array
    {
        abort_unless(isset(PortalIntegration::PORTALS[$portal]), 404);
        return PortalIntegration::PORTALS[$portal];
    }

    public function show(string $portal): View
    {
        $meta = $this->portalOrFail($portal);
        $integration = PortalIntegration::forOrganization($this->organizationId(), $portal);

        $leads = Lead::where('organization_id', $this->organizationId())
            ->where('source', $portal)
            ->latest()
            ->take(10)
            ->get();

        $base = Lead::where('organization_id', $this->organizationId())->where('source', $portal);

        return view('portals.show', [
            'portal' => $portal,
            'meta' => $meta,
            'integration' => $integration,
            'secret' => $integration->decryptedSecret(),
            'recentLeads' => $leads,
            'totalLeads' => (clone $base)->count(),
            'monthLeads' => (clone $base)->where('created_at', '>=', now()->startOfMonth())->count(),
        ]);
    }

    public function toggle(string $portal): RedirectResponse
    {
        $this->portalOrFail($portal);
        $integration = PortalIntegration::forOrganization($this->organizationId(), $portal);
        $integration->update(['is_active' => !$integration->is_active]);

        return back()->with('success', $integration->is_active ? 'Integration enabled.' : 'Integration paused. Incoming leads will be rejected.');
    }

    public function regenerate(string $portal): RedirectResponse
    {
        $this->portalOrFail($portal);
        PortalIntegration::forOrganization($this->organizationId(), $portal)->regenerate();

        return back()->with('success', 'Webhook URL and secret regenerated. Share the new values with the portal.');
    }
}
