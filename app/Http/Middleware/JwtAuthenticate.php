<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\InvalidTokenException;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware аутентификации по Bearer JWT-токену.
 */
class JwtAuthenticate
{
    public function __construct(private readonly JwtService $jwtService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            return response()->json(['detail' => 'Not authenticated'], 401);
        }

        try {
            $user = $this->jwtService->resolveUser($token, JwtService::ACCESS_TYPE);
        } catch (InvalidTokenException $e) {
            return response()->json(['detail' => $e->getMessage()], $e->statusCode);
        }

        Auth::setUser($user);
        $request->setUserResolver(static fn () => $user);

        return $next($request);
    }
}
