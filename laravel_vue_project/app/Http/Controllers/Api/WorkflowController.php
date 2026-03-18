<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workflow\StoreWorkflowRequest;
use App\Http\Requests\Workflow\UpdateWorkflowRequest;
use App\Http\Resources\WorkflowResource;
use App\Models\Workflow;
use App\Services\NodeRegistry;
use App\Services\WorkflowExecutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WorkflowController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $workflows = Workflow::forUser($request->user()->id)
            ->withCount('runs')
            ->latest()
            ->paginate(20);

        return WorkflowResource::collection($workflows);
    }

    public function store(StoreWorkflowRequest $request): WorkflowResource
    {
        $workflow = Workflow::create([
            'user_id' => $request->user()->id,
            ...$request->validated(),
        ]);

        return new WorkflowResource($workflow);
    }

    public function show(Request $request, Workflow $workflow): WorkflowResource
    {
        $this->authorize('view', $workflow);

        $workflow->load(['nodes', 'edges']);

        return new WorkflowResource($workflow);
    }

    public function update(UpdateWorkflowRequest $request, Workflow $workflow): WorkflowResource
    {
        $this->authorize('update', $workflow);

        $data = $request->validated();

        if (isset($data['state'])) {
            $workflow->transitionTo(\App\Enums\WorkflowState::from($data['state']));
            unset($data['state']);
        }

        if (! empty($data)) {
            $workflow->update($data);
        }

        return new WorkflowResource($workflow->fresh(['nodes', 'edges']));
    }

    public function destroy(Request $request, Workflow $workflow): JsonResponse
    {
        $this->authorize('delete', $workflow);

        $workflow->delete();

        return response()->json(['message' => 'Workflow deleted.']);
    }

    public function duplicate(Request $request, Workflow $workflow): WorkflowResource
    {
        $this->authorize('view', $workflow);

        $copy = $workflow->replicate(['webhook_token', 'last_run_at']);
        $copy->name = $workflow->name . ' (Copy)';
        $copy->state = \App\Enums\WorkflowState::Draft;
        $copy->save();

        foreach ($workflow->nodes as $node) {
            $copy->nodes()->create($node->only([
                'node_key', 'type', 'definition_class', 'label', 'config', 'position', 'sort_order',
            ]));
        }

        foreach ($workflow->edges as $edge) {
            $copy->edges()->create($edge->only([
                'source_node_key', 'target_node_key', 'source_handle', 'condition_branch',
            ]));
        }

        return new WorkflowResource($copy->load(['nodes', 'edges']));
    }

    public function export(Request $request, Workflow $workflow): JsonResponse
    {
        $this->authorize('view', $workflow);

        $workflow->load(['nodes', 'edges']);

        return response()->json([
            'name' => $workflow->name,
            'description' => $workflow->description,
            'settings' => $workflow->settings,
            'cron_expression' => $workflow->cron_expression,
            'nodes' => $workflow->nodes->map->only([
                'node_key', 'type', 'definition_class', 'label', 'config', 'position', 'sort_order',
            ])->values(),
            'edges' => $workflow->edges->map->only([
                'source_node_key', 'target_node_key', 'source_handle', 'condition_branch',
            ])->values(),
        ]);
    }

    public function import(Request $request): WorkflowResource
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'nodes' => 'required|array',
            'edges' => 'nullable|array',
        ]);

        $workflow = Workflow::create([
            'user_id' => $request->user()->id,
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'settings' => $request->input('settings'),
            'cron_expression' => $request->input('cron_expression'),
        ]);

        foreach ($request->input('nodes', []) as $node) {
            $workflow->nodes()->create($node);
        }

        foreach ($request->input('edges', []) as $edge) {
            $workflow->edges()->create($edge);
        }

        return new WorkflowResource($workflow->load(['nodes', 'edges']));
    }

    public function trigger(Request $request, Workflow $workflow, WorkflowExecutor $executor): JsonResponse
    {
        $this->authorize('update', $workflow);

        $run = $executor->start($workflow, $request->all());

        return response()->json([
            'message' => 'Workflow triggered.',
            'run_id' => $run->id,
        ]);
    }

    public function catalog(NodeRegistry $registry): JsonResponse
    {
        return response()->json($registry->catalog());
    }
}
