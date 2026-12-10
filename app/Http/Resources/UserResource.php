<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Полное представление пользователя.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function __construct(mixed $resource, private readonly ?bool $isSubscribed = null)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'username' => $this->username,
            'avatarUrl' => $this->avatar_url,
            'subscribersAmount' => (int) ($this->subscribers_count ?? 0),
            'firstName' => $this->first_name ?? '',
            'lastName' => $this->last_name ?? '',
            'isActive' => (bool) $this->is_active,
            'stack' => $this->stack ?? [],
            'city' => $this->city ?? '',
            'description' => $this->description ?? '',
        ];

        if ($this->isSubscribed !== null) {
            $data['isSubscribed'] = $this->isSubscribed;
        }

        return $data;
    }
}
