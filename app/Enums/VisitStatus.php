<?php

namespace App\Enums;

enum VisitStatus: string
{
    case Waiting = 'waiting';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Eloped = 'eloped';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::Eloped => 'Eloped',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function activeValues(): array
    {
        return [
            self::Waiting->value,
            self::InProgress->value,
        ];
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Eloped], true);
    }
}
