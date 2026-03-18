<?php

namespace App\Enums;

enum WorkflowState: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Paused = 'paused';
    case Archived = 'archived';

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Draft => in_array($target, [self::Active, self::Archived]),
            self::Active => in_array($target, [self::Paused, self::Archived]),
            self::Paused => in_array($target, [self::Active, self::Archived]),
            self::Archived => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Active => 'Active',
            self::Paused => 'Paused',
            self::Archived => 'Archived',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Active => 'green',
            self::Paused => 'yellow',
            self::Archived => 'red',
        };
    }
}
