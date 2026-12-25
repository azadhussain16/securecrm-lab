<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Client;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ReportController extends ApiController
{
    #[OA\Get(
        path: '/api/v1/reports/summary',
        summary: 'CRM summary metrics scoped to the records you can see',
        security: [['bearerAuth' => []]],
        tags: ['Reports'],
        responses: [
            new OA\Response(response: 200, description: 'Summary', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'clients', type: 'object'),
                new OA\Property(property: 'leads', type: 'object'),
                new OA\Property(property: 'opportunities', type: 'object'),
                new OA\Property(property: 'tasks', type: 'object'),
                new OA\Property(property: 'generated_at', type: 'string', format: 'date-time'),
            ])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function summary(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('reports.view'), 403, 'You are not authorised to view reports.');
        $user = $this->actor($request);

        $openStages = ['prospecting', 'qualification', 'proposal', 'negotiation'];
        $opps = Opportunity::visibleTo($user);

        return response()->json([
            'clients' => [
                'total' => Client::visibleTo($user)->count(),
                'by_status' => Client::visibleTo($user)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            ],
            'leads' => [
                'total' => Lead::visibleTo($user)->count(),
                'by_status' => Lead::visibleTo($user)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
                'by_source' => Lead::visibleTo($user)->selectRaw('source, COUNT(*) as total')->groupBy('source')->pluck('total', 'source'),
            ],
            'opportunities' => [
                'open' => (clone $opps)->whereIn('stage', $openStages)->count(),
                'pipeline_value' => round((float) (clone $opps)->whereIn('stage', $openStages)->sum('amount'), 2),
                'won_count' => (clone $opps)->where('stage', 'closed_won')->count(),
                'won_value' => round((float) (clone $opps)->where('stage', 'closed_won')->sum('amount'), 2),
                'lost_count' => (clone $opps)->where('stage', 'closed_lost')->count(),
                'pending_approval' => (clone $opps)->where('approval_status', 'pending')->count(),
            ],
            'tasks' => [
                'open' => Task::visibleTo($user)->whereIn('status', ['pending', 'in_progress'])->count(),
                'overdue' => Task::visibleTo($user)->whereIn('status', ['pending', 'in_progress'])->where('due_date', '<', now())->count(),
                'completed' => Task::visibleTo($user)->where('status', 'completed')->count(),
            ],
            'generated_at' => now()->toIso8601String(),
        ]);
    }
}
