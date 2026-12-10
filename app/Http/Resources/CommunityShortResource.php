<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Community;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Краткое представление сообщества.
 *
 * @mixin Community
 */
class CommunityShortResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'admin' => (new UserShortResource($this->admin))->resolve($request),
            'name' => $this->name,
            'themes' => $this->themes ?? [],
            'tags' => $this->tags ?? [],
            'bannerUrl' => $this->banner_url,
            'avatarUrl' => $this->avatar_url,
            'description' => $this->description,
            'subscribersAmount' => (int) ($this->subscribers_count ?? 0),
            'createdAt' => $this->created_at?->toIso8601String(),
            'isJoined' => ($request->user()?->id === $this->admin_id) || (bool) ($this->is_joined ?? false),
        ];
    }
}
