<?php

namespace App\Workflow\Nodes\Conditions;

use App\Workflow\Nodes\NodeDefinition;

class IfElseCondition extends NodeDefinition
{
    public function name(): string { return 'If/Else'; }
    public function type(): string { return 'condition'; }
    public function description(): string { return 'Branch workflow based on a condition.'; }
    public function icon(): string { return 'git-branch'; }
    public function color(): string { return '#10b981'; }

    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'field' => ['type' => 'string', 'description' => 'Dot-notation path to the value'],
                'operator' => ['type' => 'string', 'enum' => ['eq', 'neq', 'gt', 'gte', 'lt', 'lte', 'contains', 'exists']],
                'value' => ['description' => 'Value to compare against'],
            ],
            'required' => ['field', 'operator'],
        ];
    }

    public function execute(array $config, array $input): array
    {
        $fieldValue = data_get($input, $config['field']);
        $compareValue = $config['value'] ?? null;
        $operator = $config['operator'];

        $result = match ($operator) {
            'eq' => $fieldValue == $compareValue,
            'neq' => $fieldValue != $compareValue,
            'gt' => $fieldValue > $compareValue,
            'gte' => $fieldValue >= $compareValue,
            'lt' => $fieldValue < $compareValue,
            'lte' => $fieldValue <= $compareValue,
            'contains' => is_string($fieldValue) && str_contains($fieldValue, (string) $compareValue),
            'exists' => $fieldValue !== null,
            default => false,
        };

        return array_merge($input, [
            '_branch' => $result ? 'true' : 'false',
            '_condition_result' => $result,
        ]);
    }
}
