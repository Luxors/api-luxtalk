<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Модель личного диалога между двумя пользователями.
 */
#[Fillable([
    'user_first_id',
    'user_second_id',
])]
class PersonalChat extends Model
{
    public function userFirst(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_first_id');
    }

    public function userSecond(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_second_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'personal_chat_id')->orderBy('created_at')->orderBy('id');
    }
}
