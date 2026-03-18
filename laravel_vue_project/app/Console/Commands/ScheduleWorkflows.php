<?php

namespace App\Console\Commands;

use App\Models\Workflow;
use App\Services\WorkflowExecutor;
use App\Workflow\Nodes\Triggers\ScheduleTrigger;
use Cron\CronExpression;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ScheduleWorkflows extends Command
{
    protected $signature = 'workflows:schedule';
    protected $description = 'Evaluate and trigger workflows with cron-based schedule triggers';

    public function handle(WorkflowExecutor $executor): int
    {
        $workflows = Workflow::active()
            ->whereNotNull('cron_expression')
            ->with('nodes')
            ->get();

        $triggered = 0;

        foreach ($workflows as $workflow) {
            try {
                if (! $this->shouldRun($workflow)) {
                    continue;
                }

                $hasTrigger = $workflow->nodes()
                    ->where('definition_class', ScheduleTrigger::class)
                    ->exists();

                if (! $hasTrigger) {
                    continue;
                }

                $executor->start($workflow, [
                    '_source' => 'scheduler',
                    '_scheduled_at' => now()->toISOString(),
                ]);

                $triggered++;
                $this->info("Triggered workflow [{$workflow->id}] {$workflow->name}");

            } catch (\Throwable $e) {
                Log::error("Scheduler failed for workflow [{$workflow->id}]: {$e->getMessage()}");
                $this->error("Failed: [{$workflow->id}] {$workflow->name} — {$e->getMessage()}");
            }
        }

        $this->info("Scheduled run complete. Triggered {$triggered} workflow(s).");

        return self::SUCCESS;
    }

    private function shouldRun(Workflow $workflow): bool
    {
        try {
            $cron = new CronExpression($workflow->cron_expression);
            return $cron->isDue();
        } catch (\Throwable) {
            return false;
        }
    }
}
