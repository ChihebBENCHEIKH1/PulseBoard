<?php

namespace App\Services;

use App\Workflow\Nodes\NodeDefinition;

class NodeRegistry
{
    /** @var array<string, class-string<NodeDefinition>> */
    private array $definitions = [];

    public function register(string $class): void
    {
        if (! is_subclass_of($class, NodeDefinition::class)) {
            throw new \InvalidArgumentException("{$class} must extend NodeDefinition");
        }

        $this->definitions[$class] = $class;
    }

    public function resolve(string $class): NodeDefinition
    {
        if (! isset($this->definitions[$class])) {
            throw new \RuntimeException("Node definition [{$class}] is not registered.");
        }

        return app($class);
    }

    /** @return array<string, class-string<NodeDefinition>> */
    public function all(): array
    {
        return $this->definitions;
    }

    public function catalog(): array
    {
        return collect($this->definitions)
            ->map(fn (string $class) => app($class)->describe())
            ->values()
            ->all();
    }
}
