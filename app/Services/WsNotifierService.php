<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * Клиент уведомлений для локального WebSocket-сервера (Workerman) при событиях из REST API.
 */
class WsNotifierService
{
    public function notifyNewMessage(int $recipientUserId, int $chatId, int $messageId, string $text, int $authorId, string $createdAt): void
    {
        $this->dispatch([
            'event' => 'message',
            'recipient_user_id' => $recipientUserId,
            'payload' => [
                'status' => 'success',
                'action' => 'message',
                'data' => [
                    'id' => $messageId,
                    'message' => $text,
                    'chat_id' => $chatId,
                    'created_at' => $createdAt,
                    'author' => $authorId,
                ],
            ],
        ]);
    }

    public function notifyUnreadCount(int $userId): void
    {
        $this->dispatch([
            'event' => 'unread',
            'user_id' => $userId,
        ]);
    }

    /**
     * Отправляет JSON-сообщение во внутренний TCP-сокет WebSocket-сервера.
     * Если WS-сервер не запущен, сбой игнорируется, чтобы REST API продолжал работать автономно.
     *
     * @param array<string, mixed> $payload
     */
    private function dispatch(array $payload): void
    {
        $host = (string) config('api.ws.internal_host', '127.0.0.1');
        $port = (int) config('api.ws.internal_port', 8081);

        try {
            $socket = @stream_socket_client(
                sprintf('tcp://%s:%d', $host, $port),
                $errno,
                $errstr,
                0.2,
            );

            if ($socket === false) {
                return;
            }

            stream_set_timeout($socket, 0, 200000);
            fwrite($socket, json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n");
            fclose($socket);
        } catch (Throwable) {
            // Игнорируем ошибку, если WebSocket-процесс не запущен.
        }
    }
}
