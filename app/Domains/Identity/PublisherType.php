<?php

namespace App\Domains\Identity;

enum PublisherType: string
{
    case Owner = 'owner';
    case Tenant = 'tenant';
    case Agent = 'agent';
    case Provider = 'provider';

    /** @return list<string> the types currently offered */
    public static function enabled(): array
    {
        return array_values(array_filter(self::values(), fn (string $type) => (bool) config("publishers.$type.enabled")));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
