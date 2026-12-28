<?php

namespace App\Http\Requests\App;

use App\Models\SupportTicket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $url = $this->input('url');

        // People type "shop.example" as often as the full address.
        if (is_string($url) && $url !== '' && ! str_contains($url, '://')) {
            $this->merge(['url' => 'https://' . $url]);
        }
    }

    public function rules(): array
    {
        return [
            'topic'   => ['required', 'string', Rule::in(array_keys(SupportTicket::TOPICS))],
            'url'     => ['nullable', 'required_if:topic,blocked', 'string', 'url:http,https', 'max:2048'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'url.required_if' => 'Please paste the short link or website that is blocked.',
            'url.url'         => 'Please enter a full address, such as https://shop.example.',
        ];
    }
}
