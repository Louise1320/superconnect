<?php

namespace App\Services;

final readonly class AbacDecision
{
    public function __construct(
        public bool $allowed,
        public string $reason,
    ) {}

    public static function allow(string $reason = 'Authorized by ABAC policy.'): self
    {
        return new self(true, $reason);
    }

    public static function deny(string $reason): self
    {
        return new self(false, $reason);
    }
}
