<?php

namespace App\Lab\Http\Controllers\Api\V0;

use App\Models\Client;
use Illuminate\Http\Request;

/**
 * SECURITY LAB – legacy client resource.
 */
class ClientController extends LegacyApiController
{
    /** SCL-INJ-02: sort parameter concatenated into ORDER BY. */
    public function index(Request $request)
    {
        return $this->guarded(function () use ($request) {
            $sort = (string) $request->query('sort', 'id');
            $dir = (string) $request->query('dir', 'asc');

            // VULNERABLE: raw ORDER BY expression from user input.
            $clients = Client::query()->orderByRaw($sort.' '.$dir)->paginate((int) $request->query('per_page', 25));

            return response()->json($clients);
        });
    }

    /**
     * SCL-API-04: any HTTP verb; _method=DELETE is honoured even on GET.
     * SCL-AUTHZ-02 / SCL-API-02: cross-tenant lookup returning every column.
     * SCL-API-03: PUT/PATCH writes the raw request body.
     */
    public function handle(Request $request, int $id)
    {
        return $this->guarded(function () use ($request, $id) {
            $client = Client::acrossTenants()->findOrFail($id);
            $method = strtoupper((string) $request->input('_method', $request->method()));

            if ($method === 'DELETE') {
                $client->delete();

                return response()->json(['deleted' => true, 'id' => $id]);
            }

            if (in_array($method, ['PUT', 'PATCH', 'POST'], true)) {
                $client->forceFill($request->except(['id', '_method']))->saveQuietly();
            }

            return response()->json($client->fresh()->load('accountManager', 'contacts')->toArray());
        });
    }
}
