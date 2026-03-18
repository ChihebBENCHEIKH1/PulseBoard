<?php

namespace App\Jobs;

use App\Models\WorkflowNode;
use App\Models\WorkflowRun;
use App\Services\WorkflowExecutor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExecuteNodeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [5, 30, 120];

    public function __construct(
        public readonly WorkflowRun $run,
        public readonly WorkflowNode $node,
        public readonly array $input,
    ) {
        $this->queue = 'workflows';
    }

    public function handle(WorkflowExecutor $executor): void
    {
        if ($this->run->status->isTerminal()) {
            return;
        }

        $executor->processNode($this->run, $this->node, $this->input);
    }

    public function tags(): array
    {
        return [
            'workflow_run:' . $this->run->id,
            'node:' . $this->node->node_key,
        ];
    }
}
