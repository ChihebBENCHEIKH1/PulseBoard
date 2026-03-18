<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkflowResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'state' => $this->state->value,
            'state_label' => $this->state->label(),
            'state_color' => $this->state->color(),
            'webhook_token' => $this->webhook_token,
            'webhook_url' => $this->webhook_token
                ? url("/api/webhooks/{$this->id}/{$this->webhook_token}")
                : null,
            'cron_expression' => $this->cron_expression,
            'settings' => $this->settings,
            'version' => $this->version,
            'last_run_at' => $this->last_run_at?->toISOString(),
            'nodes' => WorkflowNodeResource::collection($this->whenLoaded('nodes')),
            'edges' => WorkflowEdgeResource::collection($this->whenLoaded('edges')),
            'runs_count' => $this->whenCounted('runs'),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
