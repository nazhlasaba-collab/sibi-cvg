<?php

namespace App\Enums;

enum CurrentUseEnum: string
{
    case RESIDENCIAL = 'R';
    case COMERCIAL = 'C';
    case RESIDENCIAL_COMERCIAL = 'RC';
    case SIN_USO = 'S';
    case OTRO = 'O';

    public function label(): string
    {
        return match ($this) {
            self::RESIDENCIAL => 'Residencial',
            self::COMERCIAL => 'Comercial',
            self::RESIDENCIAL_COMERCIAL => 'Res/Com',
            self::SIN_USO => 'Sin uso',
            self::OTRO => 'Otro',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function fromInput(?string $value): ?self
    {
        $raw = mb_strtolower(trim((string) $value));
        $compact = str_replace([' ', '_', '/', '-'], '', $raw);

        return match (true) {
            in_array($raw, ['r', 'residencial'], true) => self::RESIDENCIAL,
            in_array($raw, ['c', 'comercial'], true) => self::COMERCIAL,
            in_array($compact, ['rc', 'rescom', 'residencialcomercial'], true) => self::RESIDENCIAL_COMERCIAL,
            in_array($compact, ['s', 'sinuso'], true) => self::SIN_USO,
            in_array($raw, ['o', 'otro'], true) => self::OTRO,
            default => null,
        };
    }
}
