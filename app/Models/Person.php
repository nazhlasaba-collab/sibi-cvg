<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'people';
    protected $primaryKey = 'person_id';
    public    $incrementing = false;
    protected $keyType    = 'string';
    public    $timestamps = false;

  protected $fillable = [
    'person_id',
    'first_name',
    'last_name',
    'marital_status',
    'address',
    'alternate_address',
    'nationality',
    'occupation',
    'phone',
    'gender',
    'birth_date',
    'user_id',
    'tax_id_prefix',    // ← cédula: prefijo (obligatorio)
    'tax_id',           // ← cédula: número (obligatorio)
    'rif_prefix',       // ← RIF: prefijo (opcional)
    'rif',              // ← RIF: número (opcional)
    'person_type',
    'application_id',
];

    protected $casts = [
        'birth_date' => 'date',
    ];

    /* ============================
     *  Relaciones
     * ============================ */

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id', 'id');
    }

    public function legalEntity()
    {
        return $this->hasOne(LegalEntity::class, 'person_id', 'person_id');
    }

    /**
     * Vínculos familiares donde esta persona es el FAMILIAR.
     */
    public function familyLinks()
    {
        return $this->hasMany(Adjudicator::class, 'person_id', 'person_id')
            ->where('is_principal', false);
    }

    public function adjudications()
    {
        return $this->hasMany(Adjudicator::class, 'person_id', 'person_id');
    }

    /* ============================
     *  Accessors
     * ============================ */
    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}