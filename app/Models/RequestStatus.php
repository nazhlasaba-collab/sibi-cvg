<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestStatus extends Model
{
    protected $table = 'request_statuses';
    public $timestamps = false;

    protected $fillable = [
        'request_number',
        'status_id',
        'date',
        'observation',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function request()
    {
        return $this->belongsTo(Request::class, 'request_number', 'request_number');
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }
}