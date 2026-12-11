<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Заполнение базы данных тестовыми аккаунтами и подписками.
     */
    public function run(): void
    {
        $testUsers = [
            [
                'id' => 123,
                'first_name' => 'Daniel',
                'last_name' => 'Shaw',
                'username' => 'dimonshev',
                'avatar_url' => 'static/avatars/dimonshev.jpg',
                'stack' => ['Python', 'Django', 'FastAPI', 'React', 'SQLAlchemy', 'PostgreSQL', 'Alembic', 'Docker'],
                'city' => 'Manchester',
                'description' => 'I am a Python backend developer from Manchester. I love writing code and helping others!',
                'subscriptions' => [],
                'password' => 'password',
            ],
            [
                'id' => 124,
                'first_name' => 'Michael',
                'last_name' => 'Serrano',
                'username' => 'michael123',
                'avatar_url' => 'static/avatars/michael123.jpg',
                'stack' => ['JavaScript', 'Node.js', 'Express.js', 'React', 'MongoDB', 'GraphQL', 'Apollo Server', 'Docker'],
                'city' => 'Buenos Aires',
                'description' => 'I am a JS developer from Buenos Aires, always in touch!',
                'subscriptions' => [123],
                'password' => 'password',
            ],
            [
                'id' => 125,
                'first_name' => 'Anna',
                'last_name' => 'Samuels',
                'username' => 'annsam',
                'avatar_url' => 'static/avatars/annsam.jpg',
                'stack' => ['Pytest', 'autotest', 'unittest', 'Python'],
                'city' => 'Manchester',
                'description' => 'I am a QA engineer nobody is afraid of :)',
                'subscriptions' => [123, 124],
                'password' => 'password',
            ],
            [
                'id' => 126,
                'first_name' => 'Alex',
                'last_name' => 'Smith',
                'username' => 'alexsmirn',
                'avatar_url' => 'static/avatars/alexsmirn.jpg',
                'stack' => ['TypeScript', 'Node.js', 'Angular'],
                'city' => 'London',
                'description' => 'I am an Angular developer, specializing in websites and freelancing!',
                'subscriptions' => [123, 124, 125],
                'password' => 'password',
            ],
            [
                'id' => 127,
                'first_name' => 'Tessa',
                'last_name' => 'Collins',
                'username' => 'tatsiko',
                'avatar_url' => 'static/avatars/tatsiko.jpg',
                'stack' => ['C++', 'Qt', 'Linux', 'CMake', 'PostgreSQL', 'C#', 'Docker'],
                'city' => 'Manchester',
                'description' => 'I am a C++ developer who went through three circles of hell and knows everything you need!',
                'subscriptions' => [123, 124, 125, 126],
                'password' => 'password',
            ],
            [
                'id' => 500,
                'first_name' => 'Test',
                'last_name' => 'Websocket',
                'username' => 'test_user_ws',
                'avatar_url' => null,
                'stack' => [],
                'city' => null,
                'description' => null,
                'subscriptions' => [],
                'password' => 'websocket',
            ],
        ];

        $subscriptionPairs = [];

        foreach ($testUsers as $item) {
            $subscriptions = $item['subscriptions'];
            $plainPassword = $item['password'];
            unset($item['subscriptions'], $item['password']);

            $user = User::query()->firstOrCreate(
                ['id' => $item['id']],
                [
                    ...$item,
                    'registered_at' => now(),
                    'password' => Hash::make($plainPassword),
                    'is_active' => true,
                ]
            );

            $subscriptionPairs[$user->id] = $subscriptions;
        }

        foreach ($subscriptionPairs as $userId => $targetIds) {
            if ($targetIds === []) {
                continue;
            }
            $user = User::query()->find($userId);
            $user?->subscriptions()->syncWithoutDetaching($targetIds);
        }

        // Тестовые боты подписываются на активных пользователей, у которых меньше 5 подписчиков.
        $botIds = [...config('api.bot_ids', [123, 124, 125, 126, 127]), config('api.ws_user_id', 500)];
        $lowSubUserIds = User::query()
            ->active()
            ->withCount('subscribers')
            ->get()
            ->filter(fn (User $user): bool => $user->subscribers_count < 5)
            ->pluck('id')
            ->all();

        if ($lowSubUserIds !== []) {
            $bots = User::query()->whereIn('id', $botIds)->get();
            foreach ($bots as $bot) {
                $targets = array_values(array_filter($lowSubUserIds, fn (int $id): bool => $id !== $bot->id));
                if ($targets !== []) {
                    $bot->subscriptions()->syncWithoutDetaching($targets);
                }
            }
        }
    }
}
