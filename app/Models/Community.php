<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Модель сообщества.
 */
#[Fillable([
    'admin_id',
    'name',
    'themes',
    'tags',
    'banner_url',
    'avatar_url',
    'description',
])]
class Community extends Model
{
    protected $attributes = [
        'themes' => '[]',
        'tags' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'themes' => 'array',
            'tags' => 'array',
        ];
    }

    /**
     * Жадная загрузка администратора, счётчика подписчиков и статуса подписки.
     */
    #[Scope]
    protected function withShortRelations(Builder $query, int $currentUserId): Builder
    {
        return $query
            ->withCount('subscribers')
            ->withExists(['subscribers as is_joined' => fn ($q) => $q->where('user_id', $currentUserId)])
            ->with(['admin' => fn ($q) => $q->withCount('subscribers')]);
    }

    /**
     * Вычисляет флаг участия пользователя с учётом роли администратора.
     */
    public function resolveJoinedFlag(int $currentUserId): self
    {
        $this->setAttribute(
            'is_joined',
            $this->admin_id === $currentUserId || (bool) ($this->is_joined_pivot ?? false)
        );

        return $this;
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'community_id')->orderByDesc('id');
    }

    public function subscribers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_user')->withTimestamps();
    }
}
