<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\TenantLocalSeoService;
use Illuminate\Http\Request;

class TenantServicePageController extends Controller
{
    public function show(Request $request, Tenant $tenant, string $serviceSlug)
    {
        $resolved = TenantLocalSeoService::resolveService($tenant, $serviceSlug);
        if (!$resolved) {
            abort(404, 'Servicio veterinario no encontrado');
        }

        $service = $resolved['service'];
        $context = $resolved['context'];

        if ($resolved['needs_redirect']) {
            return redirect()->to(rtrim($context['canonical_root'], '/') . $service['url'], 301);
        }

        $plans = $tenant->plans()
            ->with('planBenefits.benefitDefinition')
            ->where('is_active', true)
            ->orderBy('price_cop', 'asc')
            ->get();

        $canonicalUrl = rtrim($context['canonical_root'], '/') . $service['url'];
        $otherServices = array_values(array_filter(
            $resolved['all_services'],
            fn ($item) => $item['key'] !== $service['key']
        ));

        $isIndexable = TenantLocalSeoService::isIndexableTenant($tenant, $request->getHost());

        $response = response()->view('tenant_service_page', [
            'tenant' => $tenant,
            'ctx' => $context,
            'service' => $service,
            'otherServices' => $otherServices,
            'plans' => $plans,
            'canonicalUrl' => $canonicalUrl,
            'isIndexable' => $isIndexable,
        ]);

        if (!$isIndexable) {
            $response->header('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
