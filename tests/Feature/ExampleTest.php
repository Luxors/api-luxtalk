<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_docs_and_openapi_endpoints_respond_successfully(): void
    {
        $this->get('/')->assertRedirect('/api/luxtalk/docs');
        $this->get('/api/luxtalk/docs')
            ->assertStatus(200)
            ->assertSee('/api/luxtalk/openapi.json');
        $this->get('/api/luxtalk/redoc')
            ->assertStatus(200)
            ->assertSee('/api/luxtalk/openapi.json');
        $this->getJson('/api/luxtalk/openapi.json')
            ->assertStatus(200)
            ->assertJsonPath('openapi', '3.1.0')
            ->assertJsonPath('paths./api/luxtalk/auth/token.post.tags.0', 'auth')
            ->assertJsonMissingPath('paths./api/luxtalk/docs');
    }
}
