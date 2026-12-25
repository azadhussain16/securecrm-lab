<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Opportunity */
class OpportunityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'discount_percent' => (float) $this->discount_percent,
            'net_amount' => $this->netAmount(),
            'stage' => $this->stage,
            'probability' => $this->probability,
            'approval_status' => $this->approval_status,
            'approved_by' => UserSummary::make($this->approver),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'expected_close_date' => $this->expected_close_date?->toDateString(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'loss_reason' => $this->loss_reason,
            'description' => $this->description,
            'client' => $this->client ? ['id' => $this->client->id, 'company_name' => $this->client->company_name] : null,
            'lead_id' => $this->lead_id,
            'owner' => UserSummary::make($this->owner),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
