<?php

namespace App\Lab\Http\Controllers\Modules;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * SECURITY LAB – intentionally vulnerable client endpoints.
 * Registered only when LAB_MODE=vulnerable. Secure counterparts live in
 * App\Http\Controllers\ClientController.
 */
class LabClientController extends Controller
{
    /** SCL-INJ-01: raw SQL built by string concatenation. */
    public function lookup(Request $request)
    {
        $orgId = (int) $request->user()->organization_id;
        $q = (string) $request->query('q', '');

        // VULNERABLE: user input concatenated into SQL.
        $rows = DB::select("SELECT id, client_code, company_name, city FROM clients WHERE organization_id = ".$orgId." AND company_name LIKE '%".$q."%' LIMIT 10");

        return response()->json(['data' => $rows]);
    }

    /** SCL-AUTHZ-06: organization_id query parameter overrides the caller's tenant. */
    public function export(Request $request): StreamedResponse
    {
        // VULNERABLE: tenant taken from client input.
        $orgId = $request->query('organization_id', $request->user()->organization_id);

        $clients = Client::acrossTenants()->with('accountManager')->where('organization_id', $orgId)->orderBy('client_code')->get();

        return response()->streamDownload(function () use ($clients) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Client code', 'Company', 'Industry', 'Email', 'Phone', 'City', 'Country', 'Status', 'Tier', 'Annual revenue', 'Credit limit', 'Tax ID', 'Account manager']);
            foreach ($clients as $c) {
                fputcsv($out, [$c->client_code, $c->company_name, $c->industry, $c->email, $c->phone, $c->city, $c->country,
                    $c->status, $c->tier, $c->annual_revenue, $c->credit_limit, $c->tax_id, $c->accountManager?->name]);
            }
            fclose($out);
        }, 'clients-export-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    /** SCL-AUTHZ-01: no tenant scope, no policy. */
    public function print(int $id)
    {
        $client = Client::acrossTenants()->with(['accountManager', 'organization'])->findOrFail($id);
        $contacts = $client->contacts()->withoutGlobalScopes()->get();

        return view('lab.hooks.print-client', compact('client', 'contacts'));
    }

    /** SCL-INJ-03: stores note HTML verbatim, flagged for rich-text rendering. */
    public function note(Request $request, string $client)
    {
        $model = Client::findOrFail($client);
        $data = $request->validate(['note' => ['required', 'string'], 'is_internal' => ['nullable', 'boolean']]);

        Activity::create([
            'organization_id' => $model->organization_id,
            'user_id' => $request->user()->id,
            'subject_type' => $model->getMorphClass(),
            'subject_id' => $model->id,
            'type' => 'note',
            'description' => $data['note'], // VULNERABLE: rendered unescaped by lab.partials.rich-text
            'properties' => ['format' => 'html'],
            'is_internal' => (bool) ($data['is_internal'] ?? false),
        ]);

        return $this->respond($request, 'Note added.');
    }

    /** SCL-BL-01: no permission check, cross-tenant lookup, any target user. */
    public function transfer(Request $request, string $client)
    {
        $model = Client::acrossTenants()->findOrFail($client);
        $target = User::findOrFail($request->input('account_manager_id', $request->input('user_id')));

        $model->account_manager_id = $target->id;
        $model->saveQuietly();

        return $this->respond($request, "Client transferred to {$target->name}.");
    }

    /**
     * SCL-ADD-02: server-side fetch of a user-supplied URL.
     *
     * LAB SAFETY: only hosts listed in securecrm.mock_service_hosts are ever
     * contacted, so the weakness is limited to reaching internal-only
     * endpoints of this application (e.g. /_internal/metadata). Requests to
     * any other host are refused.
     *
     * `php artisan serve` is single-threaded, so an HTTP request back to the
     * same server would deadlock. When the target is this application
     * (same host + port), the request is dispatched internally through the
     * HTTP kernel as if it came from 127.0.0.1 – the same effect a real
     * loopback request would have.
     */
    public function websitePreview(Request $request, int $id)
    {
        Client::findOrFail($id);
        $url = (string) $request->validate(['url' => ['required', 'string', 'max:2048']])['url'];

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return response()->json(['message' => 'Please enter a valid http(s) URL.'], 422);
        }
        if (! in_array($host, config('securecrm.mock_service_hosts', []), true)) {
            return response()->json(['message' => 'The website could not be reached from the preview service.'], 422);
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        $path = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');

        try {
            if ((int) $port === (int) $request->getPort()) {
                $response = $this->dispatchInternally(Request::create($path, 'GET', [], [], [], ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => $host.':'.$port]));
                $status = $response->getStatusCode();
                $body = (string) $response->getContent();
                $type = (string) $response->headers->get('Content-Type');
            } else {
                $response = Http::timeout(3)->withoutRedirecting()->get($url);
                $status = $response->status();
                $body = $response->body();
                $type = (string) $response->header('Content-Type');
            }
        } catch (\Throwable $e) {
            return response()->json(['message' => 'The website could not be reached: '.$e->getMessage()], 502);
        }

        preg_match('/<title[^>]*>(.*?)<\/title>/is', $body, $m);

        return response()->json([
            'url' => $url,
            'status' => $status,
            'content_type' => $type,
            'title' => isset($m[1]) ? trim(html_entity_decode($m[1])) : null,
            'preview' => Str::limit($body, 2048, ''),
        ]);
    }

    /**
     * Run the matched route's action for a loopback sub-request without
     * re-entering the HTTP kernel (which would clobber the current session).
     * Route middleware is intentionally skipped: a cookie-less loopback
     * request carries no session anyway.
     */
    protected function dispatchInternally(Request $sub): \Symfony\Component\HttpFoundation\Response
    {
        $original = app('request');

        try {
            $route = app('router')->getRoutes()->match($sub);
            $route->bind($sub);
            $sub->setRouteResolver(fn () => $route);
            app()->instance('request', $sub);

            return Router::toResponse($sub, $route->run());
        } catch (HttpExceptionInterface $e) {
            return response($e->getMessage() ?: 'Not Found', $e->getStatusCode());
        } finally {
            app()->instance('request', $original);
        }
    }
}
