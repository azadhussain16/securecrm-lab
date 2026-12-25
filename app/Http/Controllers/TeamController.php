<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Team::class);

        $teams = Team::with(['manager', 'members'])->withCount('members')->orderBy('name')->get();

        return view('teams.index', [
            'teams' => $teams,
            'managers' => $this->orgUsers($request)->filter(fn ($u) => $u->hasAnyRole(['manager', 'org-admin'])),
            'users' => $this->orgUsers($request),
        ]);
    }

    public function show(Request $request, Team $team)
    {
        $this->authorize('view', $team);

        $team->load(['manager', 'members.roles']);

        return view('teams.show', [
            'team' => $team,
            'managers' => $this->orgUsers($request)->filter(fn ($u) => $u->hasAnyRole(['manager', 'org-admin'])),
            'available' => $this->orgUsers($request)->whereNotIn('id', $team->members->pluck('id')),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Team::class);

        $team = Team::create($this->validated($request));

        return $this->respond($request, "Team {$team->name} created.", route('teams.show', $team));
    }

    public function update(Request $request, Team $team)
    {
        $this->authorize('update', $team);

        $team->update($this->validated($request, $team));

        return $this->respond($request, 'Team updated.');
    }

    public function destroy(Request $request, Team $team)
    {
        $this->authorize('delete', $team);

        $team->delete();

        return $this->respond($request, 'Team deleted.', route('teams.index'));
    }

    public function addMember(Request $request, Team $team)
    {
        $this->authorize('update', $team);

        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('organization_id', $team->organization_id)],
            'role' => ['required', Rule::in(['member', 'lead'])],
        ]);

        $team->members()->syncWithoutDetaching([$data['user_id'] => ['role' => $data['role']]]);

        return $this->respond($request, 'Member added to team.');
    }

    public function removeMember(Request $request, Team $team, User $user)
    {
        $this->authorize('update', $team);

        $team->members()->detach($user->id);

        return $this->respond($request, 'Member removed from team.');
    }

    protected function validated(Request $request, ?Team $team = null): array
    {
        $orgId = $team?->organization_id ?? $request->user()->organization_id;

        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('teams')->where('organization_id', $orgId)->ignore($team?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('organization_id', $orgId)],
        ]);
    }

    protected function orgUsers(Request $request)
    {
        return User::inOrganization($request->user()->organization_id)->where('is_active', true)->with('roles')->orderBy('name')->get();
    }
}
