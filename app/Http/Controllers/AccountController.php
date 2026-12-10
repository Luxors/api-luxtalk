<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Account\UpdateAccountRequest;
use App\Http\Requests\UploadImageRequest;
use App\Http\Resources\UserResource;
use App\Http\Resources\UserShortResource;
use App\Models\User;
use App\Services\AccountFilterService;
use App\Services\ImageStorageService;
use App\Support\ApiPaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Контроллер управления аккаунтами, профилем и подписками пользователей.
 */
class AccountController extends Controller
{
    public function __construct(
        private readonly AccountFilterService $filterService,
        private readonly ImageStorageService $imageStorage,
    ) {}

    public function testAccounts(Request $request): JsonResponse
    {
        $accounts = User::query()
            ->active()
            ->whereIn('id', config('api.test_account_ids', [123, 124, 125, 126, 127]))
            ->withCount('subscribers')
            ->orderBy('id')
            ->get();

        return response()->json(
            $accounts->map(fn (User $user): array => (new UserShortResource($user))->resolve($request))->values()->all()
        );
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadCount('subscribers');

        return response()->json((new UserResource($user))->resolve($request));
    }

    public function updateMe(UpdateAccountRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->username === config('api.ws_username', 'test_user_ws')) {
            return response()->json(['detail' => 'You cannot update test user'], 400);
        }

        $user->update($request->validated());
        $user->refresh()->loadCount('subscribers');

        return response()->json((new UserResource($user))->resolve($request), 202);
    }

    public function deleteMe(Request $request): JsonResponse|Response
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->username === config('api.ws_username', 'test_user_ws')) {
            return response()->json(['detail' => 'You cannot delete test user'], 400);
        }

        DB::transaction(function () use ($user): void {
            $user->load(['posts', 'communities']);

            foreach ($user->posts as $post) {
                foreach ($post->images ?? [] as $imagePath) {
                    $this->imageStorage->delete($imagePath);
                }
            }

            foreach ($user->communities as $community) {
                $this->imageStorage->delete($community->avatar_url);
                $this->imageStorage->delete($community->banner_url);
            }

            $this->imageStorage->delete($user->avatar_url);
            $user->delete();
        });

        return response()->noContent();
    }

    public function uploadImage(UploadImageRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->imageStorage->delete($user->avatar_url);
        $avatarUrl = $this->imageStorage->store($request->file('image'), 'avatars', $user->username);

        $user->update(['avatar_url' => $avatarUrl]);
        $user->refresh()->loadCount('subscribers');

        return response()->json((new UserResource($user))->resolve($request), 202);
    }

    public function deleteImage(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->imageStorage->delete($user->avatar_url);
        $user->update(['avatar_url' => null]);
        $user->refresh()->loadCount('subscribers');

        return response()->json((new UserResource($user))->resolve($request), 202);
    }

    public function accounts(Request $request): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $query = User::query()
            ->active()
            ->withCount('subscribers')
            ->where('id', '!=', $currentUser->id)
            ->where('username', '!=', config('api.ws_username', 'test_user_ws'));

        $filtered = $this->filterService->filter($query, $request);

        return response()->json(
            ApiPaginator::paginateCollection(
                $filtered,
                $request,
                fn (User $user): array => (new UserShortResource($user))->resolve($request),
            )
        );
    }

    public function show(Request $request, int $accountId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $targetUser = User::query()->withCount('subscribers')->find($accountId);
        if ($targetUser === null) {
            return response()->json(['detail' => 'User not found'], 404);
        }

        $isSubscribed = $currentUser->subscriptions()
            ->where('subscribed_to_id', $accountId)
            ->exists();

        return response()->json((new UserResource($targetUser, $isSubscribed))->resolve($request));
    }

    public function subscribe(Request $request, int $accountId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        if ($accountId !== $currentUser->id && ! User::query()->whereKey($accountId)->exists()) {
            return response()->json(['detail' => 'User not found'], 404);
        }

        $alreadySubscribed = $currentUser->subscriptions()
            ->where('subscribed_to_id', $accountId)
            ->exists();

        if ($accountId !== $currentUser->id && ! $alreadySubscribed) {
            $currentUser->subscriptions()->syncWithoutDetaching([$accountId]);

            return response()->json(['message' => 'You are now subscribed'], 202);
        }

        return response()->json(['message' => 'You are already subscribed'], 202);
    }

    public function unsubscribe(Request $request, int $accountId): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $detached = $currentUser->subscriptions()->detach($accountId);
        if ($detached > 0) {
            return response()->json(['message' => 'You are now unsubscribed'], 202);
        }

        return response()->json(['message' => 'You are not subscribed'], 202);
    }

    public function subscriptions(Request $request, ?int $accountId = null): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $targetUser = $accountId !== null ? User::query()->find($accountId) : $currentUser;
        if ($targetUser === null) {
            return response()->json(['detail' => 'User not found'], 404);
        }

        $query = $targetUser->subscriptions()->active()->withCount('subscribers');
        $filtered = $this->filterService->filter($query, $request);

        return response()->json(
            ApiPaginator::paginateCollection(
                $filtered,
                $request,
                fn (User $user): array => (new UserShortResource($user))->resolve($request),
            )
        );
    }

    public function subscribers(Request $request, ?int $accountId = null): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();

        $targetUser = $accountId !== null ? User::query()->find($accountId) : $currentUser;
        if ($targetUser === null) {
            return response()->json(['detail' => 'User not found'], 404);
        }

        $query = $targetUser->subscribers()->active()->withCount('subscribers');
        $filtered = $this->filterService->filter($query, $request, useCombinedName: true);

        return response()->json(
            ApiPaginator::paginateCollection(
                $filtered,
                $request,
                fn (User $user): array => (new UserShortResource($user))->resolve($request),
            )
        );
    }
}
