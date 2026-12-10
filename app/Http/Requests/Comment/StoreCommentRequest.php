<?php

declare(strict_types=1);

namespace App\Http\Requests\Comment;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawCommentId = $this->input('commentId', $this->input('comment_id'));
        if ($rawCommentId === 0 || $rawCommentId === '0' || $rawCommentId === '') {
            $rawCommentId = null;
        }

        $this->merge([
            'post_id' => $this->input('postId', $this->input('post_id')),
            'comment_id' => $rawCommentId,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:255'],
            'post_id' => ['required', 'integer', 'exists:posts,id'],
            'comment_id' => ['nullable', 'integer', 'exists:comments,id'],
        ];
    }
}
