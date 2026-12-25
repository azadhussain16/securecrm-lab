<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Client;
use App\Models\Opportunity;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\CrmNotification;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OpportunityController extends Controller
{
    public const OPEN_STAGES = ['prospecting', 'qualification', 'proposal', 'negotiation'];

    public function index(Request $request)
    {
        $this->authorize('viewAny', Opportunity::class);
        $user = $request->user();

        $query = Opportunity::visibleTo($user)->with(['client', 'owner']);

        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhereHas('client', fn ($c) => $c->where('company_name', 'like', "%{$search}%")));
        }
        if (in_array($request->query('stage'), Opportunity::STAGES, true)) {
            $query->where('stage', $request->query('stage'));
        }
        if ($owner = $request->query('owner_id')) {
            $query->where('owner_id', (int) $owner);
        }
        if ($client = $request->query('client_id')) {
            $query->where('client_id', (int) $client);
        }
        if (in_array($request->query('approval_status'), ['not_required', 'pending', 'approved', 'rejected'], true)) {
            $query->where('approval_status', $request->query('approval_status'));
        }

        $totals = [
            'count' => (clone $query)->count(),
            'open' => (float) (clone $query)->whereIn('stage', self::OPEN_STAGES)->sum('amount'),
            'won' => (float) (clone $query)->where('stage', 'closed_won')->sum('amount'),
            'weighted' => (float) (clone $query)->whereIn('stage', self::OPEN_STAGES)->selectRaw('COALESCE(SUM(amount * probability / 100), 0) as w')->value('w'),
        ];

        $view = $request->query('view') === 'board' ? 'board' : 'list';

        if ($view === 'board') {
            $board = (clone $query)->orderByDesc('amount')->limit(300)->get()->groupBy('stage');
            $opportunities = null;
        } else {
            $board = null;
            $opportunities = $this->applySort($query, $request, ['name', 'amount', 'expected_close_date', 'stage', 'created_at'], 'created_at')
                ->paginate(15)->withPath(route('opportunities.index'))->withQueryString();
        }

        if ($request->ajax()) {
            return view($view === 'board' ? 'opportunities._board' : 'opportunities._table', compact('opportunities', 'board', 'totals'));
        }

        return view('opportunities.index', [
            'opportunities' => $opportunities,
            'board' => $board,
            'totals' => $totals,
            'view' => $view,
            'owners' => $this->orgUsers($user->organization_id),
            'clients' => Client::visibleTo($user)->orderBy('company_name')->get(['id', 'company_name']),
        ]);
    }

    public function show(Request $request, Opportunity $opportunity)
    {
        $this->authorize('view', $opportunity);

        $opportunity->load(['client', 'lead', 'owner', 'approver']);

        return view('opportunities.show', [
            'opportunity' => $opportunity,
            'activities' => $opportunity->activities()->with('user')->limit(30)->get(),
            'clients' => Client::visibleTo($request->user())->orderBy('company_name')->get(['id', 'company_name']),
            'owners' => $this->orgUsers($opportunity->organization_id),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Opportunity::class);
        $user = $request->user();

        $data = $this->normalize($request->validate($this->rules()));
        $this->ensureClientVisible($request, $data['client_id']);

        $opportunity = new Opportunity($data);
        $opportunity->owner_id = $this->resolveOwner($request, $data['owner_id'] ?? null, $user->organization_id);
        $opportunity->stage = $data['stage'] ?? 'prospecting';
        if (in_array($opportunity->stage, ['closed_won', 'closed_lost'], true)) {
            throw ValidationException::withMessages(['stage' => 'New opportunities must start in an open stage.']);
        }
        $opportunity->probability = $data['probability'] ?? Opportunity::STAGE_PROBABILITY[$opportunity->stage];
        $opportunity->approval_status = $opportunity->requiresApproval() ? 'pending' : 'not_required';
        $opportunity->created_by = $user->id;
        $opportunity->save();

        Activity::record($opportunity, 'system', 'Opportunity created with value A$'.number_format($opportunity->amount, 2));

        return $this->respond($request, "Opportunity {$opportunity->name} created.", route('opportunities.show', $opportunity));
    }

    public function update(Request $request, Opportunity $opportunity)
    {
        $this->authorize('update', $opportunity);

        if ($opportunity->isClosed() && ! $this->canReopen($request->user())) {
            throw ValidationException::withMessages(['stage' => 'Closed opportunities cannot be edited.']);
        }

        $data = $this->normalize($request->validate($this->rules()));
        $this->ensureClientVisible($request, $data['client_id']);

        // Stage changes go through the workflow endpoint; ownership changes need assign rights.
        unset($data['stage']);
        $ownerId = $data['owner_id'] ?? null;
        unset($data['owner_id']);
        if ($ownerId && (int) $ownerId !== $opportunity->owner_id) {
            $opportunity->owner_id = $this->resolveOwner($request, (int) $ownerId, $opportunity->organization_id);
        }

        $opportunity->fill($data);

        if ($opportunity->isDirty(['amount', 'discount_percent'])) {
            $this->recalculateApproval($opportunity);
        }

        $opportunity->save();

        return $this->respond($request, 'Opportunity updated.');
    }

    public function destroy(Request $request, Opportunity $opportunity)
    {
        $this->authorize('delete', $opportunity);

        $opportunity->delete();

        return $this->respond($request, 'Opportunity deleted.', route('opportunities.index'));
    }

    public function stage(Request $request, Opportunity $opportunity)
    {
        $this->authorize('update', $opportunity);

        $data = $request->validate([
            'stage' => ['required', Rule::in(Opportunity::STAGES)],
            'loss_reason' => ['required_if:stage,closed_lost', 'nullable', 'string', 'max:255'],
        ]);

        $old = $opportunity->stage;
        if ($old === $data['stage']) {
            return $this->respond($request, 'Stage unchanged.');
        }

        if ($opportunity->isClosed() && ! $this->canReopen($request->user())) {
            throw ValidationException::withMessages(['stage' => 'This opportunity is closed. Only an organization administrator can reopen it.']);
        }

        if ($data['stage'] === 'closed_won' && $opportunity->requiresApproval() && $opportunity->approval_status !== 'approved') {
            throw ValidationException::withMessages(['stage' => 'A discount above '.Opportunity::APPROVAL_THRESHOLD.'% must be approved before this deal can be closed as won.']);
        }

        $opportunity->stage = $data['stage'];
        $opportunity->probability = Opportunity::STAGE_PROBABILITY[$data['stage']];
        $opportunity->closed_at = $opportunity->isClosed() ? now() : null;
        $opportunity->loss_reason = $data['stage'] === 'closed_lost' ? $data['loss_reason'] : null;
        $opportunity->save();

        $label = fn ($s) => ucwords(str_replace('_', ' ', $s));
        Activity::record($opportunity, 'status_change', "Stage changed from {$label($old)} to {$label($data['stage'])}", ['from' => $old, 'to' => $data['stage']]);

        return $this->respond($request, 'Stage updated to '.$label($data['stage']).'.');
    }

    public function requestApproval(Request $request, Opportunity $opportunity)
    {
        $this->authorize('update', $opportunity);

        if (! $opportunity->requiresApproval()) {
            throw ValidationException::withMessages(['discount_percent' => 'This opportunity does not require approval.']);
        }
        if ($opportunity->approval_status === 'approved') {
            throw ValidationException::withMessages(['discount_percent' => 'This opportunity is already approved.']);
        }

        $opportunity->approval_status = 'pending';
        $opportunity->save();

        $approvers = $this->approversFor($opportunity);
        foreach ($approvers as $approver) {
            $approver->notify(new CrmNotification(
                'Discount approval requested',
                "{$request->user()->name} requested approval for a {$opportunity->discount_percent}% discount on {$opportunity->name}.",
                route('opportunities.show', $opportunity),
                'bi-patch-question',
                'approval',
            ));
        }

        Activity::record($opportunity, 'system', "Approval requested for {$opportunity->discount_percent}% discount");

        return $this->respond($request, $approvers->isEmpty() ? 'Approval requested (no approvers found in your organization).' : 'Approval requested from '.$approvers->count().' approver(s).');
    }

    public function approve(Request $request, Opportunity $opportunity)
    {
        return $this->decide($request, $opportunity, 'approved');
    }

    public function reject(Request $request, Opportunity $opportunity)
    {
        return $this->decide($request, $opportunity, 'rejected');
    }

    protected function decide(Request $request, Opportunity $opportunity, string $decision)
    {
        $this->authorize('approve', $opportunity);

        $data = $request->validate(['comment' => ['nullable', 'string', 'max:500']]);

        if ($opportunity->approval_status !== 'pending') {
            throw ValidationException::withMessages(['approval_status' => 'There is no pending approval for this opportunity.']);
        }

        $opportunity->approval_status = $decision;
        $opportunity->approved_by = $request->user()->id;
        $opportunity->approved_at = now();
        $opportunity->save();

        Activity::record($opportunity, 'status_change', ucfirst($decision)." discount of {$opportunity->discount_percent}%".(! empty($data['comment']) ? ": {$data['comment']}" : ''));

        $opportunity->owner?->notify(new CrmNotification(
            'Discount '.$decision,
            "{$request->user()->name} {$decision} the discount on {$opportunity->name}.",
            route('opportunities.show', $opportunity),
            $decision === 'approved' ? 'bi-check-circle' : 'bi-x-circle',
            'approval',
        ));

        return $this->respond($request, 'Discount '.$decision.'.');
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'client_id' => ['required', 'integer'],
            'owner_id' => ['nullable', 'integer'],
            'amount' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'currency' => ['nullable', Rule::in(['AUD', 'USD', 'EUR', 'GBP', 'NZD'])],
            'stage' => ['nullable', Rule::in(Opportunity::STAGES)],
            'probability' => ['nullable', 'integer', 'min:0', 'max:100'],
            'expected_close_date' => ['nullable', 'date'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:'.Opportunity::MAX_DISCOUNT],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** Fill defaults for non-nullable columns left empty in the form. */
    protected function normalize(array $data): array
    {
        $data['discount_percent'] = $data['discount_percent'] ?? 0;
        $data['currency'] = $data['currency'] ?? 'AUD';
        if (($data['probability'] ?? null) === null) {
            unset($data['probability']);
        }

        return $data;
    }

    protected function recalculateApproval(Opportunity $opportunity): void
    {
        if (! $opportunity->requiresApproval()) {
            $opportunity->approval_status = 'not_required';
        } else {
            // Any change to the commercial terms invalidates a previous decision.
            $opportunity->approval_status = 'pending';
        }
        $opportunity->approved_by = null;
        $opportunity->approved_at = null;
    }

    protected function ensureClientVisible(Request $request, int $clientId): void
    {
        if (! Client::visibleTo($request->user())->whereKey($clientId)->exists()) {
            throw ValidationException::withMessages(['client_id' => 'The selected client is invalid.']);
        }
    }

    protected function resolveOwner(Request $request, ?int $requested, ?int $organizationId): int
    {
        $user = $request->user();

        if (! $requested || $requested === $user->id) {
            return $user->id;
        }

        if (! $user->can('leads.assign') && ! $user->seesWholeOrganization()) {
            throw ValidationException::withMessages(['owner_id' => 'You are not allowed to assign opportunities to other users.']);
        }

        if (! User::inOrganization($organizationId)->where('is_active', true)->whereKey($requested)->exists()) {
            throw ValidationException::withMessages(['owner_id' => 'The selected owner is not an active member of the organization.']);
        }

        return $requested;
    }

    protected function canReopen(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isOrgAdmin();
    }

    /** Managers of the owner's teams, falling back to organization administrators. */
    protected function approversFor(Opportunity $opportunity)
    {
        $teamIds = TeamMember::where('user_id', $opportunity->owner_id)->pluck('team_id');
        $managerIds = Team::acrossTenants()->whereIn('id', $teamIds)->whereNotNull('manager_id')->pluck('manager_id');

        $approvers = User::inOrganization($opportunity->organization_id)->where('is_active', true)
            ->whereIn('id', $managerIds)->where('id', '!=', $opportunity->owner_id)->get();

        if ($approvers->isEmpty()) {
            $approvers = User::inOrganization($opportunity->organization_id)->where('is_active', true)
                ->role(Roles::ORG_ADMIN)->where('id', '!=', $opportunity->owner_id)->get();
        }

        return $approvers;
    }

    protected function orgUsers(?int $organizationId)
    {
        return User::inOrganization($organizationId)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }
}
