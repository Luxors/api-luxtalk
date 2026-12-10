<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $mapped = [];

        if ($this->hasAny(['firstName', 'first_name'])) {
            $mapped['first_name'] = $this->input('firstName', $this->input('first_name'));
        }
        if ($this->hasAny(['lastName', 'last_name'])) {
            $mapped['last_name'] = $this->input('lastName', $this->input('last_name'));
        }

        if ($mapped !== []) {
            $this->merge($mapped);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'stack' => ['sometimes', 'nullable', 'array'],
            'stack.*' => ['string', 'max:100'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
