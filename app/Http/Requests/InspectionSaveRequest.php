<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InspectionSaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'complete' => 'required|boolean',
            'notes' => 'nullable|string|max:4000',
            'r' => 'required|array',
            'r.*.result' => ['nullable', Rule::in(['pass', 'fail', 'na'])],
            'r.*.note' => 'nullable|string|max:5000',
            'evidence' => 'sometimes|array',
            'evidence.*' => 'sometimes|file|mimes:jpg,jpeg,png,webp|max:10240',
        ];
    }

    public function messages(): array
    {
        return [
            'complete.required' => 'Complete flag is required.',
            'r.required' => 'Inspection responses are required.',
            'r.*.result.in' => 'Result must be Pass, Fail, or N/A.',
            'evidence.*.mimes' => 'Evidence must be a JPG, PNG, or WebP image.',
            'evidence.*.max' => 'Evidence image must be under 10 MB.',
        ];
    }
}
