<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Client;
use App\Models\Contact;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\CrmNotification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupportTicketController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', SupportTicket::class);
        $user = $request->user();

        $query = SupportTicket::visibleTo($user)->with(['client', 'assignee']);

        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('subject', 'like', "%{$search}%")
                ->orWhere('reference', 'like', "%{$search}%")
                ->orWhereHas('client', fn ($c) => $c->where('company_name', 'like', "%{$search}%")));
        }
        foreach (['status' => SupportTicket::STATUSES, 'priority' => SupportTicket::PRIORITIES, 'category' => SupportTicket::CATEGORIES] as $field => $allowed) {
            if (in_array($request->query($field), $allowed, true)) {
                $query->where($field, $request->query($field));
            }
        }
        if ($assignee = $request->query('assigned_to')) {
            $query->where('assigned_to', (int) $assignee);
        }

        $tickets = $this->applySort($query, $request, ['reference', 'subject', 'priority', 'status', 'created_at'], 'created_at')
            ->paginate(15)->withPath(route('tickets.index'))->withQueryString();

        if ($request->ajax()) {
            return view('tickets._table', compact('tickets'));
        }

        return view('tickets.index', [
            'tickets' => $tickets,
            'summary' => SupportTicket::visibleTo($user)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'assignees' => $this->orgUsers($user->organization_id),
            'clients' => $this->ticketClients($request),
        ]);
    }

    public function show(Request $request, SupportTicket $ticket)
    {
        $this->authorize('view', $ticket);

        $ticket->load(['client', 'contact', 'assignee']);

        return view('tickets.show', [
            'ticket' => $ticket,
            'activities' => $ticket->activities()->with('user')->limit(50)->get(),
            'assignees' => $this->orgUsers($ticket->organization_id),
            'clients' => $this->ticketClients($request),
            'contacts' => Contact::where('client_id', $ticket->client_id)->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', SupportTicket::class);
        $user = $request->user();

        $data = $request->validate($this->rules());
        $client = $this->visibleClient($request, (int) $data['client_id']);
        $this->ensureContactBelongs($data['contact_id'] ?? null, $client);
        $data['assigned_to'] = $this->resolveAssignee($data['assigned_to'] ?? null, $client->organization_id) ?? $user->id;

        $ticket = new SupportTicket(collect($data)->except('status')->all());
        $ticket->organization_id = $client->organization_id;
        $ticket->status = 'open';
        $ticket->reference = $this->nextReference();
        $ticket->created_by = $user->id;
        $ticket->save();

        Activity::record($ticket, 'system', 'Ticket opened');
        $this->notifyAssignee($ticket, $user);

        return $this->respond($request, "Ticket {$ticket->reference} created.", route('tickets.show', $ticket));
    }

    public function update(Request $request, SupportTicket $ticket)
    {
        $this->authorize('update', $ticket);

        $data = $request->validate($this->rules(true));
        $client = $this->visibleClient($request, (int) $data['client_id']);
        $this->ensureContactBelongs($data['contact_id'] ?? null, $client);

        $previousAssignee = $ticket->assigned_to;
        if (array_key_exists('assigned_to', $data)) {
            $data['assigned_to'] = $this->resolveAssignee($data['assigned_to'], $ticket->organization_id) ?? $ticket->assigned_to;
        }

        $oldStatus = $ticket->status;
        $ticket->fill($data);

        if ($ticket->isDirty('status')) {
            $ticket->resolved_at = in_array($ticket->status, ['resolved', 'closed'], true) ? ($ticket->resolved_at ?? now()) : null;
        }

        $ticket->save();

        if ($oldStatus !== $ticket->status) {
            Activity::record($ticket, 'status_change', 'Status changed from '.str_replace('_', ' ', $oldStatus).' to '.str_replace('_', ' ', $ticket->status), ['from' => $oldStatus, 'to' => $ticket->status]);
        }
        if ($previousAssignee !== $ticket->assigned_to) {
            $this->notifyAssignee($ticket->fresh('assignee'), $request->user());
        }

        return $this->respond($request, 'Ticket updated.');
    }

    public function destroy(Request $request, SupportTicket $ticket)
    {
        // Tickets are retained for service history; close them instead.
        abort(405, 'Support tickets cannot be deleted. Close the ticket instead.');
    }

    public function note(Request $request, SupportTicket $ticket)
    {
        $this->authorize('addNote', $ticket);

        $data = $request->validate([
            'description' => ['required', 'string', 'max:5000'],
            'type' => ['nullable', Rule::in(['note', 'call', 'email'])],
        ]);

        Activity::record($ticket, $data['type'] ?? 'note', $data['description'], [], true);

        return $this->respond($request, 'Internal note added.');
    }

    protected function rules(bool $updating = false): array
    {
        return [
            'client_id' => ['required', 'integer'],
            'contact_id' => ['nullable', 'integer'],
            'assigned_to' => ['nullable', 'integer'],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:10000'],
            'priority' => ['required', Rule::in(SupportTicket::PRIORITIES)],
            'category' => ['nullable', Rule::in(SupportTicket::CATEGORIES)],
            'status' => [$updating ? 'required' : 'nullable', Rule::in(SupportTicket::STATUSES)],
        ];
    }

    protected function visibleClient(Request $request, int $clientId): Client
    {
        $client = $this->clientQuery($request)->find($clientId);

        if (! $client) {
            throw ValidationException::withMessages(['client_id' => 'The selected client is invalid.']);
        }

        return $client;
    }

    protected function ensureContactBelongs(?int $contactId, Client $client): void
    {
        if ($contactId && ! Contact::where('client_id', $client->id)->whereKey($contactId)->exists()) {
            throw ValidationException::withMessages(['contact_id' => 'The selected contact does not belong to this client.']);
        }
    }

    protected function resolveAssignee(?int $userId, ?int $organizationId): ?int
    {
        if (! $userId) {
            return null;
        }

        if (! User::inOrganization($organizationId)->where('is_active', true)->whereKey($userId)->exists()) {
            throw ValidationException::withMessages(['assigned_to' => 'The selected assignee is not an active member of the organization.']);
        }

        return $userId;
    }

    protected function notifyAssignee(SupportTicket $ticket, User $actor): void
    {
        if ($ticket->assignee && $ticket->assigned_to !== $actor->id) {
            $ticket->assignee->notify(new CrmNotification(
                'Ticket assigned to you',
                "{$ticket->reference}: {$ticket->subject}",
                route('tickets.show', $ticket),
                'bi-life-preserver',
                'ticket',
            ));
        }
    }

    protected function nextReference(): string
    {
        $max = SupportTicket::acrossTenants()->where('reference', 'like', 'TCK-%')->max('id') ?? 0;
        $number = $max + 1001;

        do {
            $reference = sprintf('TCK-%06d', $number++);
        } while (SupportTicket::acrossTenants()->where('reference', $reference)->exists());

        return $reference;
    }

    /**
     * Clients a user may raise tickets against: support staff (tickets.create) may
     * raise tickets for any client in their own tenant (TenantScope still applies);
     * everyone else is limited to clients visible to them.
     */
    protected function clientQuery(Request $request)
    {
        $user = $request->user();

        return $user->can('tickets.create') ? Client::query() : Client::visibleTo($user);
    }

    protected function ticketClients(Request $request)
    {
        return $this->clientQuery($request)->orderBy('company_name')->get(['id', 'company_name']);
    }

    protected function orgUsers(?int $organizationId)
    {
        return User::inOrganization($organizationId)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }
}
