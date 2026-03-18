<?php

namespace App\Models;

use App\Enums\WorkflowState;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Workflow extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'state',
        'webhook_token',
        'cron_expression',
        'settings',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'state' => WorkflowState::class,
            'settings' => 'array',
            'last_run_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Workflow $workflow) {
            if (! $workflow->webhook_token) {
                $workflow->webhook_token = Str::random(64);
            }
        });
    }

    // Relationships

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function nodes(): HasMany
    {
        return $this->hasMany(WorkflowNode::class)->orderBy('sort_order');
    }

    public function edges(): HasMany
    {
        return $this->hasMany(WorkflowEdge::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(WorkflowRun::class)->latest();
    }

    // Scopes

    public function scopeActive($query)
    {
        return $query->where('state', WorkflowState::Active);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Business logic

    public function transitionTo(WorkflowState $newState): void
    {
        if (! $this->state->canTransitionTo($newState)) {
            throw new \DomainException(
                "Cannot transition workflow from {$this->state->value} to {$newState->value}"
            );
        }

        $this->update(['state' => $newState]);
    }

    public function getTriggerNode(): ?WorkflowNode
    {
        return $this->nodes()->where('type', 'trigger')->first();
    }
}
