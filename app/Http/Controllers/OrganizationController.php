<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrganizationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Organization::class);

        $query = Organization::query()->withCount(['users', 'clients', 'leads', 'opportunities']);

        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('domain', 'like', "%{$search}%")->orWhere('industry', 'like', "%{$search}%"));
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($plan = $request->query('plan')) {
            $query->where('plan', $plan);
        }

        $organizations = $this->applySort($query, $request, ['name', 'created_at', 'plan', 'status'], 'name', 'asc')
            ->paginate(10)->withPath(route('organizations.index'))->withQueryString();

        if ($request->ajax()) {
            return view('organizations._table', compact('organizations'));
        }

        return view('organizations.index', compact('organizations'));
    }

    public function show(Organization $organization)
    {
        $this->authorize('view', $organization);

        return view('organizations.show', $this->profileData($organization));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Organization::class);

        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $organization = Organization::create($data);
        $organization->forceFill(['api_key' => Str::random(40)])->save();

        return $this->respond($request, "Organization {$organization->name} created.", route('organizations.show', $organization));
    }

    public function update(Request $request, Organization $organization)
    {
        $this->authorize('update', $organization);

        $organization->update($this->validated($request, $organization));

        return $this->respond($request, 'Organization updated.');
    }

    public function status(Request $request, Organization $organization)
    {
        $this->authorize('delete', $organization);

        $data = $request->validate(['status' => ['required', Rule::in(['active', 'trial', 'suspended'])]]);
        $organization->update($data);

        return $this->respond($request, "Organization status changed to {$data['status']}.");
    }

    public function destroy(Request $request, Organization $organization)
    {
        $this->authorize('delete', $organization);

        $organization->delete();

        return $this->respond($request, 'Organization archived.', route('organizations.index'));
    }

    /** Organization administrator view of their own tenant. */
    public function profile(Request $request)
    {
        $organization = $request->user()->organization;
        abort_if(! $organization, 404, 'You are not a member of an organization.');
        $this->authorize('view', $organization);

        return view('organizations.show', $this->profileData($organization) + ['ownProfile' => true]);
    }

    public function updateProfile(Request $request)
    {
        $organization = $request->user()->organization;
        abort_if(! $organization, 404);
        $this->authorize('update', $organization);

        // Plan, status and seat limits are controlled by the platform, not the tenant.
        $organization->update($request->validate([
            'name' => ['required', 'string', 'max:150'],
            'industry' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:200'],
            'address' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
        ]));

        return $this->respond($request, 'Organization profile updated.');
    }

    protected function profileData(Organization $organization): array
    {
        return Tenant::as($organization->id, fn () => [
            'organization' => $organization,
            'users' => User::inOrganization($organization->id)->with('roles')->orderBy('name')->get(),
            'stats' => [
                'users' => User::inOrganization($organization->id)->count(),
                'clients' => Client::count(),
                'leads' => Lead::count(),
                'opportunities' => Opportunity::whereNotIn('stage', ['closed_won', 'closed_lost'])->count(),
                'pipeline' => Opportunity::whereNotIn('stage', ['closed_won', 'closed_lost'])->sum('amount'),
                'won' => Opportunity::where('stage', 'closed_won')->sum('amount'),
            ],
        ]);
    }

    protected function validated(Request $request, ?Organization $organization = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'domain' => ['nullable', 'string', 'max:150'],
            'industry' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:200'],
            'address' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'plan' => ['required', Rule::in(['starter', 'professional', 'enterprise'])],
            'status' => ['required', Rule::in(['active', 'trial', 'suspended'])],
            'max_users' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'organization';
        $slug = $base;
        $i = 2;
        while (Organization::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
