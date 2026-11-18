<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Authority extends Model
{
    protected $connection = 'sibi';
    protected $table = 'authorities';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'last_name',
        'id_number',
        'cedula_prefix',
        'cedula',
        'gender',
        'authority_type',
        'resolution',
        'unit',
        'rif_prefix',
        'rif',
        'signature_resolution',
        'active',
    ];

    public function formats()
    {
        return $this->belongsToMany(
            DocumentFormat::class,
            'format_authorities',
            'authority_id',
            'format_id'
        );
    }

    public function isFemale(): bool
    {
        return strtoupper((string) $this->gender) === 'F';
    }
}
