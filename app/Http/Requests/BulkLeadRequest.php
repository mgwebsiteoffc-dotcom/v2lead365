<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lead_ids' => ['required', 'array', 'min:1'],
            'lead_ids.*' => ['integer', 'exists:leads,id'],
            'action' => ['required', 'string', 'in:delete,assign,move_stage,archive,update_priority'],
            'pipeline_stage_id' => ['required_if:action,move_stage', 'nullable', 'exists:pipeline_stages,id'],
            'assigned_to' => ['required_if:action,assign', 'nullable', 'exists:users,id'],
            'priority' => ['required_if:action,update_priority', 'nullable', 'in:hot,warm,cold,normal'],
        ];
    }
}