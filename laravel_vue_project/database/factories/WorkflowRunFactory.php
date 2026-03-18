<?php

namespace Database\Factories;

use App\Enums\ExecutionStatus;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkflowRun>
 */
class WorkflowRunFactory extends Factory
{
    protected $model = WorkflowRun::class;

    public function definition(): array
    {
        return [
            'workflow_id' => Workflow::factory(),
            'status' => ExecutionStatus::Pending,
            'trigger_data' => ['test' => true],
        ];
    }

    public function running(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ExecutionStatus::Running,
            'started_at' => now(),
        ]);
    }

    public function success(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ExecutionStatus::Success,
            'started_at' => now()->subSeconds(5),
            'completed_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ExecutionStatus::Failed,
            'error_message' => 'Test failure',
            'started_at' => now()->subSeconds(5),
            'completed_at' => now(),
        ]);
    }
}
