<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Представление публикации (поста).
 *
 * @mixin Post
 */
class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $authorPayload = $this->community_id !== null && $this->relationLoaded('community') && $this->community !== null
            ? (new CommunityShortResource($this->community))->resolve($request)
            : (new UserShortResource($this->author))->resolve($request);

        $likes = $this->relationLoaded('likes') ? $this->likes : collect();
        $comments = $this->relationLoaded('comments') ? $this->comments : collect();

        return [
            'id' => $this->id,
            'title' => $this->title ?? '',
            'communityId' => $this->community_id,
            'content' => $this->content ?? '',
            'author' => $authorPayload,
            'images' => $this->images ?? [],
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
            'likes' => $likes->count(),
            'likesUsers' => $likes->pluck('user_id')->values()->all(),
            'comments' => $comments
                ->map(fn (Comment $comment): array => (new CommentResource($comment))->resolve($request))
                ->values()
                ->all(),
        ];
    }
}
