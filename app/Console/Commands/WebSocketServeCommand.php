<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Exceptions\InvalidTokenException;
use App\Models\Message;
use App\Models\PersonalChat;
use App\Services\JwtService;
use Illuminate\Console\Command;
use Throwable;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request as WsRequest;
use Workerman\Worker;

/**
 * Запуск WebSocket-сервера для личных чатов (/api/luxtalk/chat/ws) на базе Workerman.
 */
class WebSocketServeCommand extends Command
{
    protected $signature = 'ws:serve
        {--host= : Хост для прослушивания}
        {--port= : Порт WebSocket-сервера}
        {--daemon : Запуск в фоновом режиме (Linux)}';

    protected $description = 'Запуск WebSocket-сервера для чатов и уведомлений (/api/luxtalk/chat/ws)';

    /** @var array<int, TcpConnection> */
    private array $userConnections = [];

    /** @var array<int, list<int>> */
    private array $rateLimitBuckets = [];

    public function handle(JwtService $jwtService): int
    {
        $host = (string) ($this->option('host') ?: config('api.ws.host', '0.0.0.0'));
        $port = (int) ($this->option('port') ?: config('api.ws.port', 8080));

        // Подменяем argv для корректной инициализации Workerman из Artisan на Windows и Linux.
        $argv = ['artisan', 'start'];
        if ($this->option('daemon') && DIRECTORY_SEPARATOR === '/') {
            $argv[] = '-d';
        }
        $_SERVER['argv'] = $argv;
        $GLOBALS['argv'] = $argv;

        Worker::$pidFile = storage_path('framework/workerman.pid');
        Worker::$logFile = storage_path('logs/workerman.log');

        $worker = new Worker("websocket://{$host}:{$port}");
        $worker->name = 'ChatWebSocketServer';
        $worker->count = 1;

        $worker->onWorkerStart = function () use ($host, $port): void {
            $this->info("WebSocket сервер запущен на ws://{$host}:{$port}/api/luxtalk/chat/ws");
            $this->startInternalNotificationListener();
        };

        $worker->onWebSocketConnect = function (TcpConnection $connection, WsRequest $request): void {
            $path = $request->path();
            if (! in_array($path, ['/api/luxtalk/chat/ws', '/chat/ws', '/'], true)) {
                $connection->close();

                return;
            }

            $protocol = $request->header('sec-websocket-protocol');
            if (is_string($protocol) && $protocol !== '') {
                $cleanProtocol = str_replace(["\r", "\n"], '', $protocol);
                $connection->headers = ["Sec-WebSocket-Protocol: {$cleanProtocol}"];
                $connection->wsToken = $cleanProtocol;
            } else {
                $queryToken = $request->get('token');
                $connection->wsToken = is_string($queryToken) ? $queryToken : '';
            }
        };

        $worker->onWebSocketConnected = function (TcpConnection $connection) use ($jwtService): void {
            $token = (string) ($connection->wsToken ?? '');
            if ($token === '') {
                $this->sendJson($connection, ['status' => 'error', 'message' => 'Invalid token']);
                $connection->close();

                return;
            }

            try {
                $user = $jwtService->resolveUser($token, JwtService::ACCESS_TYPE);
            } catch (InvalidTokenException) {
                $this->sendJson($connection, ['status' => 'error', 'message' => 'Invalid token']);
                $connection->close();

                return;
            }

            $connection->wsUserId = $user->id;
            $this->userConnections[$user->id] = $connection;
            $this->sendUnreadNotify($user->id);
        };

        $worker->onMessage = function (TcpConnection $connection, mixed $rawData): void {
            $userId = $connection->wsUserId ?? null;
            if (! is_int($userId)) {
                $this->sendJson($connection, ['status' => 'error', 'message' => 'Invalid token']);

                return;
            }

            if (! $this->consumeRateLimit($userId)) {
                $this->sendJson($connection, ['status' => 'error', 'message' => 'Too many messages']);

                return;
            }

            if (! is_string($rawData)) {
                $this->sendJson($connection, ['status' => 'error', 'message' => 'Invalid message']);

                return;
            }

            $data = json_decode($rawData, true);
            if (! is_array($data) || ! isset($data['text'], $data['chat_id']) || ! is_string($data['text']) || ! is_numeric($data['chat_id'])) {
                $this->sendJson($connection, ['status' => 'error', 'message' => 'Invalid message']);

                return;
            }

            $chatId = (int) $data['chat_id'];
            $text = $data['text'];

            $chat = PersonalChat::query()->find($chatId);
            if ($chat === null) {
                $this->sendJson($connection, ['status' => 'error', 'message' => 'Chat not found']);

                return;
            }

            if ($chat->user_first_id !== $userId && $chat->user_second_id !== $userId) {
                $this->sendJson($connection, ['status' => 'error', 'message' => 'This is not your chat']);

                return;
            }

            $message = Message::query()->create([
                'personal_chat_id' => $chatId,
                'user_from_id' => $userId,
                'text' => $text,
                'is_read' => false,
            ]);

            $payload = [
                'status' => 'success',
                'action' => 'message',
                'data' => [
                    'id' => $message->id,
                    'message' => $text,
                    'chat_id' => $chatId,
                    'created_at' => $message->created_at?->format('Y-m-d H:i:s') ?? now()->format('Y-m-d H:i:s'),
                    'author' => $userId,
                ],
            ];

            $this->sendJson($connection, $payload);

            $recipientId = $chat->user_first_id !== $userId ? $chat->user_first_id : $chat->user_second_id;
            if (isset($this->userConnections[$recipientId])) {
                $this->sendJson($this->userConnections[$recipientId], $payload);
                $this->sendUnreadNotify($recipientId);
            }
        };

        $worker->onClose = function (TcpConnection $connection): void {
            $userId = $connection->wsUserId ?? null;
            if (is_int($userId) && ($this->userConnections[$userId] ?? null) === $connection) {
                unset($this->userConnections[$userId]);
            }
        };

        Worker::runAll();

        return self::SUCCESS;
    }

    /**
     * Запускает внутренний TCP-слушатель для приёма push-событий от REST-контроллеров.
     */
    private function startInternalNotificationListener(): void
    {
        $internalHost = (string) config('api.ws.internal_host', '127.0.0.1');
        $internalPort = (int) config('api.ws.internal_port', 8081);

        $server = @stream_socket_server(
            sprintf('tcp://%s:%d', $internalHost, $internalPort),
            $errno,
            $errstr,
        );

        if ($server === false || Worker::$globalEvent === null) {
            return;
        }

        stream_set_blocking($server, false);

        Worker::$globalEvent->onReadable($server, function ($serverSocket): void {
            $client = @stream_socket_accept($serverSocket, 0);
            if ($client === false) {
                return;
            }

            stream_set_blocking($client, false);
            $buffer = '';

            Worker::$globalEvent->onReadable($client, function ($clientSocket) use (&$buffer): void {
                $chunk = @fread($clientSocket, 65536);
                if (is_string($chunk) && $chunk !== '') {
                    $buffer .= $chunk;
                }

                if (str_contains($buffer, "\n") || feof($clientSocket) || $chunk === false || $chunk === '') {
                    Worker::$globalEvent->offReadable($clientSocket);
                    @fclose($clientSocket);

                    $trimmed = trim($buffer);
                    if ($trimmed === '') {
                        return;
                    }

                    try {
                        $event = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
                        $this->handleInternalEvent($event);
                    } catch (Throwable) {
                        // Игнорируем некорректный внутренний пакет.
                    }
                }
            });
        });
    }

    /**
     * @param array<string, mixed> $event
     */
    private function handleInternalEvent(array $event): void
    {
        $type = $event['event'] ?? '';

        if ($type === 'message') {
            $recipientId = (int) ($event['recipient_user_id'] ?? 0);
            $payload = $event['payload'] ?? null;
            if ($recipientId > 0 && is_array($payload) && isset($this->userConnections[$recipientId])) {
                $this->sendJson($this->userConnections[$recipientId], $payload);
                $this->sendUnreadNotify($recipientId);
            }

            return;
        }

        if ($type === 'unread') {
            $userId = (int) ($event['user_id'] ?? 0);
            if ($userId > 0) {
                $this->sendUnreadNotify($userId);
            }
        }
    }

    private function sendUnreadNotify(int $userId): void
    {
        $connection = $this->userConnections[$userId] ?? null;
        if ($connection === null) {
            return;
        }

        $chatIds = PersonalChat::query()
            ->where('user_first_id', $userId)
            ->orWhere('user_second_id', $userId)
            ->pluck('id')
            ->all();

        $unreadCount = $chatIds === []
            ? 0
            : Message::query()
                ->whereIn('personal_chat_id', $chatIds)
                ->where('user_from_id', '!=', $userId)
                ->where('is_read', false)
                ->count();

        $this->sendJson($connection, [
            'status' => 'success',
            'action' => 'unread',
            'data' => [
                'count' => $unreadCount,
            ],
        ]);
    }

    private function consumeRateLimit(int $userId): bool
    {
        $times = (int) config('api.ws.rate_limit_times', 8);
        $seconds = (int) config('api.ws.rate_limit_seconds', 60);
        $now = time();

        $bucket = array_values(array_filter(
            $this->rateLimitBuckets[$userId] ?? [],
            static fn (int $ts): bool => $ts > ($now - $seconds)
        ));

        if (count($bucket) >= $times) {
            $this->rateLimitBuckets[$userId] = $bucket;

            return false;
        }

        $bucket[] = $now;
        $this->rateLimitBuckets[$userId] = $bucket;

        return true;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function sendJson(TcpConnection $connection, array $payload): void
    {
        $connection->send(json_encode($payload, JSON_UNESCAPED_UNICODE));
    }
}
