<?php

namespace App\Http\Requests;

use App\Support\LeadOptions;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    /** Map server field names back to the input ids on the page. */
    private const FIELD_IDS = ['name' => 'nm', 'company' => 'co', 'email' => 'em', 'phone' => 'ph'];   // the redesigned form uses the same ids

    public function authorize(): bool
    {
        return true; // public form; abuse is handled by throttling, honeypot and timing
    }

    protected function prepareForValidation(): void
    {
        $trim = fn ($v) => is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v)) : $v;

        $this->merge([
            'name' => $trim($this->input('name')),
            'company' => $trim($this->input('company')) ?: null,
            'email' => $trim($this->input('email')) ?: null,
            'phone' => PhoneNormalizer::normalize(is_string($this->input('phone')) ? $this->input('phone') : null),
            'source' => in_array($this->input('source'), LeadOptions::SOURCES, true) ? $this->input('source') : 'other',
        ]);
    }

    public function rules(): array
    {
        $opt = ['nullable', 'string'];

        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            // The redesigned form sends "start" and no company, email or city; the earlier form sends those three.
            'company' => ['required_without:start', 'nullable', 'string', 'min:2', 'max:100'],
            'email' => ['required_without:start', 'nullable', 'string', 'max:120', 'email:rfc'],
            'phone' => ['required', 'string', 'regex:/^\+\d{8,15}$/'],
            'hasCo' => ['required', Rule::in(array_keys(LeadOptions::YES_NO))],
            'sub' => ['required', Rule::in(array_keys(LeadOptions::YES_NO))],
            'city' => ['required_without:start', 'nullable', Rule::in(array_keys(LeadOptions::CITIES))],
            'act' => ['required', Rule::in(array_keys(LeadOptions::ACTIVITIES))],
            'start' => ['required_without:company', 'nullable', Rule::in(array_keys(LeadOptions::STARTS))],
            'showName' => ['nullable', 'boolean'],

            'clientId' => ['nullable', 'uuid'],
            'site' => ['nullable', 'string', 'max:200'],
            'fillMs' => ['required', 'integer', 'min:0'],
            'lang' => ['nullable', Rule::in(['ar', 'en'])],
            'source' => ['required', Rule::in(LeadOptions::SOURCES)],
            'device' => ['nullable', Rule::in(['mobile', 'desktop'])],
            'utm_source' => [...$opt, 'max:100'],
            'utm_medium' => [...$opt, 'max:100'],
            'utm_campaign' => [...$opt, 'max:150'],
            'utm_content' => [...$opt, 'max:150'],
            'utm_term' => [...$opt, 'max:150'],
            'clickId' => [...$opt, 'max:300'],
            // Meta's own browser ids (cookies _fbp / _fbc), only in Meta's format
            'fbp' => [...$opt, 'max:100', 'regex:/^fb\.\d\.\d{10,13}\.\d{5,25}$/'],
            'fbc' => [...$opt, 'max:400', 'regex:/^fb\.\d\.\d{10,13}\.[A-Za-z0-9_\-.]{10,380}$/'],
            'page' => [...$opt, 'max:500'],
            'referrer' => [...$opt, 'max:500'],
            'ua' => [...$opt, 'max:1000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $fields = collect($validator->errors()->keys())
            ->map(fn ($k) => self::FIELD_IDS[$k] ?? $k)
            ->values();

        throw new HttpResponseException(response()->json([
            'ok' => false,
            'error' => 'invalid',
            'fields' => $fields,
        ], 422));
    }
}
