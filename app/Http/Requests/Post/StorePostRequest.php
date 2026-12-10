<?php

declare(strict_types=1);

namespace App\Http\Requests\Post;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawCommunityId = $this->input('communityId', $this->input('community_id'));
        if ($rawCommunityId === 0 || $rawCommunityId === '0' || $rawCommunityId === '') {
            $rawCommunityId = null;
        }

        $this->merge([
            'community_id' => $rawCommunityId,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'community_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
