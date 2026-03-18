<?php

use App\Services\NodeRegistry;
use App\Workflow\Nodes\Actions\HttpRequestAction;
use App\Workflow\Nodes\Actions\SendEmailAction;
use App\Workflow\Nodes\Conditions\IfElseCondition;

beforeEach(function () {
    $this->registry = new NodeRegistry();
});

it('can register and resolve a node definition', function () {
    $this->registry->register(HttpRequestAction::class);

    $node = $this->registry->resolve(HttpRequestAction::class);

    expect($node)->toBeInstanceOf(HttpRequestAction::class);
});

it('throws RuntimeException when resolving an unregistered node', function () {
    $this->registry->resolve(HttpRequestAction::class);
})->throws(\RuntimeException::class, 'is not registered');

it('throws InvalidArgumentException when registering a non-NodeDefinition class', function () {
    $this->registry->register(\stdClass::class);
})->throws(\InvalidArgumentException::class, 'must extend NodeDefinition');

it('returns all registered definitions', function () {
    $this->registry->register(HttpRequestAction::class);
    $this->registry->register(SendEmailAction::class);

    $all = $this->registry->all();

    expect($all)->toHaveCount(2)
        ->and($all)->toHaveKey(HttpRequestAction::class)
        ->and($all)->toHaveKey(SendEmailAction::class);
});

it('returns catalog with descriptions for all registered nodes', function () {
    $this->registry->register(HttpRequestAction::class);
    $this->registry->register(IfElseCondition::class);

    $catalog = $this->registry->catalog();

    expect($catalog)->toHaveCount(2)
        ->and($catalog[0])->toHaveKeys(['class', 'name', 'type', 'description', 'icon', 'color', 'config_schema'])
        ->and($catalog[1])->toHaveKeys(['class', 'name', 'type', 'description', 'icon', 'color', 'config_schema']);
});
