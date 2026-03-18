<?php

namespace App\Workflow\Nodes\Actions;

use App\Workflow\Nodes\NodeDefinition;

class TransformDataAction extends NodeDefinition
{
    public function name(): string { return 'Transform Data'; }
    public function type(): string { return 'transformer'; }
    public function description(): string { return 'Map, filter, and reshape data between nodes.'; }
    public function icon(): string { return 'shuffle'; }
    public function color(): string { return '#06b6d4'; }

    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'mapping' => [
                    'type' => 'object',
                    'description' => 'Key-value mapping where values are dot-notation paths into input',
                    'additionalProperties' => ['type' => 'string'],
                ],
            ],
            'required' => ['mapping'],
        ];
    }

    public function execute(array $config, array $input): array
    {
        $mapping = $config['mapping'] ?? [];
        $output = [];

        foreach ($mapping as $outputKey => $inputPath) {
            $output[$outputKey] = data_get($input, $inputPath);
        }

        return $output;
    }
}
