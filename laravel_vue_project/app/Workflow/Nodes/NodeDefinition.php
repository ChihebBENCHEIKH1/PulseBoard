<?php

namespace App\Workflow\Nodes;

abstract class NodeDefinition
{
    abstract public function name(): string;

    abstract public function type(): string;

    abstract public function description(): string;

    abstract public function icon(): string;

    abstract public function color(): string;

    abstract public function configSchema(): array;

    abstract public function execute(array $config, array $input): array;

    public function describe(): array
    {
        return [
            'class' => static::class,
            'name' => $this->name(),
            'type' => $this->type(),
            'description' => $this->description(),
            'icon' => $this->icon(),
            'color' => $this->color(),
            'config_schema' => $this->configSchema(),
        ];
    }
}
