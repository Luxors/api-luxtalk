<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CommunityImageType;
use App\Http\Requests\Community\StoreCommunityRequest;
use App\Http\Requests\Community\UpdateCommunityRequest;
use App\Http\Requests\UploadImageRequest;
use App\Http\Resources\CommunityResource;
use App\Http\Resources\CommunityShortResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\UserShortResource;
use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use App\Services\ImageStorageService;
use App\Support\ApiPaginator;
use App\Support\FuzzyMatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Контроллер сообществ.
 */
class CommunityController extends Controller
{
    public function __construct(private readonly ImageStorageService $imageStorage) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $communities = Community::query()
            ->withShortRelations($currentUser->id)
            ->orderBy('name')
            ->get();

        $name = trim((string) $request->query('name', ''));
        $themesRaw = trim((string) $request->query('themes', ''));
        $tagsRaw = trim((string) $request->query('tags', ''));

        if ($themesRaw !== '') {
            $requestedThemes = array_values(array_filter(
                array_map(static fn (string $t): string => mb_strtoupper(trim($t)), explode(',', $themesRaw))
            ));
            $communities = $communities->filter(function (Community $community) use ($requestedThemes): bool {
                $communityThemes = array_map('strtoupper', $community->themes ?? []);

                return count(array_intersect($requestedThemes, $communityThemes)) === count($requestedThemes);
            });
        }

        if ($tagsRaw !== '') {
            $requestedTags = array_values(array_filter(
                array_map(static fn (string $t): string => mb_strtolower(trim($t)), explode(',', $tagsRaw))
            ));
            $communities = $communities->filter(function (Community $community) use ($requestedTags): bool {
                $communityTags = array_map(static fn (string $t): string => mb_strtolower($t), $community->tags ?? []);

                return count(array_intersect($requestedTags, $communityTags)) === count($requestedTags);
            });
        }

        if ($name !== '') {
            $communities = $communities->filter(
                fn (Community $community): bool => FuzzyMatcher::matches($community->name, $name)
            );
        }

        return response()->json(
            ApiPaginator::paginateCollection(
                $communities->values(),
                $request,
                fn (Community $community): array => (new CommunityShortResource($community))->resolve($request),
            )
        );
    }

    public function show(Request $request, int $communityId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $community = $this->findFullCommunity($communityId, $currentUser->id);
        if ($community === null) {
            return response()->json(['detail' => 'Community not found'], 404);
        }

        return response()->json((new CommunityResource($community))->resolve($request));
    }

    public function posts(Request $request, int $communityId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $community = Community::query()
            ->withShortRelations($currentUser->id)
            ->find($communityId);

        if ($community === null) {
            return response()->json(['detail' => 'Community not found'], 404);
        }

        $query = Post::query()
            ->withFeedRelations($currentUser->id)
            ->where('community_id', $communityId)
            ->orderByDesc('id');

        return response()->json(
            ApiPaginator::paginateQuery($query, $request, function (Post $post) use ($community, $request): array {
                $post->setRelation('community', $community);

                return (new PostResource($post))->resolve($request);
            })
        );
    }

    public function subscribers(Request $request, int $communityId): JsonResponse
    {
        $community = Community::query()->find($communityId);
        if ($community === null) {
            return response()->json(['detail' => 'Community not found'], 404);
        }

        $query = $community->subscribers()->withCount('subscribers')->orderBy('users.id');

        return response()->json(
            ApiPaginator::paginateQuery(
                $query,
                $request,
                fn (User $user): array => (new UserShortResource($user))->resolve($request),
            )
        );
    }

    public function store(StoreCommunityRequest $request): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        $validated = $request->validated();

        $tags = isset($validated['tags'])
            ? array_map(static fn (string $tag): string => Str::ucfirst(mb_strtolower(trim($tag))), $validated['tags'])
            : [];

        $community = Community::query()->create([
            'admin_id' => $currentUser->id,
            'name' => $validated['name'],
            'themes' => $validated['themes'] ?? [],
            'tags' => $tags,
            'description' => $validated['description'] ?? null,
        ]);

        $full = $this->findFullCommunity($community->id, $currentUser->id);

        return response()->json((new CommunityResource($full))->resolve($request), 201);
    }

    public function update(UpdateCommunityRequest $request, int $communityId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $community = Community::query()->find($communityId);
        if ($community === null) {
            return response()->json(['detail' => 'Community not found'], 404);
        }

        if ($community->admin_id !== $currentUser->id) {
            return response()->json(['detail' => "It's not your community"], 403);
        }

        $validated = $request->validated();
        if (isset($validated['tags'])) {
            $validated['tags'] = array_map(
                static fn (string $tag): string => Str::ucfirst(mb_strtolower(trim($tag))),
                $validated['tags']
            );
        }

        $community->update($validated);
        $full = $this->findFullCommunity($communityId, $currentUser->id);

        return response()->json((new CommunityResource($full))->resolve($request));
    }

    public function destroy(Request $request, int $communityId): JsonResponse|Response
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $community = Community::query()->with('posts')->find($communityId);
        if ($community === null) {
            return response()->json(['detail' => 'Community not found'], 404);
        }

        if ($community->admin_id !== $currentUser->id) {
            return response()->json(['detail' => "It's not your community"], 403);
        }

        DB::transaction(function () use ($community): void {
            $this->imageStorage->delete($community->avatar_url);
            $this->imageStorage->delete($community->banner_url);

            foreach ($community->posts as $post) {
                foreach ($post->images ?? [] as $imagePath) {
                    $this->imageStorage->delete($imagePath);
                }
            }

            $community->delete();
        });

        return response()->noContent();
    }

    public function join(Request $request, int $communityId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $community = Community::query()->find($communityId);
        if ($community === null) {
            return response()->json(['detail' => 'Community not found'], 404);
        }

        if ($community->admin_id === $currentUser->id) {
            return response()->json(['message' => "It's your community! You are already subscribed"]);
        }

        $alreadyJoined = $community->subscribers()->where('user_id', $currentUser->id)->exists();
        if (! $alreadyJoined) {
            $community->subscribers()->syncWithoutDetaching([$currentUser->id]);

            return response()->json(['message' => 'You are now subscribed']);
        }

        return response()->json(['message' => 'You are already subscribed']);
    }

    public function leave(Request $request, int $communityId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $community = Community::query()->find($communityId);
        if ($community === null) {
            return response()->json(['detail' => 'Community not found'], 404);
        }

        if ($community->admin_id === $currentUser->id) {
            return response()->json(['message' => "It's your community! You are not to unsubscribe"], 202);
        }

        $detached = $community->subscribers()->detach($currentUser->id);
        if ($detached > 0) {
            return response()->json(['message' => 'You are now unsubscribed'], 202);
        }

        return response()->json(['message' => 'You are not subscribed'], 202);
    }

    public function uploadImage(UploadImageRequest $request, int $communityId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $community = Community::query()->find($communityId);
        if ($community === null) {
            return response()->json(['detail' => 'Community not found'], 404);
        }

        if ($community->admin_id !== $currentUser->id) {
            return response()->json(['detail' => "It's not your community"], 403);
        }

        $imageType = CommunityImageType::tryFrom(strtoupper((string) $request->input('image_type', $request->query('image_type', ''))));
        if ($imageType === null) {
            return response()->json(['detail' => 'Invalid image_type, expected BANNER or AVATAR'], 422);
        }

        $column = $imageType === CommunityImageType::Banner ? 'banner_url' : 'avatar_url';
        $prefix = $communityId . '_' . strtolower($imageType->value);

        $this->imageStorage->delete($community->{$column});
        $imageUrl = $this->imageStorage->store($request->file('image'), 'community', $prefix);

        $community->update([$column => $imageUrl]);
        $full = $this->findFullCommunity($communityId, $currentUser->id);

        return response()->json((new CommunityResource($full))->resolve($request));
    }

    public function deleteImage(Request $request, int $communityId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $community = Community::query()->find($communityId);
        if ($community === null) {
            return response()->json(['detail' => 'Community not found'], 404);
        }

        if ($community->admin_id !== $currentUser->id) {
            return response()->json(['detail' => "It's not your community"], 403);
        }

        $imageType = CommunityImageType::tryFrom(strtoupper((string) $request->input('image_type', $request->query('image_type', ''))));
        if ($imageType === null) {
            return response()->json(['detail' => 'Invalid image_type, expected BANNER or AVATAR'], 422);
        }

        $column = $imageType === CommunityImageType::Banner ? 'banner_url' : 'avatar_url';
        $this->imageStorage->delete($community->{$column});
        $community->update([$column => null]);

        $full = $this->findFullCommunity($communityId, $currentUser->id);

        return response()->json((new CommunityResource($full))->resolve($request), 202);
    }

    private function findFullCommunity(int $communityId, int $currentUserId): ?Community
    {
        return Community::query()
            ->withShortRelations($currentUserId)
            ->with([
                'posts' => fn ($q) => $q->withFeedRelations($currentUserId),
            ])
            ->find($communityId);
    }
}
