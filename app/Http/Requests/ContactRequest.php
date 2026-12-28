<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    public const TOPICS = [
        'question' => 'Question about the product',
        'account'  => 'Help with my account',
        'abuse'    => 'Report a harmful link',
        'privacy'  => 'Privacy or data request',
        'other'    => 'Something else',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'    => ['required', 'string', 'max:100'],
            'email'   => ['required', 'string', 'email', 'max:255'],
            'topic'   => ['required', 'string', Rule::in(array_keys(self::TOPICS))],
            'link'    => ['nullable', 'required_if:topic,abuse', 'string', 'max:2048'],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'link.required_if' => 'Please paste the short link you want to report.',
        ];
    }
}
