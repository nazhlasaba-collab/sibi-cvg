<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Relationship extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'relationships';
    public    $timestamps = false;

    protected $fillable = ['name'];

    public function families()
    {
        return $this->hasMany(Family::class, 'relationship_id');
    }
}