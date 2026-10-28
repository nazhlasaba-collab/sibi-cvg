<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationDeletionHistory extends Model
{
    protected $connection = 'sibi';
    protected $table = 'application_deletion_histories';
    public $timestamps = false;

    protected $fillable = [
        'application_id',
        'payload',
        'deleted_by_user_id',
        'reason',
        'deleted_at',
    ];

    protected $casts = [
        'payload'    => 'array',
        'deleted_at' => 'datetime',
    ];
}
