<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_from_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('personal_chat_id')->constrained('personal_chats')->cascadeOnDelete();
            $table->text('text');
            $table->boolean('is_read')->default(false)->index();
            $table->timestamps();

            $table->index(['personal_chat_id', 'is_read']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
