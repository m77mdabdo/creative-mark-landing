<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-leads') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [$this->isMethod('post') ? 'required' : 'sometimes', 'string', 'min:2', 'max:80'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
