<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Requirement extends Model
{
    protected $connection = 'sibi';
    protected $table = 'requirements';
    public $timestamps = false;

    protected $hidden = [
        'applicant_type',
    ];

    protected $appends = [
        'person_type',
    ];

    protected $fillable = [
        'description',
        'applicant_type',
        'person_type',
        'is_required',
        'is_active',
    ];

    protected $casts = [
        'id'          => 'integer',
        'is_required' => 'string',
        'is_active'   => 'boolean',
    ];

    public function getPersonTypeAttribute(): ?string
    {
        return $this->attributes['applicant_type'] ?? null;
    }

    public function setPersonTypeAttribute(?string $value): void
    {
        if ($value !== null) {
            $this->attributes['applicant_type'] = $value;
        }
    }

    public function applications()
    {
        return $this->belongsToMany(
                Application::class,
                'application_expedients',
                'requirement_id',
                'application_id'
            )
            ->withPivot('user_id');
    }

    public function scopeRequired($query)
    {
        return $query->where('is_required', 'S');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForApplicantType($query, string $applicantType)
    {
        return $query->whereIn('applicant_type', [$applicantType, 'T']);
    }

    /** @deprecated Alias para el front. */
    public function scopeForPersonType($query, string $personType)
    {
        return $query->whereIn('applicant_type', [$personType, 'T']);
    }

    public function getIsRequiredBoolAttribute(): bool
    {
        return $this->is_required === 'S';
    }

    public function getApplicantTypeLabelAttribute(): string
    {
        return match ($this->attributes['applicant_type'] ?? null) {
            'N' => 'Natural',
            'J' => 'Jurídica',
            'T' => 'Todos',
            default => 'Desconocido',
        };
    }

    
    public function getPersonTypeLabelAttribute(): string
    {
        return $this->applicant_type_label;
    }
}