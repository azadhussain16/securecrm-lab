<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Client;
use App\Models\User;
use App\Notifications\CrmNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Client::class);
        $user = $request->user();

        $query = Client::query()->visibleTo($user)->with('accountManager')->withCount('contacts');

        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('company_name', 'like', "%{$search}%")
                ->orWhere('client_code', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%"));
        }
        foreach (['status', 'tier', 'industry'] as $filter) {
            if ($value = $request->query($filter)) {
                $query->where($filter, $value);
            }
        }
        if ($manager = $request->query('account_manager_id')) {
            $query->where('account_manager_id', (int) $manager);
        }

        $clients = $this->applySort($query, $request, ['company_name', 'client_code', 'status', 'tier', 'annual_revenue', 'created_at'], 'company_name', 'asc')
            ->paginate(15)->withPath(route('clients.index'))->withQueryString();

        if ($request->ajax()) {
            return view('clients._table', compact('clients'));
        }

        return view('clients.index', [
            'clients' => $clients,
            'managers' => $this->orgUsers($user->organization_id),
            'industries' => Client::query()->visibleTo($user)->whereNotNull('industry')->distinct()->orderBy('industry')->pluck('industry'),
        ]);
    }

    public function show(Request $request, Client $client)
    {
        $this->authorize('view', $client);
        $user = $request->user();

        $client->load([
            'accountManager', 'creator',
            'contacts' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('last_name'),
            'opportunities' => fn ($q) => $q->with('owner')->latest(),
            'tickets' => fn ($q) => $q->with('assignee')->latest(),
            'tasks' => fn ($q) => $q->with('assignee')->orderBy('due_date'),
            'documents' => fn ($q) => $q->with('owner')->latest(),
        ]);

        // Internal notes are only visible to staff who can add them.
        $activities = $client->activities()->with('user')
            ->when(! $user->can('notes.create'), fn ($q) => $q->where('is_internal', false))
            ->limit(50)->get();

        return view('clients.show', [
            'client' => $client,
            'activities' => $activities,
            'managers' => $this->orgUsers($client->organization_id),
            'canEditSensitive' => $this->canEditSensitive($user),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Client::class);
        $user = $request->user();

        if (! $user->organization_id) {
            return response()->json(['message' => 'Clients must be created from within an organization account.'], 422);
        }

        $data = $request->validate($this->rules($user->organization_id));
        $data = $this->stripSensitive($data, $user);

        if (! empty($data['account_manager_id']) && (int) $data['account_manager_id'] !== $user->id && ! $user->can('clients.transfer')) {
            return response()->json(['message' => 'You are not authorised to assign clients to other users.'], 403);
        }
        $data['account_manager_id'] = $data['account_manager_id'] ?? $user->id;

        $client = DB::transaction(function () use ($data, $user) {
            $client = new Client($data);
            $client->organization_id = $user->organization_id;
            $client->client_code = $this->nextClientCode($user->organization_id);
            $client->created_by = $user->id;
            $client->save();

            Activity::record($client, 'system', "Client {$client->company_name} created.");

            return $client;
        });

        if ($client->account_manager_id !== $user->id) {
            $client->accountManager?->notify(new CrmNotification(
                'New client assigned', "{$client->company_name} has been assigned to you.", route('clients.show', $client), 'bi-building', 'client'
            ));
        }

        return $this->respond($request, "Client {$client->company_name} created.", route('clients.show', $client));
    }

    public function update(Request $request, Client $client)
    {
        $this->authorize('update', $client);
        $user = $request->user();

        $data = $request->validate($this->rules($client->organization_id));
        $data = $this->stripSensitive($data, $user);

        // Ownership changes go through the dedicated transfer workflow.
        if (array_key_exists('account_manager_id', $data)) {
            $requested = $data['account_manager_id'] ? (int) $data['account_manager_id'] : null;
            if ($requested !== $client->account_manager_id) {
                if (! $user->can('transfer', $client)) {
                    return response()->json(['message' => 'You are not authorised to change the account manager.'], 403);
                }
                if (! $requested) {
                    unset($data['account_manager_id']);
                }
            }
        }

        $oldStatus = $client->status;
        $client->update($data);

        if ($oldStatus !== $client->status) {
            Activity::record($client, 'status_change', "Status changed from {$oldStatus} to {$client->status}.", ['from' => $oldStatus, 'to' => $client->status]);
        }

        return $this->respond($request, 'Client updated.');
    }

    public function destroy(Request $request, Client $client)
    {
        $this->authorize('delete', $client);

        $client->delete();

        return $this->respond($request, "Client {$client->company_name} archived.", route('clients.index'));
    }

    public function transfer(Request $request, Client $client)
    {
        $this->authorize('transfer', $client);

        $data = $request->validate([
            'account_manager_id' => ['required', 'integer', Rule::exists('users', 'id')
                ->where('organization_id', $client->organization_id)->where('is_active', true)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $previous = $client->accountManager;
        $newManager = User::findOrFail($data['account_manager_id']);

        if ($previous?->id === $newManager->id) {
            return response()->json(['message' => 'The client is already managed by this user.'], 422);
        }

        $client->account_manager_id = $newManager->id;
        $client->save();

        Activity::record($client, 'status_change',
            'Account manager changed from '.($previous?->name ?? 'unassigned')." to {$newManager->name}.".(! empty($data['reason']) ? " Reason: {$data['reason']}" : ''),
            ['from' => $previous?->id, 'to' => $newManager->id]
        );

        $newManager->notify(new CrmNotification(
            'Client transferred to you', "{$client->company_name} has been transferred to you by {$request->user()->name}.",
            route('clients.show', $client), 'bi-arrow-left-right', 'client'
        ));

        return $this->respond($request, "Client transferred to {$newManager->name}.");
    }

    public function note(Request $request, Client $client)
    {
        $this->authorize('addNote', $client);

        $data = $request->validate([
            'description' => ['required', 'string', 'max:5000'],
            'type' => ['nullable', Rule::in(['note', 'call', 'email', 'meeting'])],
            'is_internal' => ['sometimes', 'boolean'],
        ]);

        Activity::record($client, $data['type'] ?? 'note', $data['description'], [], $request->boolean('is_internal', true));

        return $this->respond($request, 'Note added.');
    }

    protected function rules(?int $organizationId): array
    {
        return [
            'company_name' => ['required', 'string', 'max:150'],
            'industry' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:200'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'postcode' => ['nullable', 'string', 'max:20'],
            'annual_revenue' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'employee_count' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'status' => ['required', Rule::in(Client::STATUSES)],
            'tier' => ['required', Rule::in(Client::TIERS)],
            'source' => ['nullable', 'string', 'max:100'],
            'account_manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')
                ->where('organization_id', $organizationId)->where('is_active', true)],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'credit_limit' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function canEditSensitive(User $user): bool
    {
        return $user->seesWholeOrganization() || $user->isManager();
    }

    /** Financial / internal fields are restricted to managers and administrators. */
    protected function stripSensitive(array $data, User $user): array
    {
        if (! $this->canEditSensitive($user)) {
            unset($data['tax_id'], $data['credit_limit'], $data['internal_notes']);
        }
        if (array_key_exists('credit_limit', $data) && $data['credit_limit'] === null) {
            $data['credit_limit'] = 0;
        }

        return $data;
    }

    protected function nextClientCode(int $organizationId): string
    {
        $last = Client::acrossTenants()->withTrashed()->where('organization_id', $organizationId)
            ->where('client_code', 'like', 'CL-%')->lockForUpdate()
            ->orderByRaw('CAST(SUBSTRING(client_code, 4) AS UNSIGNED) DESC')->value('client_code');

        $next = $last ? ((int) substr($last, 3)) + 1 : 1;

        return 'CL-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    protected function orgUsers(?int $organizationId)
    {
        return User::inOrganization($organizationId)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }
}
