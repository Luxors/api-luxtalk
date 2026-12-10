<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Представление сообщения в личном чате.
 *
 * @mixin Message
 */
class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'userFromId' => $this->user_from_id,
            'personalChatId' => $this->personal_chat_id,
            'text' => $this->text,
            'createdAt' => $this->created_at?->toIso8601String(),
            'isRead' => (bool) $this->is_read,
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
