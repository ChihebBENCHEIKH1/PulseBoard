<?php

namespace App\Workflow\Nodes\Triggers;

use App\Workflow\Nodes\NodeDefinition;

class ScheduleTrigger extends NodeDefinition
{
    public function name(): string { return 'Schedule'; }
    public function type(): string { return 'trigger'; }
    public function description(): string { return 'Triggered on a cron schedule.'; }
    public function icon(): string { return 'clock'; }
    public function color(): string { return '#8b5cf6'; }

    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'cron' => ['type' => 'string', 'description' => 'Cron expression (e.g., */5 * * * *)'],
                'timezone' => ['type' => 'string', 'default' => 'UTC'],
            ],
            'required' => ['cron'],
        ];
    }

    public function execute(array $config, array $input): array
    {
        return [
            'triggered_at' => now()->toISOString(),
            'cron' => $config['cron'] ?? null,
            'timezone' => $config['timezone'] ?? 'UTC',
        ];
    }
}
