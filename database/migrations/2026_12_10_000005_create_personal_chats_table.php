<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_chats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_first_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_second_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['user_first_id', 'user_second_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_chats');
    }
};
