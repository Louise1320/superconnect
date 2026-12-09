<?php

namespace App\Enums;

enum RecordSensitivity: string
{
    case Standard = 'standard';
    case Restricted = 'restricted';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standard Clinical',
            self::Restricted => 'Restricted / Confidential',
        };
    }
}
