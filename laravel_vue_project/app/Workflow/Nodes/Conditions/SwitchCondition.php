<?php

namespace App\Workflow\Nodes\Conditions;

use App\Workflow\Nodes\NodeDefinition;

class SwitchCondition extends NodeDefinition
{
    public function name(): string { return 'Switch'; }
    public function type(): string { return 'condition'; }
    public function description(): string { return 'Route to different branches based on a value.'; }
    public function icon(): string { return 'list'; }
    public function color(): string { return '#10b981'; }

    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'field' => ['type' => 'string', 'description' => 'Dot-notation path to the value'],
                'cases' => [
                    'type' => 'object',
                    'description' => 'Map of value → branch name',
                    'additionalProperties' => ['type' => 'string'],
                ],
                'default_branch' => ['type' => 'string', 'default' => 'default'],
            ],
            'required' => ['field', 'cases'],
        ];
    }

    public function execute(array $config, array $input): array
    {
        $fieldValue = (string) data_get($input, $config['field']);
        $cases = $config['cases'] ?? [];
        $defaultBranch = $config['default_branch'] ?? 'default';

        $branch = $cases[$fieldValue] ?? $defaultBranch;

        return array_merge($input, [
            '_branch' => $branch,
            '_switch_value' => $fieldValue,
        ]);
    }
}
