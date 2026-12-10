<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Message;
use App\Models\PersonalChat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Полное представление личного чата с историей сообщений.
 *
 * @mixin PersonalChat
 */
class PersonalChatResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $messages = $this->relationLoaded('messages') ? $this->messages : collect();

        return [
            'id' => $this->id,
            'userFirst' => (new UserShortResource($this->userFirst))->resolve($request),
            'userSecond' => (new UserShortResource($this->userSecond))->resolve($request),
            'messages' => $messages
                ->map(fn (Message $message): array => (new MessageResource($message))->resolve($request))
                ->values()
                ->all(),
        ];
    }
}
