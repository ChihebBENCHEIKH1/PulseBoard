<?php

namespace App\Workflow\Nodes\Triggers;

use App\Workflow\Nodes\NodeDefinition;

class WebhookTrigger extends NodeDefinition
{
    public function name(): string { return 'Webhook'; }
    public function type(): string { return 'trigger'; }
    public function description(): string { return 'Triggered by an incoming HTTP webhook request.'; }
    public function icon(): string { return 'webhook'; }
    public function color(): string { return '#8b5cf6'; }

    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'method' => ['type' => 'string', 'enum' => ['POST', 'GET', 'PUT'], 'default' => 'POST'],
                'secret' => ['type' => 'string', 'description' => 'HMAC secret for signature verification'],
            ],
        ];
    }

    public function execute(array $config, array $input): array
    {
        return array_merge($input, ['_triggered_at' => now()->toISOString()]);
    }
}
