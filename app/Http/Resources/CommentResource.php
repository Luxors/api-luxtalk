<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Представление комментария (с дочерними комментариями при их загрузке).
 *
 * @mixin Comment
 */
class CommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'text' => $this->text,
            'author' => (new UserShortResource($this->author))->resolve($request),
            'postId' => $this->post_id,
            'commentId' => $this->comment_id,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];

        if ($this->relationLoaded('comments')) {
            $data['comments'] = $this->comments
                ->map(fn (Comment $child): array => (new self($child))->resolve($request))
                ->values()
                ->all();
        }

        return $data;
    }
}
