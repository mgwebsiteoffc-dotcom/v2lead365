<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:255', 'min:2'],
            'industry' => ['required', 'string', Rule::in(array_keys(config('leadflow.industries')))],
            'team_size' => ['required', 'string', Rule::in(['solo', '2-5', '5-10', '10+'])],
            'city' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255', 'min:2'],
            'email' => ['nullable', 'email', 'max:255'],
        ];
    }
}