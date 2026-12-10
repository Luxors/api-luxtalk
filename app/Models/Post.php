<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Модель публикации (поста).
 */
#[Fillable([
    'author_id',
    'community_id',
    'title',
    'content',
    'images',
])]
class Post extends Model
{
    protected $attributes = [
        'title' => '',
        'images' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
        ];
    }

    /**
     * Жадная загрузка всех связей поста без N+1.
     */
    #[Scope]
    protected function withFeedRelations(Builder $query, int $currentUserId): Builder
    {
        return $query->with([
            'author' => fn ($q) => $q->withCount('subscribers'),
            'community' => fn ($q) => $q
                ->withCount('subscribers')
                ->withExists(['subscribers as is_joined' => fn ($sq) => $sq->where('user_id', $currentUserId)])
                ->with(['admin' => fn ($aq) => $aq->withCount('subscribers')]),
            'likes',
            'comments' => fn ($q) => $q->with([
                'author' => fn ($aq) => $aq->withCount('subscribers'),
                'comments' => fn ($cq) => $cq->with([
                    'author' => fn ($aq) => $aq->withCount('subscribers'),
                ]),
            ]),
        ]);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class, 'community_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'post_id')->orderBy('id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class, 'post_id');
    }
}
