<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatAndMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_personal_chat_messages_unread_count_and_bot_echo(): void
    {
        $bot = User::factory()->create(['id' => 123, 'username' => 'dimonshev']);
        $user = User::factory()->create(['id' => 888001, 'username' => 'chat_user']);

        $userHeaders = $this->authHeadersFor($user);

        // Создаём чат с ботом (id 123)
        $chatResp = $this->postJson("/api/luxtalk/chat/{$bot->id}", [], $userHeaders);
        $chatResp->assertStatus(200)
            ->assertJsonPath('userFirst.id', 123)
            ->assertJsonPath('userSecond.id', 888001);

        $chatId = $chatResp->json('id');

        // Отправляем сообщение через REST — бот должен эхо-ответить
        $msgResp = $this->postJson("/api/luxtalk/message/send/{$chatId}?message=" . urlencode('Привет!'), [], $userHeaders);
        $msgResp->assertStatus(201)
            ->assertJsonPath('text', 'Привет!');

        $messageId = $msgResp->json('id');

        // В списке чатов должно быть 1 непрочитанное (ответ бота)
        $this->getJson('/api/luxtalk/chat/get_my_chats', $userHeaders)
            ->assertStatus(200)
            ->assertJsonPath('0.unreadMessages', 1)
            ->assertJsonPath('0.message', 'Привет!');

        // Открываем чат — сообщения собеседника помечаются прочитанными
        $this->getJson("/api/luxtalk/chat/{$chatId}", $userHeaders)
            ->assertStatus(200)
            ->assertJsonCount(2, 'messages');

        $this->getJson('/api/luxtalk/chat/get_my_chats', $userHeaders)
            ->assertStatus(200)
            ->assertJsonPath('0.unreadMessages', 0);

        // Редактирование и удаление своего сообщения
        $this->patchJson("/api/luxtalk/message/{$messageId}?text=" . urlencode('Привет, обновлённый!'), [], $userHeaders)
            ->assertStatus(202)
            ->assertJsonPath('text', 'Привет, обновлённый!');

        $this->deleteJson("/api/luxtalk/message/{$messageId}", [], $userHeaders)
            ->assertStatus(204);
    }
}
