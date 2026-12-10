<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Community;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Полное представление сообщества со списком постов.
 *
 * @mixin Community
 */
class CommunityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $short = (new CommunityShortResource($this->resource))->resolve($request);
        $posts = $this->relationLoaded('posts') ? $this->posts : collect();

        $short['posts'] = $posts->map(function (Post $post) use ($request): array {
            $post->setRelation('community', $this->resource);

            return (new PostResource($post))->resolve($request);
        })->values()->all();

        return $short;
    }
}
