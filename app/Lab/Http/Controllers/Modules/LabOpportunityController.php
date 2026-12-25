<?php

namespace App\Lab\Http\Controllers\Modules;

use App\Http\Controllers\Controller;
use App\Models\Opportunity;
use Illuminate\Http\Request;

/**
 * SECURITY LAB – opportunity workflow weaknesses (SCL-BL-02/03/05).
 */
class LabOpportunityController extends Controller
{
    /** SCL-BL-02: the approval requirement is only enforced by the UI. */
    public function stage(Request $request, string $opportunity)
    {
        $model = Opportunity::findOrFail($opportunity);
        $data = $request->validate([
            'stage' => ['required', 'in:'.implode(',', Opportunity::STAGES)],
            'loss_reason' => ['nullable', 'string', 'max:255'],
        ]);

        // VULNERABLE: no requiresApproval()/approval_status check, no policy.
        $model->forceFill([
            'stage' => $data['stage'],
            'probability' => Opportunity::STAGE_PROBABILITY[$data['stage']],
            'loss_reason' => $data['loss_reason'] ?? $model->loss_reason,
            'closed_at' => in_array($data['stage'], ['closed_won', 'closed_lost'], true) ? now() : null,
        ])->saveQuietly();

        return $this->respond($request, 'Opportunity moved to '.str_replace('_', ' ', $data['stage']).'.');
    }

    /** SCL-BL-03: no permission check and no separation of duties. */
    public function approve(Request $request, string $opportunity)
    {
        $model = Opportunity::findOrFail($opportunity);

        $model->forceFill([
            'approval_status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ])->saveQuietly();

        return $this->respond($request, 'Discount approved.');
    }

    /** SCL-BL-05: value changes keep the approval and the discount ceiling is not enforced. */
    public function update(Request $request, string $opportunity)
    {
        $model = Opportunity::findOrFail($opportunity);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:200'],
            'amount' => ['sometimes', 'numeric'],
            'discount_percent' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'expected_close_date' => ['sometimes', 'nullable', 'date'],
            'description' => ['sometimes', 'nullable', 'string'],
            'stage' => ['sometimes', 'in:'.implode(',', Opportunity::STAGES)],
        ]);

        $model->forceFill($data)->saveQuietly();

        return $this->respond($request, 'Opportunity updated.');
    }
}
