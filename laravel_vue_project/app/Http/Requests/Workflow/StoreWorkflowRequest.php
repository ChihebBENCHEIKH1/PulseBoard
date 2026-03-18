<?php

namespace App\Http\Requests\Workflow;

use App\Enums\WorkflowState;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'cron_expression' => ['nullable', 'string', 'max:100'],
            'settings' => ['nullable', 'array'],
        ];
    }
}
