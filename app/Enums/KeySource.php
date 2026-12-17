<?php

namespace App\Enums;

enum KeySource: string
{
    case User = 'user';
    case Platform = 'platform';
    case Demo = 'demo';

    public function label(): string
    {
        return match ($this) {
            self::User => 'Your API key',
            self::Platform => 'Platform key',
            self::Demo => 'Guest demo',
        };
    }
}
