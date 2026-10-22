<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Adjudicator extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'adjudicators';
    public    $timestamps = false;

    protected $fillable = [
        'application_id',
        'person_id',
        'relationship_id',
        'is_principal',
    ];

    protected $casts = [
        'is_principal' => 'boolean',
    ];

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id', 'id');
    }

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id', 'person_id');
    }

    public function relationship()
    {
        return $this->belongsTo(Relationship::class, 'relationship_id');
    }
}
