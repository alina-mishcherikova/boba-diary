<?php

declare(strict_types=1);

namespace App\Enum;

enum ReportStatus: int
{
    case Pending = 1;
    case Accepted = 2;
    case Rejected = 3;

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Accepted => 'Accepté',
            self::Rejected => 'Rejeté',
        };
    }
}
