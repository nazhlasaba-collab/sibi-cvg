<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestRequirement extends Model
{
    protected $connection = 'sibi';
    protected $table = 'request_requirements';
    protected $primaryKey = 'requirement_id';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['requirement_id', 'request_number', 'user_id'];

    public function request()
    {
        return $this->belongsTo(Request::class, 'request_number', 'request_number');
    }

    public function requirement()
    {
        return $this->belongsTo(Requirement::class, 'requirement_id');
    }
}