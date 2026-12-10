<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use App\Enums\CommunityTheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCommunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:128'],
            'themes' => ['sometimes', 'nullable', 'array'],
            'themes.*' => [Rule::enum(CommunityTheme::class)],
            'tags' => ['sometimes', 'nullable', 'array'],
            'tags.*' => ['string', 'max:64'],
            'description' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
