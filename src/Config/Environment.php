<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Config;

enum Environment: string
{
    case Production = 'https://api.furgonetka.pl';
    case Sandbox = 'https://api.sandbox.furgonetka.pl';

    public function webBaseUrl(): string
    {
        return match ($this) {
            self::Production => 'https://furgonetka.pl',
            self::Sandbox => 'https://sandbox.furgonetka.pl',
        };
    }
}
