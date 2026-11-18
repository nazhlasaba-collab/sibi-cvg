<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Improvement extends Model
{
    public const OWNER = 'PR';
    public const NON_OWNER = 'NP';
    public const LEASED = 'AR';
    public const CARETAKER = 'AC';
    public const OTHER = 'OT';

    public const OCCUPATIONS = [
        self::OWNER     => 'Propietario',
        self::NON_OWNER => 'No propietario',
        self::LEASED    => 'Arrendada',
        self::CARETAKER => 'Al cuido de otro',
        self::OTHER     => 'Otra',
    ];

    protected $hidden = [
        'applicant_id',
    ];

    protected $connection = 'sibi';
    protected $table = 'improvements';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'description',
        'inspection_id',
        'applicant_id',
        'occupant_occupation',
        'owner_address',
        'registry_number',
        'registry_date',
        'volume',
        'circuit',
    ];

    protected $casts = [
        'registry_number' => 'integer',
        'registry_date'   => 'date:Y-m-d',
    ];

    public function inspection()
    {
        return $this->belongsTo(Inspection::class, 'inspection_id', 'id');
    }

    public function applicant()
    {
        return $this->belongsTo(Applicant::class, 'applicant_id', 'id');
    }

    public function occupant()
    {
        return $this->hasOne(Occupant::class, 'improvement_id', 'id');
    }

    public function occupationLabel(): string
    {
        return self::OCCUPATIONS[$this->occupant_occupation] ?? '';
    }

    public static function occupationCode(?string $value): ?string
    {
        $normalized = mb_strtolower(trim((string) $value));
        $normalized = str_replace([' ', '-'], '_', $normalized);

        return match ($normalized) {
            'pr', 'propietario', 'owner' => self::OWNER,
            'np', 'no_propietario', 'non_owner' => self::NON_OWNER,
            'ar', 'arrendada', 'arrendado', 'leased' => self::LEASED,
            'ac', 'al_cuido', 'al_cuido_de_otro', 'caretaker' => self::CARETAKER,
            'ot', 'otra', 'otro', 'other' => self::OTHER,
            default => null,
        };
    }
}
