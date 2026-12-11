<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    public function test_community_lifecycle_posts_join_and_images(): void
    {
        $admin = User::factory()->create(['username' => 'comm_admin']);
        $member = User::factory()->create(['username' => 'comm_member']);

        $adminHeaders = $this->authHeadersFor($admin);
        $memberHeaders = $this->authHeadersFor($member);

        $create = $this->postJson('/api/luxtalk/community/', [
            'name' => 'PHP Laravel Club',
            'themes' => ['PROGRAMMING', 'EDUCATION'],
            'tags' => ['php', 'laravel'],
            'description' => 'Сообщество разработчиков',
        ], $adminHeaders);

        $create->assertStatus(201)
            ->assertJsonPath('name', 'PHP Laravel Club')
            ->assertJsonPath('tags.0', 'Php')
            ->assertJsonPath('isJoined', true);

        $communityId = $create->json('id');

        // Фильтрация сообществ
        $this->getJson('/api/luxtalk/community/?themes=PROGRAMMING&tags=laravel', $memberHeaders)
            ->assertStatus(200)
            ->assertJsonPath('total', 1);

        // Вступление и выход
        $this->postJson("/api/luxtalk/community/{$communityId}/join", [], $memberHeaders)
            ->assertStatus(200)
            ->assertJson(['message' => 'You are now subscribed']);

        $this->getJson("/api/luxtalk/community/subscribers/{$communityId}", $adminHeaders)
            ->assertStatus(200)
            ->assertJsonPath('total', 1);

        // Пост от имени сообщества
        $this->postJson('/api/luxtalk/post/', [
            'title' => 'Новость клуба',
            'content' => 'Вышел новый релиз',
            'communityId' => $communityId,
        ], $adminHeaders)->assertStatus(201);

        $this->getJson("/api/luxtalk/community/{$communityId}/posts", $memberHeaders)
            ->assertStatus(200)
            ->assertJsonPath('items.0.author.name', 'PHP Laravel Club');

        // Загрузка баннера
        $banner = UploadedFile::fake()->image('banner.png', 400, 100);
        $bannerResp = $this->post("/api/luxtalk/community/upload_image/{$communityId}?image_type=BANNER", ['image' => $banner], $adminHeaders);
        $bannerResp->assertStatus(200);
        $bannerPath = $bannerResp->json('bannerUrl');
        $this->assertFileExists(public_path($bannerPath));

        $this->deleteJson("/api/luxtalk/community/delete_image/{$communityId}?image_type=BANNER", [], $adminHeaders)
            ->assertStatus(202)
            ->assertJsonPath('bannerUrl', null);
        $this->assertFileDoesNotExist(public_path($bannerPath));

        $this->deleteJson("/api/luxtalk/community/{$communityId}/join", [], $memberHeaders)
            ->assertStatus(202)
            ->assertJson(['message' => 'You are now unsubscribed']);

        $this->deleteJson("/api/luxtalk/community/{$communityId}", [], $adminHeaders)
            ->assertStatus(204);
    }
}
