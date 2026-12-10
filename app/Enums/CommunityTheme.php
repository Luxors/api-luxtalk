<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Доступные тематики сообществ.
 */
enum CommunityTheme: string
{
    case Programming = 'PROGRAMMING';
    case Technology = 'TECHNOLOGY';
    case Education = 'EDUCATION';
    case Sport = 'SPORT';
    case Other = 'OTHER';
}
