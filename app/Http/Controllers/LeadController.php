<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\User;
use App\Notifications\CrmNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Lead::class);
        $user = $request->user();

        $query = Lead::visibleTo($user)->with('assignee');

        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('company_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }
        foreach (['status' => Lead::STATUSES, 'source' => Lead::SOURCES, 'rating' => Lead::RATINGS] as $field => $allowed) {
            if (in_array($request->query($field), $allowed, true)) {
                $query->where($field, $request->query($field));
            }
        }
        if ($assignee = $request->query('assigned_to')) {
            $query->where('assigned_to', (int) $assignee);
        }

        $leads = $this->applySort($query, $request, ['first_name', 'company_name', 'estimated_value', 'status', 'created_at'], 'created_at')
            ->paginate(15)->withPath(route('leads.index'))->withQueryString();

        if ($request->ajax()) {
            return view('leads._table', compact('leads'));
        }

        return view('leads.index', [
            'leads' => $leads,
            'summary' => Lead::visibleTo($user)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'assignees' => $this->assignableUsers($user->organization_id),
        ]);
    }

    public function show(Request $request, Lead $lead)
    {
        $this->authorize('view', $lead);

        $lead->load(['assignee', 'convertedClient', 'opportunities.owner', 'tasks.assignee']);

        return view('leads.show', [
            'lead' => $lead,
            'activities' => $lead->activities()->with('user')->limit(30)->get(),
            'auditTrail' => AuditLog::where('auditable_type', $lead->getMorphClass())->where('auditable_id', $lead->id)
                ->with('user')->latest('created_at')->limit(20)->get(),
            'assignees' => $this->assignableUsers($lead->organization_id),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Lead::class);
        $user = $request->user();

        $data = $request->validate($this->rules());
        $data['assigned_to'] = $this->resolveAssignee($request, $data['assigned_to'] ?? null, $user->organization_id);
        $data['status'] = 'new';

        $lead = new Lead($data);
        $lead->created_by = $user->id;
        $lead->save();

        Activity::record($lead, 'system', 'Lead created');
        $this->notifyAssignee($lead, $user);

        return $this->respond($request, "Lead {$lead->full_name} created.", route('leads.show', $lead));
    }

    public function update(Request $request, Lead $lead)
    {
        $this->authorize('update', $lead);

        // Status and assignment have dedicated, workflow-checked endpoints.
        $data = $request->validate($this->rules());
        unset($data['assigned_to']);

        $lead->update($data);

        return $this->respond($request, 'Lead updated.');
    }

    public function destroy(Request $request, Lead $lead)
    {
        $this->authorize('delete', $lead);

        $lead->delete();

        return $this->respond($request, 'Lead deleted.', route('leads.index'));
    }

    public function status(Request $request, Lead $lead)
    {
        $this->authorize('update', $lead);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_diff(Lead::STATUSES, ['converted']))],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $lead->canTransitionTo($data['status'])) {
            throw ValidationException::withMessages(['status' => "A lead cannot move from {$lead->status} to {$data['status']}."]);
        }

        $old = $lead->status;
        if ($old === $data['status']) {
            return $this->respond($request, 'Status unchanged.');
        }

        $lead->status = $data['status'];
        $lead->save();

        Activity::record($lead, 'status_change', "Status changed from {$old} to {$data['status']}".(! empty($data['reason']) ? ": {$data['reason']}" : ''), ['from' => $old, 'to' => $data['status']]);

        return $this->respond($request, 'Lead status updated.');
    }

    public function assign(Request $request, Lead $lead)
    {
        $this->authorize('assign', $lead);

        $data = $request->validate([
            'assigned_to' => ['required', 'integer', Rule::exists('users', 'id')->where('organization_id', $lead->organization_id)->where('is_active', true)],
        ]);

        $lead->assigned_to = (int) $data['assigned_to'];
        $lead->save();

        Activity::record($lead, 'system', 'Lead assigned to '.$lead->assignee->name);
        $this->notifyAssignee($lead->fresh('assignee'), $request->user());

        return $this->respond($request, 'Lead assigned.');
    }

    public function convert(Request $request, Lead $lead)
    {
        $this->authorize('convert', $lead);

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'create_opportunity' => ['sometimes', 'boolean'],
            'opportunity_name' => ['required_if:create_opportunity,1', 'nullable', 'string', 'max:150'],
            'amount' => ['required_if:create_opportunity,1', 'nullable', 'numeric', 'min:0', 'max:100000000'],
            'expected_close_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $client = DB::transaction(function () use ($lead, $data, $request) {
            $user = $request->user();

            $client = new Client([
                'company_name' => $data['company_name'],
                'email' => $lead->email,
                'phone' => $lead->phone,
                'status' => 'active',
                'source' => $lead->source,
                'account_manager_id' => $lead->assigned_to ?? $user->id,
            ]);
            $client->organization_id = $lead->organization_id;
            $client->client_code = $this->nextClientCode($lead->organization_id);
            $client->created_by = $user->id;
            $client->save();

            $contact = new Contact([
                'client_id' => $client->id,
                'first_name' => $lead->first_name,
                'last_name' => $lead->last_name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'job_title' => $lead->job_title,
                'is_primary' => true,
            ]);
            $contact->organization_id = $lead->organization_id;
            $contact->created_by = $user->id;
            $contact->save();

            if (! empty($data['create_opportunity'])) {
                $opportunity = new Opportunity([
                    'client_id' => $client->id,
                    'lead_id' => $lead->id,
                    'owner_id' => $lead->assigned_to ?? $user->id,
                    'name' => $data['opportunity_name'],
                    'amount' => $data['amount'],
                    'stage' => 'qualification',
                    'probability' => Opportunity::STAGE_PROBABILITY['qualification'],
                    'expected_close_date' => $data['expected_close_date'] ?? null,
                ]);
                $opportunity->organization_id = $lead->organization_id;
                $opportunity->created_by = $user->id;
                $opportunity->save();
            }

            $lead->forceFill([
                'status' => 'converted',
                'converted_client_id' => $client->id,
                'converted_at' => now(),
            ])->save();

            Activity::record($lead, 'status_change', "Lead converted to client {$client->company_name}", ['client_id' => $client->id]);
            Activity::record($client, 'system', "Client created from lead {$lead->full_name}", ['lead_id' => $lead->id]);

            return $client;
        });

        return $this->respond($request, "Lead converted to client {$client->company_name}.", route('clients.show', $client));
    }

    protected function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'source' => ['required', Rule::in(Lead::SOURCES)],
            'rating' => ['required', Rule::in(Lead::RATINGS)],
            'estimated_value' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'assigned_to' => ['nullable', 'integer'],
        ];
    }

    /** Users without leads.assign always own the leads they create. */
    protected function resolveAssignee(Request $request, ?int $requested, ?int $organizationId): int
    {
        $user = $request->user();

        if (! $requested || $requested === $user->id || ! $user->can('leads.assign')) {
            return $user->id;
        }

        $valid = User::inOrganization($organizationId)->where('is_active', true)->whereKey($requested)->exists();
        if (! $valid) {
            throw ValidationException::withMessages(['assigned_to' => 'The selected assignee is not an active member of your organization.']);
        }

        return $requested;
    }

    protected function notifyAssignee(Lead $lead, User $actor): void
    {
        if ($lead->assignee && $lead->assigned_to !== $actor->id) {
            $lead->assignee->notify(new CrmNotification(
                'Lead assigned to you',
                "{$actor->name} assigned the lead {$lead->full_name}".($lead->company_name ? " ({$lead->company_name})" : '').' to you.',
                route('leads.show', $lead),
                'bi-funnel',
                'lead',
            ));
        }
    }

    protected function assignableUsers(?int $organizationId)
    {
        return User::inOrganization($organizationId)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    protected function nextClientCode(int $organizationId): string
    {
        $last = Client::acrossTenants()->withTrashed()->where('organization_id', $organizationId)
            ->where('client_code', 'like', 'CL-%')->orderByDesc('id')->lockForUpdate()->value('client_code');
        $number = $last ? ((int) substr($last, 3)) + 1 : 1;

        do {
            $code = sprintf('CL-%05d', $number++);
        } while (Client::acrossTenants()->withTrashed()->where('organization_id', $organizationId)->where('client_code', $code)->exists());

        return $code;
    }
}
