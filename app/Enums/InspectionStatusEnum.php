<?php

namespace App\Enums;

enum InspectionStatusEnum: string
{
    case INICIADA  = '0';
    case CULMINADA = '1';

    public function label(): string
    {
        return match ($this) {
            self::INICIADA  => 'Iniciada',
            self::CULMINADA => 'Culminada',
        };
    }

    public function isCulminada(): bool
    {
        return $this === self::CULMINADA;
    }

    public function isIniciada(): bool
    {
        return $this === self::INICIADA;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function fromValue(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::INICIADA;
    }
}