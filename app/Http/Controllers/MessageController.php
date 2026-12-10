<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\MessageResource;
use App\Models\Message;
use App\Models\PersonalChat;
use App\Models\User;
use App\Services\WsNotifierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Контроллер сообщений в личных чатах.
 */
class MessageController extends Controller
{
    public function __construct(private readonly WsNotifierService $wsNotifier) {}

    public function send(Request $request, int $chatId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $text = $request->input('message', $request->input('text', $request->query('message')));
        if (! is_string($text) || trim($text) === '') {
            return response()->json(['detail' => 'Message text is required'], 422);
        }

        $chat = PersonalChat::query()->find($chatId);
        if ($chat === null) {
            return response()->json(['detail' => 'Chat not found'], 404);
        }

        if ($chat->user_first_id !== $currentUser->id && $chat->user_second_id !== $currentUser->id) {
            return response()->json(['detail' => 'This is not your chat'], 403);
        }

        $message = Message::query()->create([
            'personal_chat_id' => $chatId,
            'user_from_id' => $currentUser->id,
            'text' => $text,
            'is_read' => false,
        ]);

        // Если собеседник — тестовый бот, он отвечает эхо-сообщением.
        $botIds = config('api.bot_ids', [123, 124, 125, 126, 127]);
        if (in_array($chat->user_first_id, $botIds, true) && $chat->user_first_id !== $currentUser->id) {
            Message::query()->create([
                'personal_chat_id' => $chatId,
                'user_from_id' => $chat->user_first_id,
                'text' => $text,
                'is_read' => false,
            ]);
        }

        $recipientId = $chat->user_first_id !== $currentUser->id
            ? $chat->user_first_id
            : $chat->user_second_id;

        $this->wsNotifier->notifyNewMessage(
            recipientUserId: $recipientId,
            chatId: $chatId,
            messageId: $message->id,
            text: $message->text,
            authorId: $currentUser->id,
            createdAt: $message->created_at?->format('Y-m-d H:i:s') ?? now()->format('Y-m-d H:i:s'),
        );

        return response()->json((new MessageResource($message))->resolve($request), 201);
    }

    public function show(Request $request, int $messageId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $message = Message::query()->with('personalChat')->find($messageId);
        if ($message === null) {
            return response()->json(['detail' => 'Message not found'], 404);
        }

        $chat = $message->personalChat;
        if ($chat->user_first_id !== $currentUser->id && $chat->user_second_id !== $currentUser->id) {
            return response()->json(['detail' => 'This is not your chat'], 403);
        }

        return response()->json((new MessageResource($message))->resolve($request));
    }

    public function update(Request $request, int $messageId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $message = Message::query()->find($messageId);
        if ($message === null) {
            return response()->json(['detail' => 'Message not found'], 404);
        }

        if ($message->user_from_id !== $currentUser->id) {
            return response()->json(['detail' => 'This is not your message'], 403);
        }

        $text = $request->input('text', $request->query('text'));
        if (! is_string($text) || trim($text) === '') {
            return response()->json(['detail' => 'Message text is required'], 422);
        }

        $message->update(['text' => $text]);

        return response()->json((new MessageResource($message->refresh()))->resolve($request), 202);
    }

    public function destroy(Request $request, int $messageId): JsonResponse|Response
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $message = Message::query()->find($messageId);
        if ($message === null) {
            return response()->json(['detail' => 'Message not found'], 404);
        }

        if ($message->user_from_id !== $currentUser->id) {
            return response()->json(['detail' => 'This is not your message'], 403);
        }

        $message->delete();

        return response()->noContent();
    }
}
