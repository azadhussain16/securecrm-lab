<?php

namespace App\Lab\Http\Controllers\Modules;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;

/**
 * SECURITY LAB – SCL-BL-04: unvalidated lead status transitions.
 */
class LabLeadController extends Controller
{
    /** VULNERABLE: any status, any lead in the tenant, no transition or assignment check. */
    public function status(Request $request, string $lead)
    {
        $model = Lead::findOrFail($lead);
        $status = (string) $request->input('status');

        $model->forceFill(['status' => $status])->saveQuietly();

        return $this->respond($request, 'Lead status updated to '.str_replace('_', ' ', $status).'.');
    }
}
