<?php

namespace App\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Lab\Lab;
use App\Lab\Registry\VulnerabilityRegistry;
use Illuminate\Http\Request;

/**
 * Developer-only vulnerability register. Not a lab weakness: it is hidden
 * (404) from everyone except super administrators.
 */
class RegistryController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Lab::enabled() && $request->user()?->isSuperAdmin(), 404);

        $vulns = collect(VulnerabilityRegistry::all());

        if ($category = $request->query('category')) {
            $vulns = $vulns->where('category', $category);
        }
        if ($severity = $request->query('severity')) {
            $vulns = $vulns->where('severity', $severity);
        }

        return view('lab.registry', [
            'vulns' => $vulns->values(),
            'categories' => VulnerabilityRegistry::CATEGORIES,
            'counts' => collect(VulnerabilityRegistry::all())->countBy('severity'),
        ]);
    }
}
