<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Типы изображений сообщества.
 */
enum CommunityImageType: string
{
    case Banner = 'BANNER';
    case Avatar = 'AVATAR';
}
