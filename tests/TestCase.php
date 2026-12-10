<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Формирует заголовок Authorization с Bearer JWT-токеном для тестов.
     *
     * @return array<string, string>
     */
    protected function authHeadersFor(User $user): array
    {
        $token = app(JwtService::class)->createAccessToken($user);

        return ['Authorization' => "Bearer {$token}"];
    }
}
