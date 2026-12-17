<?php

namespace Morched\Platform\Http\Controllers\Central;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Morched\Platform\Models\Tenant;
use Morched\Platform\Services\AiKnowledge;

/**
 * API used by the shops. Every call is authenticated with the shop's own key.
 */
class ApiController extends Controller
{
    protected function tenant(Request $request, string $subdomain): Tenant
    {
        $tenant = Tenant::where('subdomain', $subdomain)->first();

        abort_unless($tenant && $tenant->checkTenantKey($request->header('X-Morched-Key')), 403);

        return $tenant;
    }

    public function status(Request $request, string $subdomain): JsonResponse
    {
        $tenant = $this->tenant($request, $subdomain);

        return response()->json([
            'state'      => $tenant->licenseState(),
            'expires_at' => $tenant->license_expires_at?->toIso8601String(),
            'days_left'  => $tenant->daysLeft(),
            'pay_url'    => $tenant->payUrl(),
        ]);
    }

    public function putDocument(Request $request, string $subdomain, string $ref, AiKnowledge $knowledge): JsonResponse
    {
        $tenant = $this->tenant($request, $subdomain);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'text'  => ['required', 'string', 'max:20000'],
        ]);

        $knowledge->put($tenant, $ref, $data['title'], $data['text']);

        return response()->json(['ok' => true]);
    }

    public function deleteDocument(Request $request, string $subdomain, string $ref, AiKnowledge $knowledge): JsonResponse
    {
        $tenant = $this->tenant($request, $subdomain);

        $knowledge->delete($tenant, $ref);

        return response()->json(['ok' => true]);
    }
}
