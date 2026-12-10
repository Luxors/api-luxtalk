<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Краткое представление пользователя (описание ограничено 150 символами).
 *
 * @mixin User
 */
class UserShortResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $description = (string) ($this->description ?? '');

        return [
            'id' => $this->id,
            'username' => $this->username,
            'avatarUrl' => $this->avatar_url,
            'subscribersAmount' => (int) ($this->subscribers_count ?? 0),
            'firstName' => $this->first_name ?? '',
            'lastName' => $this->last_name ?? '',
            'isActive' => (bool) $this->is_active,
            'stack' => $this->stack ?? [],
            'city' => $this->city ?? '',
            'description' => $description !== '' ? mb_substr($description, 0, 150) : '',
        ];
    }
}
