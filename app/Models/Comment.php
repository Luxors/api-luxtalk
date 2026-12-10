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
 * Модель комментария к посту.
 */
#[Fillable([
    'text',
    'author_id',
    'post_id',
    'comment_id',
])]
class Comment extends Model
{
    /**
     * Жадная загрузка автора и дочерних ответов.
     */
    #[Scope]
    protected function withFullRelations(Builder $query): Builder
    {
        return $query->with([
            'author' => fn ($q) => $q->withCount('subscribers'),
            'comments' => fn ($q) => $q->with([
                'author' => fn ($aq) => $aq->withCount('subscribers'),
            ]),
        ]);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'comment_id');
    }

    /**
     * Дочерние ответы на комментарий.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(self::class, 'comment_id')->orderBy('id');
    }
}
