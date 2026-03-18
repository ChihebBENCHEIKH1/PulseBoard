<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkflowEdgeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'source_node_key' => $this->source_node_key,
            'target_node_key' => $this->target_node_key,
            'source_handle' => $this->source_handle,
            'condition_branch' => $this->condition_branch,
        ];
    }
}
