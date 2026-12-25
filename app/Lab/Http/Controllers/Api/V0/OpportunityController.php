<?php

namespace App\Lab\Http\Controllers\Api\V0;

use App\Models\Opportunity;
use Illuminate\Http\Request;

/**
 * SECURITY LAB – legacy opportunity resource.
 */
class OpportunityController extends LegacyApiController
{
    /** SCL-AUTHZ-02: no tenant / ownership check. */
    public function show(int $id)
    {
        return $this->guarded(fn () => response()->json(
            Opportunity::acrossTenants()->with(['client', 'owner'])->findOrFail($id)->toArray()
        ));
    }

    /** SCL-INJ-06: values written without validation. */
    public function update(Request $request, int $id)
    {
        return $this->guarded(function () use ($request, $id) {
            $opportunity = Opportunity::acrossTenants()->findOrFail($id);
            $opportunity->forceFill($request->only(['name', 'amount', 'discount_percent', 'stage', 'probability', 'expected_close_date', 'approval_status']))->saveQuietly();

            return response()->json($opportunity->fresh()->toArray());
        });
    }
}
