<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Контроллер лайков публикаций.
 */
class LikeController extends Controller
{
    public function store(Request $request, int $postId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        if (! Post::query()->whereKey($postId)->exists()) {
            return response()->json(['detail' => 'Post not found'], 404);
        }

        $exists = Like::query()
            ->where('user_id', $currentUser->id)
            ->where('post_id', $postId)
            ->exists();

        if ($exists) {
            return response()->json(['detail' => 'Like is already created'], 403);
        }

        Like::query()->create([
            'user_id' => $currentUser->id,
            'post_id' => $postId,
        ]);

        return response()->json(['message' => 'Like created'], 201);
    }

    public function destroy(Request $request, int $postId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $like = Like::query()
            ->where('user_id', $currentUser->id)
            ->where('post_id', $postId)
            ->first();

        if ($like === null) {
            return response()->json(['detail' => 'Like not found!'], 404);
        }

        $like->delete();

        return response()->json(['message' => 'Like deleted'], 202);
    }
}
