<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Opportunity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    /** Subjects activities may be logged against (allow-list). */
    public const SUBJECTS = [
        'client' => Client::class,
        'lead' => Lead::class,
        'opportunity' => Opportunity::class,
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->can('clients.view') || $user->can('leads.view'), 403);

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'type' => ['nullable', Rule::in(Activity::TYPES)],
        ]);

        $query = Activity::query()->visibleTo($user)->with(['user', 'subject'])
            ->when(! $user->can('notes.create'), fn ($q) => $q->where('is_internal', false));

        if ($search = $request->query('q')) {
            $query->where('description', 'like', "%{$search}%");
        }
        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }
        if ($from = $request->query('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $activities = $query->latest()->paginate(20)->withPath(route('activities.index'))->withQueryString();

        if ($request->ajax()) {
            return view('activities._table', compact('activities'));
        }

        return view('activities.index', compact('activities'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject_type' => ['required', Rule::in(array_keys(self::SUBJECTS))],
            'subject_id' => ['required', 'integer'],
            'type' => ['required', Rule::in(['call', 'email', 'meeting', 'note'])],
            'description' => ['required', 'string', 'max:5000'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);

        $class = self::SUBJECTS[$data['subject_type']];
        $subject = $class::findOrFail($data['subject_id']);
        $this->authorize('view', $subject);
        abort_unless($request->user()->can('notes.create'), 403);

        Activity::record($subject, $data['type'], $data['description'], [], $request->boolean('is_internal'));

        return $this->respond($request, 'Activity logged.');
    }
}
