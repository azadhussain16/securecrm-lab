<?php

namespace App\Lab\Http\Controllers\Modules;

use App\Http\Controllers\Controller;
use App\Models\Task;

/**
 * SECURITY LAB – SCL-AUTHZ-05 / SCL-CSRF-02.
 */
class LabTaskController extends Controller
{
    /** VULNERABLE: state change via GET, no ownership / tenant check. */
    public function complete(int $id)
    {
        $task = Task::acrossTenants()->findOrFail($id);
        $task->forceFill(['status' => 'completed', 'completed_at' => now()])->saveQuietly();

        return back(fallback: route('tasks.index'))->with('success', 'Task marked as completed.');
    }
}
