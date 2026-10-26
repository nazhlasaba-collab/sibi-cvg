<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Requirement extends Model
{
    protected $connection = 'sibi';
    protected $table = 'requirements';
    public $timestamps = false;

    protected $fillable = ['description', 'person_type', 'is_required'];

    protected $casts = [
        'id'          => 'integer',
        'is_required' => 'string',
        'person_type' => 'string',
    ];

    public function requests()
    {
        return $this->belongsToMany(
                Application::class,
                'request_requirements',
                'requirement_id',
                'application_id'
            )
            ->withPivot('user_id');
    }

    public function scopeRequired($query)
    {
        return $query->where('is_required', 'S');
    }

    public function scopeForPersonType($query, string $personType)
    {
        return $query->whereIn('person_type', [$personType, 'T']);
    }

    public function getIsRequiredBoolAttribute(): bool
    {
        return $this->is_required === 'S';
    }

    public function getPersonTypeLabelAttribute(): string
    {
        return match ($this->person_type) {
            'N' => 'Natural',
            'J' => 'Jurídica',
            'T' => 'Todos',
            default => 'Desconocido',
        };
    }
}