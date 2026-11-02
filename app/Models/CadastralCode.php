<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CadastralCode extends Model
{
    protected $connection = 'sibi';
    protected $table = 'cadastral_codes';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'amb', 'manz', 'par', 'sbp', 'niv', 'und',
        'inspection_id', 'sector_id', 'neighborhood_id',
        'state_code', 'municipality_code', 'parish_code', 'sector_code',
        'ctu_code', 'neighborhood_code',
    ];

    public function inspection()
    {
        return $this->belongsTo(Inspection::class, 'inspection_id', 'id');
    }

    public function sector()
    {
        return $this->belongsTo(SectorUd::class, 'sector_id', 'id');
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class, 'neighborhood_id', 'id');
    }

    public function plots()
    {
        return $this->hasMany(Plot::class, 'cadastral_code_id', 'id');
    }

    public function fullCode(): string
    {
        return implode('-', array_filter([
            $this->state_code,
            $this->municipality_code,
            $this->parish_code,
            $this->sector_code,
            $this->amb, $this->manz, $this->par, $this->sbp, $this->niv, $this->und,
        ], fn ($v) => $v !== null && $v !== ''));
    }

    public function signature(): string
    {
        return strtoupper(implode('', [
            $this->state_code,
            $this->municipality_code,
            $this->parish_code,
            $this->sector_code,
            $this->amb, $this->manz, $this->par, $this->sbp, $this->niv, $this->und,
        ]));
    }
}