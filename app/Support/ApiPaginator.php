<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Форматирует пагинацию в структуре, совместимой с fastapi-pagination (items, total, page, size, pages).
 */
class ApiPaginator
{
    /**
     * @param callable(mixed): mixed $mapper
     * @return array<string, mixed>
     */
    public static function paginateQuery(Builder|Relation $query, Request $request, callable $mapper): array
    {
        [$page, $size] = self::extractPageParams($request);

        $paginator = $query->paginate($size, ['*'], 'page', $page);
        $items = $paginator->getCollection()->map($mapper)->values()->all();

        return [
            'items' => $items,
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'size' => $paginator->perPage(),
            'pages' => $paginator->lastPage(),
        ];
    }

    /**
     * @param callable(mixed): mixed $mapper
     * @return array<string, mixed>
     */
    public static function paginateCollection(Collection $collection, Request $request, callable $mapper): array
    {
        [$page, $size] = self::extractPageParams($request);

        $total = $collection->count();
        $pages = $total > 0 ? (int) ceil($total / $size) : 0;
        $items = $collection->forPage($page, $size)->map($mapper)->values()->all();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'size' => $size,
            'pages' => $pages,
        ];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private static function extractPageParams(Request $request): array
    {
        $page = max(1, $request->integer('page', 1));
        $size = min(100, max(1, $request->integer('size', 50)));

        return [$page, $size];
    }
}
