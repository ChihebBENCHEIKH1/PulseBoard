<?php

use App\Enums\WorkflowState;

it('allows Draft to transition to Active', function () {
    expect(WorkflowState::Draft->canTransitionTo(WorkflowState::Active))->toBeTrue();
});

it('allows Draft to transition to Archived', function () {
    expect(WorkflowState::Draft->canTransitionTo(WorkflowState::Archived))->toBeTrue();
});

it('does not allow Draft to transition to Paused', function () {
    expect(WorkflowState::Draft->canTransitionTo(WorkflowState::Paused))->toBeFalse();
});

it('allows Active to transition to Paused', function () {
    expect(WorkflowState::Active->canTransitionTo(WorkflowState::Paused))->toBeTrue();
});

it('allows Active to transition to Archived', function () {
    expect(WorkflowState::Active->canTransitionTo(WorkflowState::Archived))->toBeTrue();
});

it('does not allow Active to transition to Draft', function () {
    expect(WorkflowState::Active->canTransitionTo(WorkflowState::Draft))->toBeFalse();
});

it('allows Paused to transition to Active', function () {
    expect(WorkflowState::Paused->canTransitionTo(WorkflowState::Active))->toBeTrue();
});

it('allows Paused to transition to Archived', function () {
    expect(WorkflowState::Paused->canTransitionTo(WorkflowState::Archived))->toBeTrue();
});

it('does not allow Paused to transition to Draft', function () {
    expect(WorkflowState::Paused->canTransitionTo(WorkflowState::Draft))->toBeFalse();
});

it('does not allow Archived to transition to any state', function () {
    expect(WorkflowState::Archived->canTransitionTo(WorkflowState::Draft))->toBeFalse();
    expect(WorkflowState::Archived->canTransitionTo(WorkflowState::Active))->toBeFalse();
    expect(WorkflowState::Archived->canTransitionTo(WorkflowState::Paused))->toBeFalse();
    expect(WorkflowState::Archived->canTransitionTo(WorkflowState::Archived))->toBeFalse();
});

it('throws DomainException for invalid transitions on the model', function () {
    $workflow = \App\Models\Workflow::factory()->create(['state' => WorkflowState::Archived]);

    $workflow->transitionTo(WorkflowState::Active);
})->throws(\DomainException::class);
