<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkflowNodeResource;
use App\Models\Workflow;
use App\Models\WorkflowNode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkflowNodeController extends Controller
{
    public function store(Request $request, Workflow $workflow): WorkflowNodeResource
    {
        $this->authorize('update', $workflow);

        $validated = $request->validate([
            'node_key' => ['required', 'string', 'max:64'],
            'type' => ['required', 'string'],
            'definition_class' => ['required', 'string'],
            'label' => ['required', 'string', 'max:255'],
            'config' => ['nullable', 'array'],
            'position' => ['nullable', 'array'],
            'position.x' => ['numeric'],
            'position.y' => ['numeric'],
        ]);

        $validated['sort_order'] = $workflow->nodes()->count();

        $node = $workflow->nodes()->create($validated);

        return new WorkflowNodeResource($node);
    }

    public function update(Request $request, Workflow $workflow, WorkflowNode $node): WorkflowNodeResource
    {
        $this->authorize('update', $workflow);

        $validated = $request->validate([
            'label' => ['sometimes', 'string', 'max:255'],
            'config' => ['nullable', 'array'],
            'position' => ['nullable', 'array'],
        ]);

        $node->update($validated);

        return new WorkflowNodeResource($node);
    }

    public function destroy(Request $request, Workflow $workflow, WorkflowNode $node): JsonResponse
    {
        $this->authorize('update', $workflow);

        // Remove connected edges
        $workflow->edges()
            ->where('source_node_key', $node->node_key)
            ->orWhere('target_node_key', $node->node_key)
            ->delete();

        $node->delete();

        return response()->json(['message' => 'Node deleted.']);
    }
}
