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

    /** Acepta el código ("0", "1") o la etiqueta del desplegable ("iniciada", "culminada"). */
    public static function fromInput(?string $value): ?self
    {
        $normalized = mb_strtolower(trim((string) $value));

        return match ($normalized) {
            '0', 'iniciada'  => self::INICIADA,
            '1', 'culminada' => self::CULMINADA,
            default          => null,
        };
    }
}