<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreShortLinkRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'destination_url' => ['required', 'string', 'max:2048', 'url'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'custom_code' => ['nullable', 'string', 'size:8', 'regex:/^[A-Za-z0-9]{8}$/D', 'unique:short_links,code'],
        ];
    }
}
