<?php

namespace App\Modules\Identity\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'email'          => $this->email,
            'phone'          => $this->phone,
            'locale'         => $this->locale,
            'timezone'       => $this->timezone,
            'status'         => $this->status,
            'mfa_enabled'    => (bool) $this->two_factor_secret,
            'roles'          => $this->getRoleNames(),
            'permissions'    => $this->getAllPermissions()->pluck('name'),
            'last_login_at'  => optional($this->last_login_at)->toIso8601String(),
            'tenant'         => [
                'id'        => tenant()?->id,
                'name'      => tenant()?->name,
                'subdomain' => tenant()?->subdomain,
                'currency'  => tenant()?->currency,
            ],
        ];
    }
}
