<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationStatus extends Model
{
    protected $connection = 'sibi';
    protected $table = 'application_statuses';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'application_id',
        'status_id',
        'date',
        'observation',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id', 'id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }

    public static function record(string $applicationId, int $statusId, string $observation): void
    {
        static::query()->updateOrInsert(
            [
                'application_id' => $applicationId,
                'status_id' => $statusId,
            ],
            [
                'date' => now()->toDateString(),
                'observation' => $observation,
            ]
        );
    }
}
