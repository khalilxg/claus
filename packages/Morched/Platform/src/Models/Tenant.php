<?php

namespace Morched\Platform\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Tenant extends Model
{
    protected $table = 'morched_tenants';

    protected $guarded = ['id'];

    protected $hidden = ['cin_number', 'date_of_birth', 'provision_secrets', 'status_token_hash', 'tenant_key_hash'];

    protected function casts(): array
    {
        return [
            'cin_number'         => 'encrypted',
            'date_of_birth'      => 'encrypted',
            'provision_secrets'  => 'encrypted:array',
            'terms_accepted_at'  => 'datetime',
            'license_expires_at' => 'datetime',
            'cin_delete_after'   => 'date',
            'deleted_data_at'    => 'datetime',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(LicensePayment::class, 'tenant_id');
    }

    public function aiDocuments(): HasMany
    {
        return $this->hasMany(AiDocument::class, 'tenant_id');
    }

    public function url(): string
    {
        return 'https://'.$this->subdomain.'.'.config('morched.base_domain');
    }

    public function adminUrl(): string
    {
        return $this->url().'/'.trim((string) config('app.admin_url', 'admin'), '/');
    }

    public function payUrl(): string
    {
        return config('morched.central_url').'/license/'.$this->subdomain;
    }

    /**
     * active   = paid and not expired
     * inactive = never paid (shop shows "coming soon")
     * expired  = was paid, now past expiry
     * suspended / deleted = blocked by us
     */
    public function licenseState(?Carbon $now = null): string
    {
        $now ??= Carbon::now();

        if (in_array($this->status, ['suspended', 'deleted'], true)) {
            return $this->status;
        }

        if (! $this->license_expires_at) {
            return 'inactive';
        }

        return $this->license_expires_at->greaterThan($now) ? 'active' : 'expired';
    }

    public function daysLeft(?Carbon $now = null): ?int
    {
        if (! $this->license_expires_at) {
            return null;
        }

        $now ??= Carbon::now();

        return $this->license_expires_at->greaterThan($now)
            ? (int) ceil($now->diffInSeconds($this->license_expires_at) / 86400)
            : 0;
    }

    public static function hashSecret(string $secret): string
    {
        return hash('sha256', $secret);
    }

    public function checkTenantKey(?string $key): bool
    {
        return is_string($key) && $key !== '' && hash_equals($this->tenant_key_hash, self::hashSecret($key));
    }

    public function checkStatusToken(?string $token): bool
    {
        return is_string($token) && $token !== '' && hash_equals($this->status_token_hash, self::hashSecret($token));
    }
}
