<?php

namespace App\Enums;

enum Likelihood: int
{
    case Unknown = 0;
    case VeryUnlikely = 1;
    case Unlikely = 2;
    case Possible = 3;
    case Likely = 4;
    case VeryLikely = 5;

    public function icon(): string
    {
        return match ($this) {
            self::Unknown => 'text-body-tertiary fa-solid fa-circle',
            self::VeryUnlikely, self::Unlikely => 'text-secondary fa-solid fa-circle-check',
            self::Possible, self::Likely => 'text-warning fa-solid fa-circle-exclamation',
            self::VeryLikely => 'text-danger fa-solid fa-circle-minus',
        };
    }
}
