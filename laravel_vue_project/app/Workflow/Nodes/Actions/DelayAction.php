<?php

namespace App\Workflow\Nodes\Actions;

use App\Workflow\Nodes\NodeDefinition;

class DelayAction extends NodeDefinition
{
    public function name(): string { return 'Delay'; }
    public function type(): string { return 'delay'; }
    public function description(): string { return 'Wait for a specified duration before continuing.'; }
    public function icon(): string { return 'clock'; }
    public function color(): string { return '#f59e0b'; }

    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'seconds' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 86400],
            ],
            'required' => ['seconds'],
        ];
    }

    public function execute(array $config, array $input): array
    {
        sleep($config['seconds'] ?? 1);

        return array_merge($input, [
            '_delayed_seconds' => $config['seconds'] ?? 1,
            '_resumed_at' => now()->toISOString(),
        ]);
    }
}
