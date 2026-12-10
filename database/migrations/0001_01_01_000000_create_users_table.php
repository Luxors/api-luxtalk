<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 200)->nullable();
            $table->string('last_name', 200)->nullable();
            $table->string('username', 320)->unique();
            $table->string('avatar_url', 1024)->nullable();
            $table->json('stack')->default('[]');
            $table->string('city', 100)->nullable();
            $table->string('description', 1000)->nullable();
            $table->timestamp('registered_at')->useCurrent();
            $table->string('password', 1024);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('user_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subscribed_to_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['subscriber_id', 'subscribed_to_id']);
            $table->index('subscribed_to_id');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('user_subscriptions');
        Schema::dropIfExists('users');
    }
};
