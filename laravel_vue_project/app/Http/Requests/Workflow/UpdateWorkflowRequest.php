<?php

namespace App\Http\Requests\Workflow;

use App\Enums\WorkflowState;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'state' => ['sometimes', 'string', Rule::enum(WorkflowState::class)],
            'cron_expression' => ['nullable', 'string', 'max:100'],
            'settings' => ['nullable', 'array'],
        ];
    }
}
