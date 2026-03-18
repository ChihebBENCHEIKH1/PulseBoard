<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExecutionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\WorkflowRunResource;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Services\WorkflowExecutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WorkflowRunController extends Controller
{
    public function index(Request $request, Workflow $workflow): AnonymousResourceCollection
    {
        $this->authorize('view', $workflow);

        $runs = $workflow->runs()->paginate(20);

        return WorkflowRunResource::collection($runs);
    }

    public function show(Request $request, Workflow $workflow, WorkflowRun $run): WorkflowRunResource
    {
        $this->authorize('view', $workflow);

        $run->load('logs');

        return new WorkflowRunResource($run);
    }

    public function retry(Request $request, Workflow $workflow, WorkflowRun $run, WorkflowExecutor $executor): JsonResponse
    {
        $this->authorize('update', $workflow);

        $newRun = $executor->start($workflow, $run->trigger_data ?? []);

        return response()->json([
            'message' => 'Workflow re-triggered.',
            'run_id' => $newRun->id,
        ]);
    }

    public function cancel(Request $request, Workflow $workflow, WorkflowRun $run): JsonResponse
    {
        $this->authorize('update', $workflow);

        if ($run->status->isTerminal()) {
            return response()->json(['message' => 'Run is already completed.'], 422);
        }

        $run->update(['status' => ExecutionStatus::Cancelled, 'completed_at' => now()]);

        return response()->json(['message' => 'Run cancelled.']);
    }

    public function stats(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $workflows = Workflow::forUser($userId);

        $totalWorkflows = (clone $workflows)->count();
        $activeWorkflows = (clone $workflows)->active()->count();

        $todayRuns = WorkflowRun::whereHas('workflow', fn ($q) => $q->where('user_id', $userId))
            ->whereDate('created_at', today())
            ->count();

        $successRate = WorkflowRun::whereHas('workflow', fn ($q) => $q->where('user_id', $userId))
            ->where('status', ExecutionStatus::Success)
            ->count();

        $totalRuns = WorkflowRun::whereHas('workflow', fn ($q) => $q->where('user_id', $userId))
            ->whereIn('status', [ExecutionStatus::Success, ExecutionStatus::Failed])
            ->count();

        $avgDuration = WorkflowRun::whereHas('workflow', fn ($q) => $q->where('user_id', $userId))
            ->where('status', ExecutionStatus::Success)
            ->avg('duration_ms');

        return response()->json([
            'total_workflows' => $totalWorkflows,
            'active_workflows' => $activeWorkflows,
            'runs_today' => $todayRuns,
            'success_rate' => $totalRuns > 0 ? round(($successRate / $totalRuns) * 100, 1) : null,
            'avg_duration_ms' => $avgDuration ? round($avgDuration) : null,
        ]);
    }
}
