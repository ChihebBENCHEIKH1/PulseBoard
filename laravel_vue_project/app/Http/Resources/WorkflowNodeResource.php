<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkflowNodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'node_key' => $this->node_key,
            'type' => $this->type->value,
            'definition_class' => $this->definition_class,
            'label' => $this->label,
            'config' => $this->config,
            'position' => $this->position,
            'sort_order' => $this->sort_order,
        ];
    }
}
