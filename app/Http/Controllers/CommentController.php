<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Comment\StoreCommentRequest;
use App\Http\Requests\Comment\UpdateCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Контроллер комментариев к публикациям.
 */
class CommentController extends Controller
{
    public function store(StoreCommentRequest $request): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        $validated = $request->validated();

        $comment = Comment::query()->create([
            'text' => $validated['text'],
            'author_id' => $currentUser->id,
            'post_id' => $validated['post_id'],
            'comment_id' => $validated['comment_id'] ?? null,
        ]);

        $comment->load(['author' => fn ($q) => $q->withCount('subscribers')]);

        return response()->json((new CommentResource($comment))->resolve($request), 201);
    }

    public function show(Request $request, int $commentId): JsonResponse
    {
        $comment = Comment::query()->withFullRelations()->find($commentId);
        if ($comment === null) {
            return response()->json(['detail' => 'Comment not found'], 404);
        }

        return response()->json((new CommentResource($comment))->resolve($request));
    }

    public function update(UpdateCommentRequest $request, int $commentId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $comment = Comment::query()->find($commentId);
        if ($comment === null) {
            return response()->json(['detail' => 'Comment not found'], 404);
        }

        if ($comment->author_id !== $currentUser->id) {
            return response()->json(['detail' => 'This is not your comment'], 403);
        }

        $comment->update($request->validated());
        $comment = Comment::query()->withFullRelations()->findOrFail($commentId);

        return response()->json((new CommentResource($comment))->resolve($request), 202);
    }

    public function destroy(Request $request, int $commentId): JsonResponse|Response
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $comment = Comment::query()->find($commentId);
        if ($comment === null) {
            return response()->json(['detail' => 'Comment not found'], 404);
        }

        if ($comment->author_id !== $currentUser->id) {
            return response()->json(['detail' => 'This is not your comment'], 403);
        }

        $comment->delete();

        return response()->noContent();
    }
}
