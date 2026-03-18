<?php

namespace Database\Factories;

use App\Enums\WorkflowState;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Workflow>
 */
class WorkflowFactory extends Factory
{
    protected $model = Workflow::class;

    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'state' => WorkflowState::Draft,
            'user_id' => User::factory(),
            'webhook_token' => Str::random(64),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'state' => WorkflowState::Active,
        ]);
    }

    public function paused(): static
    {
        return $this->state(fn (array $attributes) => [
            'state' => WorkflowState::Paused,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'state' => WorkflowState::Archived,
        ]);
    }
}
