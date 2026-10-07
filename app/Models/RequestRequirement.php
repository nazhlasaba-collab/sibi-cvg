<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestRequirement extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'request_requirements';

    protected $fillable = ['request_number', 'requirement_id', 'checked'];

    protected $casts = [
        'checked' => 'boolean',
    ];

    public function request()
    {
        return $this->belongsTo(Request::class, 'request_number', 'request_number');
    }

    public function requirement()
    {
        return $this->belongsTo(Requirement::class, 'requirement_id');
    }
}