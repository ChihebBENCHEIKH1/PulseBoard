<?php

namespace App\Models;

use App\Enums\ExecutionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'workflow_id',
        'status',
        'trigger_data',
        'context',
        'error_message',
        'started_at',
        'completed_at',
        'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'status' => ExecutionStatus::class,
            'trigger_data' => 'array',
            'context' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(WorkflowRunLog::class)->orderBy('started_at');
    }

    public function markRunning(): void
    {
        $this->update([
            'status' => ExecutionStatus::Running,
            'started_at' => now(),
        ]);
    }

    public function markSuccess(): void
    {
        $this->update([
            'status' => ExecutionStatus::Success,
            'completed_at' => now(),
            'duration_ms' => $this->started_at?->diffInMilliseconds(now()),
        ]);
    }

    public function markFailed(string $error): void
    {
        $this->update([
            'status' => ExecutionStatus::Failed,
            'error_message' => $error,
            'completed_at' => now(),
            'duration_ms' => $this->started_at?->diffInMilliseconds(now()),
        ]);
    }
}
