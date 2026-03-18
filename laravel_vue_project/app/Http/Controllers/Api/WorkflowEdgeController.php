<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkflowEdgeResource;
use App\Models\Workflow;
use App\Models\WorkflowEdge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkflowEdgeController extends Controller
{
    public function store(Request $request, Workflow $workflow): WorkflowEdgeResource
    {
        $this->authorize('update', $workflow);

        $validated = $request->validate([
            'source_node_key' => ['required', 'string', 'max:64'],
            'target_node_key' => ['required', 'string', 'max:64'],
            'source_handle' => ['nullable', 'string'],
            'condition_branch' => ['nullable', 'string'],
        ]);

        $edge = $workflow->edges()->create($validated);

        return new WorkflowEdgeResource($edge);
    }

    public function destroy(Request $request, Workflow $workflow, WorkflowEdge $edge): JsonResponse
    {
        $this->authorize('update', $workflow);

        $edge->delete();

        return response()->json(['message' => 'Edge deleted.']);
    }
}
