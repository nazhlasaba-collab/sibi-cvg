<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Adjudicator extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'adjudicators';
    public    $timestamps = false;

    protected $hidden = [
        'applicant_id',
    ];

    protected $fillable = [
        'application_id',
        'applicant_id',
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

    public function applicant()
    {
        return $this->belongsTo(Applicant::class, 'applicant_id', 'id');
    }

    /** @deprecated Alias para el front. */
    public function person()
    {
        return $this->applicant();
    }

    public function relationship()
    {
        return $this->belongsTo(Relationship::class, 'relationship_id');
    }
}
