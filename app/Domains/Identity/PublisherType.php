<?php

namespace App\Domains\Identity;

enum PublisherType: string
{
    case Owner = 'owner';
    case Tenant = 'tenant';
    case Agent = 'agent';
    case Provider = 'provider';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
