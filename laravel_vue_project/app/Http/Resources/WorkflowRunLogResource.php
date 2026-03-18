<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkflowRunLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'node_key' => $this->node_key,
            'status' => $this->status->value,
            'input' => $this->input,
            'output' => $this->output,
            'error_message' => $this->error_message,
            'duration_ms' => $this->duration_ms,
            'started_at' => $this->started_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
        ];
    }
}
