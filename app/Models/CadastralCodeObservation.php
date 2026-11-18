<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CadastralCodeObservation extends Model
{
    protected $connection = 'sibi';
    protected $table = 'cadastral_code_observations';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'inspection_id',
        'application_id',
        'source_application_id',
        'source_inspection_id',
        'source_cadastral_code_id',
        'state_code',
        'municipality_code',
        'parish_code',
        'sector_code',
        'ctu_code',
        'neighborhood_code',
        'amb',
        'manz',
        'par',
        'sbp',
        'niv',
        'und',
        'sector_id',
        'neighborhood_id',
    ];

    public function inspection()
    {
        return $this->belongsTo(Inspection::class, 'inspection_id', 'id');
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
}
