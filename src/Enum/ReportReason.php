<?php

declare(strict_types=1);

namespace App\Enum;

enum ReportReason: int
{
    case IncorrectInformation = 1;
    case ClosedOrMoved = 2;
    case InappropriateContent = 3;
    case Duplicate = 4;
    case Other = 5;

    public function label(): string
    {
        return match ($this) {
            self::IncorrectInformation => 'Informations incorrectes',
            self::ClosedOrMoved => 'Fermé ou déplacé',
            self::InappropriateContent => 'Contenu inapproprié',
            self::Duplicate => 'Doublon',
            self::Other => 'Autre',
        };
    }
}
