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

    protected $fillable = ['requirement_id', 'application_id', 'user_id'];

    public function request()
    {
        return $this->belongsTo(Application::class, 'application_id', 'id');
    }

    public function requirement()
    {
        return $this->belongsTo(Requirement::class, 'requirement_id');
    }
}