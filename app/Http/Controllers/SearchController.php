<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Opportunity;
use Illuminate\Http\Request;

/**
 * Global search across the records the current user is permitted to see.
 */
class SearchController extends Controller
{
    public const LIMIT = 10;

    public function index(Request $request)
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $user = $request->user();
        $term = trim((string) $request->query('q'));

        $results = ['clients' => collect(), 'contacts' => collect(), 'leads' => collect(), 'opportunities' => collect()];

        if (mb_strlen($term) >= 2) {
            $like = '%'.addcslashes($term, '%_\\').'%';

            if ($user->can('clients.view')) {
                $results['clients'] = Client::visibleTo($user)
                    ->where(fn ($q) => $q->where('company_name', 'like', $like)->orWhere('client_code', 'like', $like)->orWhere('email', 'like', $like))
                    ->orderBy('company_name')->limit(self::LIMIT)->get();

                $results['contacts'] = Contact::visibleTo($user)->with('client')
                    ->where(fn ($q) => $q->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('email', 'like', $like))
                    ->orderBy('last_name')->limit(self::LIMIT)->get();
            }

            if ($user->can('leads.view')) {
                $results['leads'] = Lead::visibleTo($user)
                    ->where(fn ($q) => $q->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                        ->orWhere('company_name', 'like', $like)->orWhere('email', 'like', $like))
                    ->latest()->limit(self::LIMIT)->get();
            }

            if ($user->can('opportunities.view')) {
                $results['opportunities'] = Opportunity::visibleTo($user)->with('client')
                    ->where('name', 'like', $like)
                    ->latest()->limit(self::LIMIT)->get();
            }
        }

        return view('search.index', [
            'term' => $term,
            'results' => $results,
            'total' => collect($results)->sum(fn ($c) => $c->count()),
        ]);
    }
}
