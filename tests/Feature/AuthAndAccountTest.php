<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AuthAndAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_login_refresh_and_logout_flow(): void
    {
        $this->seed(DatabaseSeeder::class);

        $registerResponse = $this->postJson('/api/luxtalk/auth/register', [
            'tgId' => 999001,
            'username' => 'yaroslav_dev',
            'firstName' => 'Ярослав',
            'lastName' => 'Иванов',
        ]);

        $registerResponse->assertStatus(200)
            ->assertJsonStructure(['username', 'password']);

        $username = $registerResponse->json('username');
        $password = $registerResponse->json('password');

        $tokenResponse = $this->post('/api/luxtalk/auth/token', [
            'username' => $username,
            'password' => $password,
        ]);

        $tokenResponse->assertStatus(200)
            ->assertJsonStructure(['access_token', 'refresh_token', 'token_type']);

        $accessToken = $tokenResponse->json('access_token');
        $refreshToken = $tokenResponse->json('refresh_token');

        $refreshResponse = $this->postJson('/api/luxtalk/auth/refresh', [
            'refresh_token' => $refreshToken,
        ]);

        $refreshResponse->assertStatus(200)
            ->assertJsonStructure(['access_token', 'refresh_token', 'token_type']);

        $this->postJson('/api/luxtalk/auth/logout', [], ['Authorization' => "Bearer {$accessToken}"])
            ->assertStatus(200)
            ->assertJson(['message' => 'logout']);
    }

    public function test_invalid_credentials_return_401(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/api/luxtalk/auth/token', [
            'username' => 'dimonshev',
            'password' => 'wrong-password',
        ])->assertStatus(401)->assertJson(['detail' => 'Incorrect username or password']);
    }

    public function test_test_accounts_me_update_and_subscriptions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->getJson('/api/luxtalk/account/test_accounts')
            ->assertStatus(200)
            ->assertJsonCount(5);

        $user = User::factory()->create([
            'id' => 777001,
            'username' => 'tester_me',
            'first_name' => 'Иван',
            'last_name' => 'Петров',
            'city' => 'Москва',
            'stack' => ['PHP', 'Laravel', 'Angular'],
        ]);

        $headers = $this->authHeadersFor($user);

        $this->getJson('/api/luxtalk/account/me', $headers)
            ->assertStatus(200)
            ->assertJsonPath('username', 'tester_me')
            ->assertJsonPath('firstName', 'Иван');

        $this->patchJson('/api/luxtalk/account/me', [
            'firstName' => 'ИванОбновленный',
            'city' => 'Казань',
            'stack' => ['PHP', 'TypeScript'],
        ], $headers)
            ->assertStatus(202)
            ->assertJsonPath('firstName', 'ИванОбновленный')
            ->assertJsonPath('city', 'Казань');

        // Фильтрация аккаунтов и пагинация
        $this->getJson('/api/luxtalk/account/accounts?stack=Angular&page=1&size=10', $headers)
            ->assertStatus(200)
            ->assertJsonStructure(['items', 'total', 'page', 'size', 'pages'])
            ->assertJsonPath('items.0.username', 'alexsmirn');

        // Подписка и отписка
        $this->postJson('/api/luxtalk/account/subscribe/123', [], $headers)
            ->assertStatus(202)
            ->assertJson(['message' => 'You are now subscribed']);

        $this->getJson('/api/luxtalk/account/123', $headers)
            ->assertStatus(200)
            ->assertJsonPath('isSubscribed', true);

        $this->getJson('/api/luxtalk/account/subscriptions/', $headers)
            ->assertStatus(200)
            ->assertJsonPath('total', 1);

        $this->deleteJson('/api/luxtalk/account/subscribe/123', [], $headers)
            ->assertStatus(202)
            ->assertJson(['message' => 'You are now unsubscribed']);
    }

    public function test_upload_and_delete_avatar_and_protect_ws_user(): void
    {
        $this->seed(DatabaseSeeder::class);

        $wsUser = User::query()->where('username', 'test_user_ws')->firstOrFail();
        $this->patchJson('/api/luxtalk/account/me', ['city' => 'Test'], $this->authHeadersFor($wsUser))
            ->assertStatus(400);
        $this->deleteJson('/api/luxtalk/account/me', [], $this->authHeadersFor($wsUser))
            ->assertStatus(400);

        $user = User::factory()->create(['username' => 'avatar_user']);
        $headers = $this->authHeadersFor($user);

        $file = UploadedFile::fake()->image('avatar.png', 100, 100);
        $uploadResponse = $this->post('/api/luxtalk/account/upload_image', ['image' => $file], $headers);
        $uploadResponse->assertStatus(202);

        $avatarUrl = $uploadResponse->json('avatarUrl');
        $this->assertNotNull($avatarUrl);
        $this->assertFileExists(public_path($avatarUrl));

        $this->deleteJson('/api/luxtalk/account/delete_image', [], $headers)
            ->assertStatus(202)
            ->assertJsonPath('avatarUrl', null);

        $this->assertFileDoesNotExist(public_path($avatarUrl));
    }
}
