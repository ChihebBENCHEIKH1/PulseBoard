<?php

namespace App\Services;

use App\Enums\ExecutionStatus;
use App\Jobs\ExecuteNodeJob;
use App\Models\Workflow;
use App\Models\WorkflowNode;
use App\Models\WorkflowRun;
use App\Models\WorkflowRunLog;
use Illuminate\Support\Facades\Log;

class WorkflowExecutor
{
    public function __construct(
        private readonly NodeRegistry $nodeRegistry,
    ) {}

    public function start(Workflow $workflow, array $triggerData = []): WorkflowRun
    {
        $run = $workflow->runs()->create([
            'status' => ExecutionStatus::Pending,
            'trigger_data' => $triggerData,
            'context' => [],
        ]);

        $run->markRunning();

        $workflow->update(['last_run_at' => now()]);

        $triggerNode = $workflow->getTriggerNode();

        if (! $triggerNode) {
            $run->markFailed('No trigger node found in workflow.');
            return $run;
        }

        $this->executeNode($run, $triggerNode, $triggerData);

        return $run;
    }

    public function executeNode(WorkflowRun $run, WorkflowNode $node, array $input): void
    {
        ExecuteNodeJob::dispatch($run, $node, $input);
    }

    public function processNode(WorkflowRun $run, WorkflowNode $node, array $input): void
    {
        $log = $run->logs()->create([
            'node_key' => $node->node_key,
            'status' => ExecutionStatus::Running,
            'input' => $input,
            'started_at' => now(),
        ]);

        try {
            $definition = $this->nodeRegistry->resolve($node->definition_class);
            $output = $definition->execute($node->config ?? [], $input);

            $log->update([
                'status' => ExecutionStatus::Success,
                'output' => $output,
                'completed_at' => now(),
                'duration_ms' => $log->started_at->diffInMilliseconds(now()),
            ]);

            $this->processOutgoingEdges($run, $node, $output);

        } catch (\Throwable $e) {
            Log::error("Node execution failed: {$e->getMessage()}", [
                'run_id' => $run->id,
                'node_key' => $node->node_key,
            ]);

            $log->update([
                'status' => ExecutionStatus::Failed,
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
                'duration_ms' => $log->started_at->diffInMilliseconds(now()),
            ]);

            $run->markFailed("Node [{$node->node_key}] failed: {$e->getMessage()}");
        }
    }

    private function processOutgoingEdges(WorkflowRun $run, WorkflowNode $node, array $output): void
    {
        $edges = $node->getOutgoingEdges();

        if ($edges->isEmpty()) {
            $this->checkRunCompletion($run);
            return;
        }

        foreach ($edges as $edge) {
            if ($edge->condition_branch && ! $this->matchesBranch($output, $edge->condition_branch)) {
                continue;
            }

            $targetNode = $run->workflow->nodes()
                ->where('node_key', $edge->target_node_key)
                ->first();

            if ($targetNode) {
                $this->executeNode($run, $targetNode, $output);
            }
        }
    }

    private function matchesBranch(array $output, string $branch): bool
    {
        return ($output['_branch'] ?? null) === $branch;
    }

    private function checkRunCompletion(WorkflowRun $run): void
    {
        $run->refresh();

        $pendingLogs = $run->logs()
            ->whereIn('status', [ExecutionStatus::Pending, ExecutionStatus::Running])
            ->exists();

        if (! $pendingLogs && $run->status === ExecutionStatus::Running) {
            $run->markSuccess();
        }
    }
}
