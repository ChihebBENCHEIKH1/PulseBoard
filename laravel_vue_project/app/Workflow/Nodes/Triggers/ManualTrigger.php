<?php

namespace App\Workflow\Nodes\Triggers;

use App\Workflow\Nodes\NodeDefinition;

class ManualTrigger extends NodeDefinition
{
    public function name(): string { return 'Manual'; }
    public function type(): string { return 'trigger'; }
    public function description(): string { return 'Triggered manually via the dashboard.'; }
    public function icon(): string { return 'play'; }
    public function color(): string { return '#8b5cf6'; }

    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'input_schema' => ['type' => 'object', 'description' => 'Expected manual input fields'],
            ],
        ];
    }

    public function execute(array $config, array $input): array
    {
        return array_merge($input, ['_triggered_at' => now()->toISOString()]);
    }
}
