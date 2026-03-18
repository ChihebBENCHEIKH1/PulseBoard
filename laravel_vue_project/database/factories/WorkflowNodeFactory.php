<?php

namespace Database\Factories;

use App\Enums\NodeType;
use App\Models\Workflow;
use App\Models\WorkflowNode;
use App\Workflow\Nodes\Actions\HttpRequestAction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkflowNode>
 */
class WorkflowNodeFactory extends Factory
{
    protected $model = WorkflowNode::class;

    public function definition(): array
    {
        return [
            'workflow_id' => Workflow::factory(),
            'node_key' => 'node_' . fake()->unique()->numberBetween(1, 999),
            'type' => NodeType::Action,
            'definition_class' => HttpRequestAction::class,
            'label' => fake()->words(2, true),
            'config' => [],
            'position' => ['x' => fake()->numberBetween(0, 800), 'y' => fake()->numberBetween(0, 600)],
        ];
    }

    public function trigger(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => NodeType::Trigger,
            'definition_class' => \App\Workflow\Nodes\Triggers\WebhookTrigger::class,
        ]);
    }

    public function condition(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => NodeType::Condition,
            'definition_class' => \App\Workflow\Nodes\Conditions\IfElseCondition::class,
        ]);
    }
}
