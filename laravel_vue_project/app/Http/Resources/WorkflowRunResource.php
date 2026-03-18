<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkflowRunResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workflow_id' => $this->workflow_id,
            'status' => $this->status->value,
            'trigger_data' => $this->trigger_data,
            'error_message' => $this->error_message,
            'duration_ms' => $this->duration_ms,
            'started_at' => $this->started_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'logs' => WorkflowRunLogResource::collection($this->whenLoaded('logs')),
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
