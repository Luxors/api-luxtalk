<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Support\FuzzyMatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Сервис фильтрации и сортировки пользователей.
 */
class AccountFilterService
{
    /**
     * Разрешённые поля сортировки (camelCase/snake_case -> колонка БД).
     */
    private const array ALLOWED_SORT_FIELDS = [
        'id' => 'id',
        'username' => 'username',
        'first_name' => 'first_name',
        'last_name' => 'last_name',
        'city' => 'city',
        'registered_at' => 'registered_at',
        'created_at' => 'created_at',
    ];

    /**
     * Применяет сортировку и фильтры (city, stack, firstName, lastName, firstLastName) и возвращает коллекцию.
     *
     * @return Collection<int, User>
     */
    public function filter(Builder|BelongsToMany $query, Request $request, bool $useCombinedName = false): Collection
    {
        $this->applyOrderBy($query, $request);

        /** @var Collection<int, User> $users */
        $users = $query->get();

        $city = trim((string) $request->query('city', ''));
        $stackRaw = trim((string) $request->query('stack', ''));
        $firstName = trim((string) $request->query('firstName', $request->query('first_name', '')));
        $lastName = trim((string) $request->query('lastName', $request->query('last_name', '')));
        $firstLastName = trim((string) $request->query('firstLastName', $request->query('first_last_name', '')));

        if ($city !== '') {
            $users = $users->filter(
                fn (User $user): bool => $this->containsCaseInsensitive((string) ($user->city ?? ''), $city)
            );
        }

        if ($stackRaw !== '') {
            $needles = array_values(array_filter(
                array_map(static fn (string $item): string => mb_strtolower(trim($item)), explode(',', $stackRaw)),
                static fn (string $item): bool => $item !== ''
            ));

            if ($needles !== []) {
                $users = $users->filter(function (User $user) use ($needles): bool {
                    $userStack = is_array($user->stack) ? $user->stack : [];
                    foreach ($userStack as $tech) {
                        foreach ($needles as $needle) {
                            if ($this->fuzzyMatch((string) $tech, $needle)) {
                                return true;
                            }
                        }
                    }

                    return false;
                });
            }
        }

        if ($useCombinedName) {
            if ($firstLastName !== '') {
                $users = $users->filter(
                    fn (User $user): bool => $this->fuzzyMatch((string) ($user->first_name ?? ''), $firstLastName)
                        || $this->fuzzyMatch((string) ($user->last_name ?? ''), $firstLastName)
                );
            }
        } else {
            if ($firstName !== '') {
                $users = $users->filter(
                    fn (User $user): bool => $this->fuzzyMatch((string) ($user->first_name ?? ''), $firstName)
                );
            }

            if ($lastName !== '') {
                $users = $users->filter(
                    fn (User $user): bool => $this->fuzzyMatch((string) ($user->last_name ?? ''), $lastName)
                );
            }
        }

        return $users->values();
    }

    private function applyOrderBy(Builder|BelongsToMany $query, Request $request): void
    {
        $orderBy = $request->query('orderBy', $request->query('order_by', []));
        $fields = is_array($orderBy) ? $orderBy : array_filter(explode(',', (string) $orderBy));

        $applied = false;
        foreach ($fields as $rawField) {
            $rawField = trim((string) $rawField);
            if ($rawField === '') {
                continue;
            }

            $direction = str_starts_with($rawField, '-') ? 'desc' : 'asc';
            $cleanField = ltrim($rawField, '+-');
            $snakeField = Str::snake($cleanField);

            if (isset(self::ALLOWED_SORT_FIELDS[$snakeField])) {
                $query->orderBy(self::ALLOWED_SORT_FIELDS[$snakeField], $direction);
                $applied = true;
            }
        }

        if (! $applied) {
            $query->orderBy('users.id');
        }
    }

    private function containsCaseInsensitive(string $haystack, string $needle): bool
    {
        if ($haystack === '') {
            return false;
        }

        return mb_stripos($haystack, $needle, 0, 'UTF-8') !== false;
    }

    /**
     * Нечёткое сравнение строк (substring + триграммы pg_trgm).
     */
    private function fuzzyMatch(string $haystack, string $needle): bool
    {
        return FuzzyMatcher::matches($haystack, $needle);
    }
}
