<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\PersonalChat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Краткое представление диалога для списка чатов текущего пользователя.
 *
 * @mixin PersonalChat
 */
class PersonalChatShortResource extends JsonResource
{
    public function __construct(mixed $resource, private readonly User $currentUser)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $otherUser = $this->user_first_id !== $this->currentUser->id
            ? $this->userFirst
            : $this->userSecond;

        $lastMessage = $this->messages->last();
        $unreadCount = $this->messages
            ->filter(fn ($msg): bool => ! $msg->is_read && $msg->user_from_id !== $this->currentUser->id)
            ->count();

        return [
            'id' => $this->id,
            'userFrom' => (new UserShortResource($otherUser))->resolve($request),
            'message' => $lastMessage !== null ? mb_substr($lastMessage->text, 0, 100) : null,
            'createdAt' => $lastMessage?->created_at?->toIso8601String(),
            'unreadMessages' => $unreadCount,
        ];
    }
}
