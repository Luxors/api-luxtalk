<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\InvalidTokenException;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Контроллер аутентификации и регистрации пользователей.
 */
class AuthController extends Controller
{
    public function __construct(private readonly JwtService $jwtService) {}

    public function token(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        /** @var User|null $user */
        $user = User::query()->where('username', $credentials['username'])->first();

        if ($user === null || ! $user->is_active || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(
                ['detail' => 'Incorrect username or password'],
                401,
                ['WWW-Authenticate' => 'Bearer'],
            );
        }

        return response()->json([
            'access_token' => $this->jwtService->createAccessToken($user),
            'refresh_token' => $this->jwtService->createRefreshToken($user),
            'token_type' => 'bearer',
        ]);
    }

    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        $refreshToken = (string) $request->validated('refresh_token');

        try {
            $user = $this->jwtService->resolveUser($refreshToken, JwtService::REFRESH_TYPE);
        } catch (InvalidTokenException $e) {
            return response()->json(['detail' => $e->getMessage()], $e->statusCode);
        }

        return response()->json([
            'access_token' => $this->jwtService->createAccessToken($user),
            'refresh_token' => $refreshToken,
            'token_type' => 'bearer',
        ]);
    }

    public function logout(): JsonResponse
    {
        return response()->json(['message' => 'logout']);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $password = Str::random(10);
        $userId = (int) $validated['id'];

        $existingUser = User::query()->find($userId);
        if ($existingUser !== null) {
            $existingUser->update(['password' => $password]);

            return response()->json([
                'username' => $existingUser->username,
                'password' => $password,
            ]);
        }

        $username = trim((string) ($validated['username'] ?? ''));
        if ($username === '') {
            $username = $this->generateUniqueUsername();
        }

        $user = DB::transaction(function () use ($userId, $username, $validated, $password): User {
            $user = User::query()->create([
                'id' => $userId,
                'username' => $username,
                'first_name' => $validated['first_name'] ?? '',
                'last_name' => $validated['last_name'] ?? '',
                'password' => $password,
                'registered_at' => now(),
                'is_active' => true,
            ]);

            $botIds = [...config('api.bot_ids', [123, 124, 125, 126, 127]), config('api.ws_user_id', 500)];
            $bots = User::query()->whereIn('id', $botIds)->get();

            if ($bots->isNotEmpty()) {
                $existingBotIds = $bots->pluck('id')->all();
                $user->subscriptions()->syncWithoutDetaching($existingBotIds);

                foreach ($bots as $bot) {
                    $bot->subscriptions()->syncWithoutDetaching([$user->id]);
                }
            }

            return $user;
        });

        return response()->json([
            'username' => $user->username,
            'password' => $password,
        ]);
    }

    private function generateUniqueUsername(): string
    {
        do {
            $candidate = 'user_' . Str::lower(Str::random(8));
        } while (User::query()->where('username', $candidate)->exists());

        return $candidate;
    }
}
