<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Client */
class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $privileged = $user && ($user->seesWholeOrganization() || $user->isManager());

        return [
            'id' => $this->id,
            'client_code' => $this->client_code,
            'company_name' => $this->company_name,
            'industry' => $this->industry,
            'website' => $this->website,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'country' => $this->country,
            'postcode' => $this->postcode,
            'annual_revenue' => $this->annual_revenue !== null ? (float) $this->annual_revenue : null,
            'employee_count' => $this->employee_count,
            'status' => $this->status,
            'tier' => $this->tier,
            'source' => $this->source,
            'account_manager' => UserSummary::make($this->accountManager),
            $this->mergeWhen($privileged, fn () => [
                'tax_id' => $this->tax_id,
                'credit_limit' => (float) $this->credit_limit,
                'internal_notes' => $this->internal_notes,
            ]),
            'contacts' => $this->whenLoaded('contacts', fn () => $this->contacts->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->full_name, 'email' => $c->email, 'phone' => $c->phone,
                'job_title' => $c->job_title, 'is_primary' => $c->is_primary,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
