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
        'id_number',
        'gender',
        'authority_type',
        'resolution',
        'rif',
        'active',
    ];

    public function isFemale(): bool
    {
        return strtoupper((string) $this->gender) === 'F';
    }
}
