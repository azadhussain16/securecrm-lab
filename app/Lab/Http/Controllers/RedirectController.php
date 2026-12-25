<?php

namespace App\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Lab\Lab;
use Illuminate\Http\Request;

/**
 * SECURITY LAB (SCL-ADD-01): outbound "link tracking" redirect that accepts
 * any absolute URL.
 */
class RedirectController extends Controller
{
    public function out(Request $request)
    {
        $url = (string) $request->query('url', '/');

        if (! Lab::active('open_redirect') && ! str_starts_with($url, '/')) {
            $url = '/';
        }

        return redirect()->away($url);
    }
}
