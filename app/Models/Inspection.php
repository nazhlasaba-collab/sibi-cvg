<?php

namespace App\Models;

use App\Enums\InspectionStatusEnum;
use Illuminate\Database\Eloquent\Model;

class Inspection extends Model
{
    protected $connection = 'sibi';
    protected $table = 'inspections';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'application_id',
        'inspection_date',
        'observations',
        'cadastral_observation',
        'start_date',
        'status',
        'user_id',
        'end_date',
    ];

    protected $casts = [
        'inspection_date' => 'date:Y-m-d',
        'start_date'      => 'date:Y-m-d',
        'end_date'        => 'date:Y-m-d',
        'cadastral_observation' => 'boolean',
        'status'          => InspectionStatusEnum::class,
    ];

    /* ============================================================
     |  RELACIONES
     ============================================================ */

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id', 'id');
    }

    public function cadastralCode()
    {
        return $this->hasOne(CadastralCode::class, 'inspection_id', 'id');
    }

    public function observedCadastralCode()
    {
        return $this->hasOne(CadastralCodeObservation::class, 'inspection_id', 'id');
    }

    public function boundary()
    {
        return $this->hasOne(Boundary::class, 'inspection_id', 'id');
    }

    public function improvements()
    {
        return $this->hasMany(Improvement::class, 'inspection_id', 'id');
    }

    public function landData()
    {
        return $this->hasOne(LandData::class, 'inspection_id', 'id');
    }

    public function operationalData()
    {
        return $this->hasOne(OperationalData::class, 'inspection_id', 'id');
    }

    public function benefactions()
    {
        return $this->hasMany(Benefaction::class, 'inspection_id', 'id');
    }

    /* ============================================================
     |  HELPERS DE FLUJO
     ============================================================ */

    public function isCulminada(): bool
    {
        return $this->status === InspectionStatusEnum::CULMINADA;
    }

    public function isIniciada(): bool
    {
        return $this->status === InspectionStatusEnum::INICIADA;
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? '—';
    }

    public static function canCreateNewFor(string $applicationId): bool
    {
        return ! self::where('application_id', $applicationId)
            ->where('status', InspectionStatusEnum::INICIADA->value)
            ->exists();
    }

    public static function activeInspectionFor(string $applicationId): ?self
    {
        return self::where('application_id', $applicationId)
            ->where('status', InspectionStatusEnum::INICIADA->value)
            ->first();
    }
}