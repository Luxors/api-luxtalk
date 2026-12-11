<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

/**
 * Контроллер OpenAPI-схемы и интерактивной документации (Swagger UI / ReDoc).
 */
class DocsController extends Controller
{
    public function swagger(): Response
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>LuxTalk API — Swagger UI</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
</head>
<body>
    <div id="swagger-ui"></div>
    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
        SwaggerUIBundle({
            url: '/api/luxtalk/openapi.json',
            dom_id: '#swagger-ui',
            persistAuthorization: true
        });
    </script>
</body>
</html>
HTML;

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function redoc(): Response
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>LuxTalk API — ReDoc</title>
</head>
<body>
    <redoc spec-url="/api/luxtalk/openapi.json"></redoc>
    <script src="https://cdn.redoc.ly/redoc/latest/bundles/redoc.standalone.js"></script>
</body>
</html>
HTML;

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function openApi(): JsonResponse
    {
        $paths = [];
        $excludedPrefixes = ['up', 'storage', 'docs', 'redoc', 'openapi.json'];

        foreach (Route::getRoutes() as $route) {
            $uri = ltrim($route->uri(), '/');
            $trimmedUri = str_starts_with($uri, 'api/luxtalk/')
                ? substr($uri, strlen('api/luxtalk/'))
                : $uri;

            if (
                $uri === ''
                || in_array(explode('/', $uri)[0], $excludedPrefixes, true)
                || in_array(explode('/', $trimmedUri)[0], $excludedPrefixes, true)
            ) {
                continue;
            }

            $openApiPath = '/' . $uri;
            $tag = explode('/', $trimmedUri)[0];
            $requiresAuth = in_array('jwt.auth', $route->gatherMiddleware(), true);

            foreach ($route->methods() as $method) {
                if (in_array($method, ['HEAD', 'OPTIONS'], true)) {
                    continue;
                }

                $lowerMethod = strtolower($method);
                $operation = [
                    'tags' => [$tag],
                    'summary' => $route->getActionName(),
                    'responses' => [
                        '200' => ['description' => 'Успешный ответ'],
                    ],
                ];

                if ($requiresAuth) {
                    $operation['security'] = [['bearerAuth' => []]];
                }

                $paths[$openApiPath][$lowerMethod] = $operation;
            }
        }

        return response()->json([
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'LuxTalk API',
                'version' => '1.0.0',
                'description' => 'REST API и WebSocket-сервер социальной сети LuxTalk на Laravel + SQLite + Workerman.',
            ],
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'JWT',
                    ],
                ],
            ],
            'paths' => $paths,
        ]);
    }
}
