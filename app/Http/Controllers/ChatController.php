<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\PersonalChatResource;
use App\Http\Resources\PersonalChatShortResource;
use App\Models\Message;
use App\Models\PersonalChat;
use App\Models\User;
use App\Services\WsNotifierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Контроллер личных чатов.
 */
class ChatController extends Controller
{
    public function __construct(private readonly WsNotifierService $wsNotifier) {}

    public function store(Request $request, int $userId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        if (! User::query()->whereKey($userId)->exists()) {
            return response()->json(['detail' => 'User not found'], 404);
        }

        $chat = PersonalChat::query()
            ->where(function ($q) use ($userId, $currentUser): void {
                $q->where('user_first_id', $userId)->where('user_second_id', $currentUser->id);
            })
            ->orWhere(function ($q) use ($userId, $currentUser): void {
                $q->where('user_second_id', $userId)->where('user_first_id', $currentUser->id);
            })
            ->first();

        if ($chat === null) {
            $chat = PersonalChat::query()->create([
                'user_first_id' => $userId,
                'user_second_id' => $currentUser->id,
            ]);
        }

        $chat->load($this->chatRelations());

        return response()->json((new PersonalChatResource($chat))->resolve($request));
    }

    public function show(Request $request, int $chatId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $chat = PersonalChat::query()->with($this->chatRelations())->find($chatId);
        if ($chat === null) {
            return response()->json(['detail' => 'Chat not found'], 404);
        }

        if ($chat->user_first_id !== $currentUser->id && $chat->user_second_id !== $currentUser->id) {
            return response()->json(['detail' => "It's not your chat"], 403);
        }

        $updated = Message::query()
            ->where('personal_chat_id', $chatId)
            ->where('user_from_id', '!=', $currentUser->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        if ($updated > 0) {
            $chat->load('messages');
            $this->wsNotifier->notifyUnreadCount($currentUser->id);
        }

        return response()->json((new PersonalChatResource($chat))->resolve($request));
    }

    public function myChats(Request $request): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $chats = PersonalChat::query()
            ->with($this->chatRelations())
            ->where('user_first_id', $currentUser->id)
            ->orWhere('user_second_id', $currentUser->id)
            ->get();

        return response()->json(
            $chats->map(
                fn (PersonalChat $chat): array => (new PersonalChatShortResource($chat, $currentUser))->resolve($request)
            )->values()->all()
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function chatRelations(): array
    {
        return [
            'userFirst' => fn ($q) => $q->withCount('subscribers'),
            'userSecond' => fn ($q) => $q->withCount('subscribers'),
            'messages',
        ];
    }
}
