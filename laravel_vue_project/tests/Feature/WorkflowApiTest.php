<?php

use App\Enums\WorkflowState;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowNode;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns a paginated list of workflows for the authenticated user', function () {
    $user = User::factory()->create();
    Workflow::factory()->count(3)->create(['user_id' => $user->id]);
    Workflow::factory()->count(2)->create(); // other user's workflows

    $response = $this->actingAs($user)->getJson('/api/workflows');

    $response->assertOk()
        ->assertJsonCount(3, 'data');
});

it('creates a workflow', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/workflows', [
        'name' => 'My New Workflow',
        'description' => 'A test workflow',
    ]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('workflows', [
        'name' => 'My New Workflow',
        'user_id' => $user->id,
    ]);
});

it('returns a single workflow with nodes and edges', function () {
    $user = User::factory()->create();
    $workflow = Workflow::factory()->create(['user_id' => $user->id]);
    WorkflowNode::factory()->count(2)->create(['workflow_id' => $workflow->id]);

    $response = $this->actingAs($user)->getJson("/api/workflows/{$workflow->id}");

    $response->assertOk()
        ->assertJsonStructure(['data' => ['id', 'name', 'nodes', 'edges']]);
});

it('updates a workflow', function () {
    $user = User::factory()->create();
    $workflow = Workflow::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->putJson("/api/workflows/{$workflow->id}", [
        'name' => 'Updated Name',
    ]);

    $response->assertOk();
    expect($workflow->fresh()->name)->toBe('Updated Name');
});

it('transitions workflow state via update', function () {
    $user = User::factory()->create();
    $workflow = Workflow::factory()->create([
        'user_id' => $user->id,
        'state' => WorkflowState::Draft,
    ]);

    $response = $this->actingAs($user)->putJson("/api/workflows/{$workflow->id}", [
        'state' => 'active',
    ]);

    $response->assertOk();
    expect($workflow->fresh()->state)->toBe(WorkflowState::Active);
});

it('deletes a workflow', function () {
    $user = User::factory()->create();
    $workflow = Workflow::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->deleteJson("/api/workflows/{$workflow->id}");

    $response->assertOk();
    $this->assertDatabaseMissing('workflows', ['id' => $workflow->id]);
});

it('duplicates a workflow with nodes and edges', function () {
    $user = User::factory()->create();
    $workflow = Workflow::factory()->create(['user_id' => $user->id]);
    WorkflowNode::factory()->create(['workflow_id' => $workflow->id, 'node_key' => 'node_1']);

    $response = $this->actingAs($user)->postJson("/api/workflows/{$workflow->id}/duplicate");

    $response->assertStatus(201);
    $this->assertDatabaseCount('workflows', 2);

    $copy = Workflow::where('id', '!=', $workflow->id)->first();
    expect($copy->name)->toContain('(Copy)')
        ->and($copy->state)->toBe(WorkflowState::Draft)
        ->and($copy->nodes)->toHaveCount(1);
});

it('returns 403 when accessing another user workflow', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $workflow = Workflow::factory()->create(['user_id' => $otherUser->id]);

    $response = $this->actingAs($user)->getJson("/api/workflows/{$workflow->id}");

    $response->assertForbidden();
});

it('returns 403 when updating another user workflow', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $workflow = Workflow::factory()->create(['user_id' => $otherUser->id]);

    $response = $this->actingAs($user)->putJson("/api/workflows/{$workflow->id}", [
        'name' => 'Hacked',
    ]);

    $response->assertForbidden();
});

it('returns 403 when deleting another user workflow', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $workflow = Workflow::factory()->create(['user_id' => $otherUser->id]);

    $response = $this->actingAs($user)->deleteJson("/api/workflows/{$workflow->id}");

    $response->assertForbidden();
});
