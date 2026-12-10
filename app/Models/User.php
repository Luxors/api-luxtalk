<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Модель пользователя социальной сети.
 */
#[Fillable([
    'id',
    'first_name',
    'last_name',
    'username',
    'avatar_url',
    'stack',
    'city',
    'description',
    'registered_at',
    'password',
    'is_active',
])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    use HasFactory;

    protected $attributes = [
        'stack' => '[]',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'stack' => 'array',
            'is_active' => 'boolean',
            'registered_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Фильтрация только активных пользователей.
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Пользователи, на которых подписан текущий пользователь.
     */
    public function subscriptions(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'user_subscriptions',
            'subscriber_id',
            'subscribed_to_id'
        )->withTimestamps();
    }

    /**
     * Подписчики текущего пользователя.
     */
    public function subscribers(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'user_subscriptions',
            'subscribed_to_id',
            'subscriber_id'
        )->withTimestamps();
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'author_id');
    }

    public function communities(): HasMany
    {
        return $this->hasMany(Community::class, 'admin_id');
    }

    public function joinedCommunities(): BelongsToMany
    {
        return $this->belongsToMany(Community::class, 'community_user')->withTimestamps();
    }
}
