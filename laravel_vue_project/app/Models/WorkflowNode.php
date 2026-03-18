<?php

namespace App\Models;

use App\Enums\NodeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowNode extends Model
{
    use HasFactory;

    protected $fillable = [
        'workflow_id',
        'node_key',
        'type',
        'definition_class',
        'label',
        'config',
        'position',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => NodeType::class,
            'config' => 'array',
            'position' => 'array',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function getOutgoingEdges()
    {
        return $this->workflow->edges()->where('source_node_key', $this->node_key)->get();
    }
}
