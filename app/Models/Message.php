<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Модель сообщения в личном чате.
 */
#[Fillable([
    'user_from_id',
    'personal_chat_id',
    'text',
    'is_read',
])]
class Message extends Model
{
    protected $attributes = [
        'is_read' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_from_id');
    }

    public function personalChat(): BelongsTo
    {
        return $this->belongsTo(PersonalChat::class, 'personal_chat_id');
    }
}
