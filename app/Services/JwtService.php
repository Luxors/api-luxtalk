<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\InvalidTokenException;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Throwable;

/**
 * Сервис генерации и валидации JWT-токенов (access и refresh).
 */
class JwtService
{
    public const string ACCESS_TYPE = 'access';
    public const string REFRESH_TYPE = 'refresh';

    public function createAccessToken(User $user): string
    {
        $ttlMinutes = (int) config('api.jwt.access_ttl_minutes', 5);

        return $this->encode(
            type: self::ACCESS_TYPE,
            username: $user->username,
            expiresAt: now()->addMinutes($ttlMinutes)->timestamp,
        );
    }

    public function createRefreshToken(User $user): string
    {
        $ttlDays = (int) config('api.jwt.refresh_ttl_days', 30);

        return $this->encode(
            type: self::REFRESH_TYPE,
            username: $user->username,
            expiresAt: now()->addDays($ttlDays)->timestamp,
        );
    }

    /**
     * Декодирует токен, проверяет его тип и возвращает активного пользователя.
     *
     * @throws InvalidTokenException
     */
    public function resolveUser(string $token, string $expectedType = self::ACCESS_TYPE): User
    {
        $payload = $this->decode($token);
        $actualType = $payload['type'] ?? null;

        if ($actualType !== $expectedType) {
            throw new InvalidTokenException(
                sprintf("Invalid token type '%s' expected '%s'", (string) $actualType, $expectedType),
                401,
            );
        }

        $username = $payload['sub'] ?? null;
        if (! is_string($username) || $username === '') {
            throw new InvalidTokenException('Could not validate credentials', 401);
        }

        $user = User::query()
            ->withCount('subscribers')
            ->where('username', $username)
            ->first();

        if ($user === null) {
            throw new InvalidTokenException('Could not validate credentials', 401);
        }

        if (! $user->is_active) {
            throw new InvalidTokenException('Inactive user', 400);
        }

        return $user;
    }

    /**
     * @return array<string, mixed>
     * @throws InvalidTokenException
     */
    public function decode(string $token): array
    {
        try {
            $decoded = JWT::decode(
                $token,
                new Key($this->signingKey(), (string) config('api.jwt.algorithm', 'HS256')),
            );

            return (array) $decoded;
        } catch (Throwable) {
            throw new InvalidTokenException('Invalid token', 403);
        }
    }

    private function encode(string $type, string $username, int $expiresAt): string
    {
        $payload = [
            'type' => $type,
            'sub' => $username,
            'iat' => now()->timestamp,
            'exp' => $expiresAt,
        ];

        return JWT::encode(
            $payload,
            $this->signingKey(),
            (string) config('api.jwt.algorithm', 'HS256'),
        );
    }

    private function signingKey(): string
    {
        $secret = (string) config('api.jwt.secret');

        // HS256 требует минимум 32 байта ключа по RFC 7518.
        return strlen($secret) >= 32 ? $secret : hash('sha256', $secret, true);
    }
}
