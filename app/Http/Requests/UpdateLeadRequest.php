<?php

namespace App\Http\Requests;

use App\Support\LeadOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-leads') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', Rule::in(array_keys(LeadOptions::STATUSES))],
            'rep_id' => ['sometimes', 'nullable', 'integer', Rule::exists('reps', 'id')],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'show_in_feed' => ['sometimes', 'required', 'boolean'],
        ];
    }
}
