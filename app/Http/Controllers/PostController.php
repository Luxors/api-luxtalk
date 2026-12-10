<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Http\Requests\UploadImageRequest;
use App\Http\Resources\PostResource;
use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use App\Services\ImageStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Контроллер публикаций (постов).
 */
class PostController extends Controller
{
    public function __construct(private readonly ImageStorageService $imageStorage) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        $targetUserId = $request->filled('user_id')
            ? $request->integer('user_id')
            : $currentUser->id;

        $posts = Post::query()
            ->withFeedRelations($currentUser->id)
            ->where('author_id', $targetUserId)
            ->orderByDesc('id')
            ->get();

        return response()->json(
            $posts->map(fn (Post $post): array => (new PostResource($post))->resolve($request))->values()->all()
        );
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        $validated = $request->validated();

        $communityId = $validated['community_id'] ?? null;
        if ($communityId !== null) {
            $community = Community::query()->find($communityId);
            if ($community === null) {
                return response()->json(['detail' => 'Community not found'], 404);
            }
            if ($community->admin_id !== $currentUser->id) {
                return response()->json(['detail' => "It's not your community"], 403);
            }
        }

        $post = Post::query()->create([
            'author_id' => $currentUser->id,
            'community_id' => $communityId,
            'title' => $validated['title'] ?? '',
            'content' => $validated['content'] ?? null,
            'images' => [],
        ]);

        $post = Post::query()->withFeedRelations($currentUser->id)->findOrFail($post->id);

        return response()->json((new PostResource($post))->resolve($request), 201);
    }

    public function mySubscriptions(Request $request): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $subscriptionIds = $currentUser->subscriptions()->pluck('users.id')->all();
        if ($subscriptionIds === []) {
            return response()->json([]);
        }

        $posts = Post::query()
            ->withFeedRelations($currentUser->id)
            ->whereIn('author_id', $subscriptionIds)
            ->orderByDesc('id')
            ->get();

        return response()->json(
            $posts->map(fn (Post $post): array => (new PostResource($post))->resolve($request))->values()->all()
        );
    }

    public function show(Request $request, int $postId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $post = Post::query()->withFeedRelations($currentUser->id)->find($postId);
        if ($post === null) {
            return response()->json(['detail' => 'Post not found'], 404);
        }

        return response()->json((new PostResource($post))->resolve($request));
    }

    public function update(UpdatePostRequest $request, int $postId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $post = Post::query()->find($postId);
        if ($post === null) {
            return response()->json(['detail' => 'Post not found'], 404);
        }

        if ($post->author_id !== $currentUser->id) {
            return response()->json(['detail' => 'This is not your post'], 403);
        }

        $post->update($request->validated());
        $post = Post::query()->withFeedRelations($currentUser->id)->findOrFail($post->id);

        return response()->json((new PostResource($post))->resolve($request), 202);
    }

    public function destroy(Request $request, int $postId): JsonResponse|Response
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $post = Post::query()->find($postId);
        if ($post === null) {
            return response()->json(['detail' => 'Post not found'], 404);
        }

        if ($post->author_id !== $currentUser->id) {
            return response()->json(['detail' => 'This is not your post'], 403);
        }

        foreach ($post->images ?? [] as $imagePath) {
            $this->imageStorage->delete($imagePath);
        }

        $post->delete();

        return response()->noContent();
    }

    public function uploadImage(UploadImageRequest $request, int $postId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $post = Post::query()->find($postId);
        if ($post === null) {
            return response()->json(['detail' => 'Post not found'], 404);
        }

        if ($post->author_id !== $currentUser->id) {
            return response()->json(['detail' => 'This is not your post'], 403);
        }

        $images = $post->images ?? [];
        $imageUrl = $this->imageStorage->store(
            $request->file('image'),
            'posts',
            sprintf('%s_%d_%d', $currentUser->username, $postId, count($images)),
        );

        if (! in_array($imageUrl, $images, true)) {
            $images[] = $imageUrl;
            $post->update(['images' => $images]);
        }

        $post = Post::query()->withFeedRelations($currentUser->id)->findOrFail($postId);

        return response()->json((new PostResource($post))->resolve($request), 202);
    }

    public function deleteImage(Request $request, int $postId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $post = Post::query()->find($postId);
        if ($post === null) {
            return response()->json(['detail' => 'Post not found'], 404);
        }

        if ($post->author_id !== $currentUser->id) {
            return response()->json(['detail' => 'This is not your post'], 403);
        }

        $imageUrl = (string) $request->input('image_url', $request->query('image_url', ''));
        $images = $post->images ?? [];

        if ($imageUrl !== '' && in_array($imageUrl, $images, true)) {
            $images = array_values(array_filter($images, fn (string $item): bool => $item !== $imageUrl));
            $post->update(['images' => $images]);
            $this->imageStorage->delete($imageUrl);
        }

        $post = Post::query()->withFeedRelations($currentUser->id)->findOrFail($postId);

        return response()->json((new PostResource($post))->resolve($request), 202);
    }
}
