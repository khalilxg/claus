<?php

namespace Morched\Platform\Http\Controllers\Central;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Morched\Platform\Jobs\ProvisionTenant;
use Morched\Platform\Models\Tenant;
use Morched\Platform\Services\ManualPdf;

/**
 * "Clone Me": the signup form that creates a new shop automatically.
 */
class CloneController extends Controller
{
    public const SUBDOMAIN_REGEX = '/^[a-z0-9](?:[a-z0-9-]{1,28}[a-z0-9])$/';

    public function create()
    {
        return view('morched::central.clone', [
            'baseDomain'   => config('morched.base_domain'),
            'termsVersion' => config('morched.terms_version'),
        ]);
    }

    public function terms()
    {
        return view('morched::central.terms', ['termsVersion' => config('morched.terms_version')]);
    }

    public function check(string $subdomain): JsonResponse
    {
        $subdomain = strtolower($subdomain);

        return response()->json(['available' => $this->subdomainProblem($subdomain) === null, 'message' => $this->subdomainProblem($subdomain)]);
    }

    protected function subdomainProblem(string $subdomain): ?string
    {
        if (! preg_match(self::SUBDOMAIN_REGEX, $subdomain) || str_contains($subdomain, '--')) {
            return 'Use 3 to 30 characters: lowercase letters, numbers and single dashes.';
        }

        if (in_array($subdomain, config('morched.reserved_subdomains', []), true)) {
            return 'This name is reserved.';
        }

        if (Tenant::where('subdomain', $subdomain)->exists()) {
            return 'This name is already taken.';
        }

        return null;
    }

    public function store(Request $request)
    {
        // Honeypot: bots fill every field.
        if (filled($request->input('website'))) {
            abort(422);
        }

        $request->merge([
            'subdomain' => strtolower(trim((string) $request->input('subdomain'))),
            'phone'     => preg_replace('/[\s.-]/', '', (string) $request->input('phone')),
        ]);

        $adultBefore = Carbon::today()->subYears(18)->toDateString();

        $data = $request->validate([
            'owner_name'    => ['required', 'string', 'min:3', 'max:120'],
            'email'         => ['required', 'email:rfc', 'max:190'],
            'phone'         => ['required', 'regex:/^(\+216)?[2-9]\d{7}$/'],
            'cin_number'    => ['required', 'digits:8'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:'.$adultBefore, 'after:1900-01-01'],
            'cin_image'     => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'shop_name'     => ['required', 'string', 'min:2', 'max:80'],
            'subdomain'     => ['required', 'string', function ($attr, $value, $fail) {
                if ($problem = $this->subdomainProblem((string) $value)) {
                    $fail($problem);
                }
            }],
            'terms'         => ['accepted'],
            'responsibility'=> ['accepted'],
        ], [
            'date_of_birth.before_or_equal' => 'You must be 18 or older to open a shop.',
            'phone.regex'                   => 'Enter a Tunisian phone number (8 digits).',
        ]);

        // CIN copy: encrypted at rest on the private disk.
        $cinPath = 'morched/cin/'.Str::ulid().'.enc';
        Storage::disk('local')->put($cinPath, Crypt::encryptString(
            json_encode([
                'mime' => $request->file('cin_image')->getMimeType(),
                'data' => base64_encode($request->file('cin_image')->get()),
            ])
        ));

        $adminPassword = Str::password(14, symbols: false);
        $tenantKey = Str::random(64);
        $statusToken = Str::random(40);

        $tenant = Tenant::create([
            'subdomain'         => $data['subdomain'],
            'shop_name'         => $data['shop_name'],
            'owner_name'        => $data['owner_name'],
            'email'             => strtolower($data['email']),
            'phone'             => $data['phone'],
            'cin_number'        => $data['cin_number'],
            'date_of_birth'     => $data['date_of_birth'],
            'cin_path'          => $cinPath,
            'cin_delete_after'  => Carbon::today()->addDays((int) config('morched.cin_retention_days', 400)),
            'terms_version'     => config('morched.terms_version'),
            'terms_accepted_at' => now(),
            'terms_ip'          => (string) $request->ip(),
            'status'            => 'pending',
            'status_token_hash' => Tenant::hashSecret($statusToken),
            'tenant_key_hash'   => Tenant::hashSecret($tenantKey),
            'provision_secrets' => [
                'tenant_key'          => $tenantKey,
                'admin_password_hash' => Hash::make($adminPassword),
                'app_key'             => 'base64:'.base64_encode(random_bytes(32)),
                'db_password'         => Str::password(32, symbols: false),
            ],
        ]);

        ProvisionTenant::dispatch($tenant->id);

        // The password is shown only on the progress page, in this browser session. It is never emailed or queued.
        session()->put('morched_admin_password_'.$tenant->subdomain, $adminPassword);
        session()->put('morched_token_'.$tenant->subdomain, $statusToken);

        return redirect()->route('morched.clone.progress', ['subdomain' => $tenant->subdomain, 'token' => $statusToken]);
    }

    protected function tenantForToken(Request $request, string $subdomain): Tenant
    {
        $tenant = Tenant::where('subdomain', $subdomain)->firstOrFail();

        $token = (string) ($request->query('token') ?: session('morched_token_'.$subdomain));

        abort_unless($tenant->checkStatusToken($token), 404);

        return $tenant;
    }

    public function progress(Request $request, string $subdomain)
    {
        $tenant = $this->tenantForToken($request, $subdomain);

        return view('morched::central.progress', [
            'tenant'   => $tenant,
            'token'    => (string) $request->query('token'),
            'password' => session('morched_admin_password_'.$subdomain),
        ]);
    }

    public function progressJson(Request $request, string $subdomain): JsonResponse
    {
        $tenant = $this->tenantForToken($request, $subdomain);

        return response()->json([
            'status' => $tenant->status,
            'step'   => $tenant->provision_step,
            'error'  => $tenant->status === 'failed' ? 'Something went wrong while creating your shop. We are retrying automatically.' : null,
            'url'    => $tenant->url(),
            'admin'  => $tenant->adminUrl(),
        ]);
    }

    public function manual(Request $request, string $subdomain, ManualPdf $pdf)
    {
        $tenant = $this->tenantForToken($request, $subdomain);

        return response($pdf->render($tenant->shop_name, $tenant->url(), $tenant->adminUrl()), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf->filename($tenant->shop_name).'"',
        ]);
    }
}
