<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestStatus extends Model
{
    protected $connection = 'sibi';
    protected $table = 'request_statuses';
    public $incrementing = false;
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

    public static function record(string $requestNumber, int $statusId, string $observation): void
    {
        static::query()->updateOrInsert(
            [
                'request_number' => $requestNumber,
                'status_id' => $statusId,
            ],
            [
                'date' => now()->toDateString(),
                'observation' => $observation,
            ]
        );
    }
}