<?php

use App\Workflow\Nodes\Conditions\IfElseCondition;

beforeEach(function () {
    $this->node = new IfElseCondition();
});

it('evaluates eq operator correctly', function () {
    $result = $this->node->execute(
        ['field' => 'status', 'operator' => 'eq', 'value' => 'active'],
        ['status' => 'active']
    );

    expect($result['_branch'])->toBe('true')
        ->and($result['_condition_result'])->toBeTrue();
});

it('evaluates eq operator to false when not matching', function () {
    $result = $this->node->execute(
        ['field' => 'status', 'operator' => 'eq', 'value' => 'active'],
        ['status' => 'inactive']
    );

    expect($result['_branch'])->toBe('false')
        ->and($result['_condition_result'])->toBeFalse();
});

it('evaluates neq operator correctly', function () {
    $result = $this->node->execute(
        ['field' => 'status', 'operator' => 'neq', 'value' => 'active'],
        ['status' => 'inactive']
    );

    expect($result['_branch'])->toBe('true');
});

it('evaluates gt operator correctly', function () {
    $result = $this->node->execute(
        ['field' => 'count', 'operator' => 'gt', 'value' => 5],
        ['count' => 10]
    );

    expect($result['_branch'])->toBe('true');
});

it('evaluates gt operator to false when equal', function () {
    $result = $this->node->execute(
        ['field' => 'count', 'operator' => 'gt', 'value' => 10],
        ['count' => 10]
    );

    expect($result['_branch'])->toBe('false');
});

it('evaluates gte operator correctly', function () {
    $result = $this->node->execute(
        ['field' => 'count', 'operator' => 'gte', 'value' => 10],
        ['count' => 10]
    );

    expect($result['_branch'])->toBe('true');
});

it('evaluates lt operator correctly', function () {
    $result = $this->node->execute(
        ['field' => 'count', 'operator' => 'lt', 'value' => 10],
        ['count' => 5]
    );

    expect($result['_branch'])->toBe('true');
});

it('evaluates lte operator correctly', function () {
    $result = $this->node->execute(
        ['field' => 'count', 'operator' => 'lte', 'value' => 10],
        ['count' => 10]
    );

    expect($result['_branch'])->toBe('true');
});

it('evaluates contains operator correctly', function () {
    $result = $this->node->execute(
        ['field' => 'message', 'operator' => 'contains', 'value' => 'hello'],
        ['message' => 'say hello world']
    );

    expect($result['_branch'])->toBe('true');
});

it('evaluates contains operator to false when not found', function () {
    $result = $this->node->execute(
        ['field' => 'message', 'operator' => 'contains', 'value' => 'goodbye'],
        ['message' => 'say hello world']
    );

    expect($result['_branch'])->toBe('false');
});

it('evaluates exists operator to true when field is present', function () {
    $result = $this->node->execute(
        ['field' => 'name', 'operator' => 'exists'],
        ['name' => 'John']
    );

    expect($result['_branch'])->toBe('true');
});

it('evaluates exists operator to false when field is null', function () {
    $result = $this->node->execute(
        ['field' => 'name', 'operator' => 'exists'],
        ['name' => null]
    );

    expect($result['_branch'])->toBe('false');
});

it('evaluates exists operator to false when field is missing', function () {
    $result = $this->node->execute(
        ['field' => 'name', 'operator' => 'exists'],
        []
    );

    expect($result['_branch'])->toBe('false');
});

it('supports dot-notation for nested fields', function () {
    $result = $this->node->execute(
        ['field' => 'user.role', 'operator' => 'eq', 'value' => 'admin'],
        ['user' => ['role' => 'admin']]
    );

    expect($result['_branch'])->toBe('true');
});

it('preserves original input data in output', function () {
    $input = ['status' => 'active', 'count' => 42];
    $result = $this->node->execute(
        ['field' => 'status', 'operator' => 'eq', 'value' => 'active'],
        $input
    );

    expect($result['status'])->toBe('active')
        ->and($result['count'])->toBe(42);
});
