<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Исключение при невалидном или просроченном JWT-токене.
 */
class InvalidTokenException extends RuntimeException
{
    public function __construct(
        string $message = 'Invalid token',
        public readonly int $statusCode = 403,
    ) {
        parent::__construct($message);
    }
}
