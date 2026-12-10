<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Сервис безопасного сохранения и удаления изображений в public/static.
 */
class ImageStorageService
{
    /**
     * Сохраняет загруженное изображение и возвращает относительный путь вида static/{folder}/{filename}.
     */
    public function store(UploadedFile $file, string $folder, string $prefix): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $safePrefix = preg_replace('/[^A-Za-z0-9_-]/', '_', $prefix) ?: 'file';
        $filename = sprintf('%s_%s.%s', $safePrefix, Str::lower(Str::random(8)), $extension);

        $targetDirectory = public_path('static/' . $folder);
        File::ensureDirectoryExists($targetDirectory);

        $file->move($targetDirectory, $filename);

        return 'static/' . $folder . '/' . $filename;
    }

    /**
     * Удаляет ранее сохранённое изображение из public/static, защищая от выхода за пределы каталога.
     */
    public function delete(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }

        $normalized = str_replace('\\', '/', ltrim($relativePath, '/'));
        if (! str_starts_with($normalized, 'static/')) {
            return;
        }

        $fullPath = public_path($normalized);
        $realStaticRoot = realpath(public_path('static'));
        $realTarget = realpath($fullPath);

        if ($realStaticRoot !== false && $realTarget !== false && str_starts_with($realTarget, $realStaticRoot)) {
            File::delete($realTarget);
        }
    }
}
