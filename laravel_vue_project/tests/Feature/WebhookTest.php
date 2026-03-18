<?php

use App\Enums\NodeType;
use App\Enums\WorkflowState;
use App\Models\Workflow;
use App\Models\WorkflowNode;
use App\Models\WorkflowRun;
use App\Services\WorkflowExecutor;
use App\Workflow\Nodes\Triggers\WebhookTrigger;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('triggers an active workflow via webhook', function () {
    $workflow = Workflow::factory()->active()->create();
    WorkflowNode::factory()->trigger()->create([
        'workflow_id' => $workflow->id,
        'node_key' => 'trigger_1',
    ]);

    $mock = Mockery::mock(WorkflowExecutor::class);
    $mock->shouldReceive('start')
        ->once()
        ->andReturn(WorkflowRun::factory()->create(['workflow_id' => $workflow->id]));
    $this->app->instance(WorkflowExecutor::class, $mock);

    $response = $this->postJson("/api/webhooks/{$workflow->id}/{$workflow->webhook_token}", [
        'event' => 'test',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['message', 'run_id', 'webhook_log_id']);
});

it('returns 404 for invalid webhook token', function () {
    $workflow = Workflow::factory()->active()->create();

    $response = $this->postJson("/api/webhooks/{$workflow->id}/invalid-token", [
        'event' => 'test',
    ]);

    $response->assertNotFound()
        ->assertJson(['error' => 'Invalid webhook URL.']);
});

it('returns 202 when workflow is not active', function () {
    $workflow = Workflow::factory()->create(['state' => WorkflowState::Draft]);

    $response = $this->postJson("/api/webhooks/{$workflow->id}/{$workflow->webhook_token}", [
        'event' => 'test',
    ]);

    $response->assertStatus(202)
        ->assertJsonFragment(['message' => 'Webhook received but workflow is not active.']);
});

it('accepts valid HMAC signature', function () {
    $secret = 'my-webhook-secret';
    $workflow = Workflow::factory()->active()->create();
    WorkflowNode::factory()->trigger()->create([
        'workflow_id' => $workflow->id,
        'node_key' => 'trigger_1',
        'config' => ['secret' => $secret],
    ]);

    $payload = json_encode(['event' => 'signed']);
    $signature = hash_hmac('sha256', $payload, $secret);

    $mock = Mockery::mock(WorkflowExecutor::class);
    $mock->shouldReceive('start')
        ->once()
        ->andReturn(WorkflowRun::factory()->create(['workflow_id' => $workflow->id]));
    $this->app->instance(WorkflowExecutor::class, $mock);

    $response = $this->call(
        'POST',
        "/api/webhooks/{$workflow->id}/{$workflow->webhook_token}",
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        ],
        $payload
    );

    $response->assertOk();
});

it('returns 401 for invalid HMAC signature', function () {
    $secret = 'my-webhook-secret';
    $workflow = Workflow::factory()->active()->create();
    WorkflowNode::factory()->trigger()->create([
        'workflow_id' => $workflow->id,
        'node_key' => 'trigger_1',
        'config' => ['secret' => $secret],
    ]);

    $payload = json_encode(['event' => 'signed']);

    $response = $this->call(
        'POST',
        "/api/webhooks/{$workflow->id}/{$workflow->webhook_token}",
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => 'invalid-signature',
        ],
        $payload
    );

    $response->assertStatus(401)
        ->assertJson(['error' => 'Invalid signature.']);
});
