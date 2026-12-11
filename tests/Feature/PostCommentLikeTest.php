<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PostCommentLikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_crud_likes_comments_and_subscriptions_feed(): void
    {
        $author = User::factory()->create(['username' => 'post_author']);
        $follower = User::factory()->create(['username' => 'post_follower']);
        $follower->subscriptions()->attach($author->id);

        $authorHeaders = $this->authHeadersFor($author);
        $followerHeaders = $this->authHeadersFor($follower);

        // Создание поста
        $createPost = $this->postJson('/api/luxtalk/post/', [
            'title' => 'Первый пост',
            'content' => 'Текст поста на PHP Laravel',
            'communityId' => 0,
        ], $authorHeaders);

        $createPost->assertStatus(201)
            ->assertJsonPath('title', 'Первый пост')
            ->assertJsonPath('author.username', 'post_author');

        $postId = $createPost->json('id');

        // Загрузка и удаление изображения поста
        $image = UploadedFile::fake()->image('pic.jpg', 200, 200);
        $imgResp = $this->post("/api/luxtalk/post/upload_image/{$postId}", ['image' => $image], $authorHeaders);
        $imgResp->assertStatus(202);
        $imgPath = $imgResp->json('images.0');
        $this->assertFileExists(public_path($imgPath));

        $this->deleteJson("/api/luxtalk/post/delete_image/{$postId}?image_url=" . urlencode($imgPath), [], $authorHeaders)
            ->assertStatus(202)
            ->assertJsonCount(0, 'images');
        $this->assertFileDoesNotExist(public_path($imgPath));

        // Лайк и снятие лайка
        $this->postJson("/api/luxtalk/post/like/{$postId}", [], $followerHeaders)
            ->assertStatus(201)
            ->assertJson(['message' => 'Like created']);

        $this->postJson("/api/luxtalk/post/like/{$postId}", [], $followerHeaders)
            ->assertStatus(403);

        // Лента подписок
        $this->getJson('/api/luxtalk/post/my_subscriptions', $followerHeaders)
            ->assertStatus(200)
            ->assertJsonPath('0.likes', 1)
            ->assertJsonPath('0.likesUsers.0', $follower->id);

        $this->deleteJson("/api/luxtalk/post/like/{$postId}", [], $followerHeaders)
            ->assertStatus(202);

        // Комментарий и ответ на комментарий
        $c1 = $this->postJson('/api/luxtalk/comment/', [
            'text' => 'Отличный пост!',
            'postId' => $postId,
            'commentId' => 0,
        ], $followerHeaders)->assertStatus(201);

        $c1Id = $c1->json('id');

        $this->postJson('/api/luxtalk/comment/', [
            'text' => 'Спасибо!',
            'postId' => $postId,
            'commentId' => $c1Id,
        ], $authorHeaders)->assertStatus(201);

        $this->getJson("/api/luxtalk/comment/{$c1Id}", $followerHeaders)
            ->assertStatus(200)
            ->assertJsonCount(1, 'comments');

        // Чужой пользователь не может редактировать пост
        $this->patchJson("/api/luxtalk/post/{$postId}", ['title' => 'Взлом'], $followerHeaders)
            ->assertStatus(403);

        $this->patchJson("/api/luxtalk/post/{$postId}", ['title' => 'Обновлённый'], $authorHeaders)
            ->assertStatus(202)
            ->assertJsonPath('title', 'Обновлённый');

        $this->deleteJson("/api/luxtalk/post/{$postId}", [], $authorHeaders)
            ->assertStatus(204);
    }
}
