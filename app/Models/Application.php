<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    protected $connection = 'sibi';
    protected $table = 'application';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'ctu_id',
        'regularization_type_id',
        'adjudication_id',
        'application_type_id',
        'notes',
        'date',
        'registration_start_date',
        'registration_end_date',
        'state_id',
        'municipality_id',
        'parish_id',
        'sector_id',
        'neighborhood_id',
        'manzana',
        'sector_text',
        'parcela',
        'urb_o_sector',
        'user_id',
    ];

    protected $casts = [
        'date'                    => 'date',
        'registration_start_date' => 'date',
        'registration_end_date'   => 'date',
    ];

    public function person()
    {
        return $this->hasOne(Person::class, 'application_id', 'id');
    }

    public function state()
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    public function municipality()
    {
        return $this->belongsTo(Municipality::class, 'municipality_id');
    }

    public function parish()
    {
        return $this->belongsTo(Parish::class, 'parish_id');
    }

    public function sectorUd()
    {
        return $this->belongsTo(SectorUd::class, 'sector_id', 'id');
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class, 'neighborhood_id');
    }

    public function ctu()
    {
        return $this->belongsTo(Ctu::class, 'ctu_id');
    }

    public function applicationType()
    {
        return $this->belongsTo(ApplicationType::class, 'application_type_id');
    }

    public function regularizationType()
    {
        return $this->belongsTo(RegularizationType::class, 'regularization_type_id');
    }

    public function adjudication()
    {
        return $this->belongsTo(Adjudication::class, 'adjudication_id');
    }

    public function requirements()
    {
        return $this->belongsToMany(
                Requirement::class,
                'request_requirements',
                'application_id',
                'requirement_id'
            )
            ->withPivot('user_id');
    }

    public function statuses()
    {
        return $this->hasMany(ApplicationStatus::class, 'application_id', 'id')
                    ->orderByDesc('date')
                    ->orderByDesc('status_id');
    }

    public function currentStatus()
    {
        return $this->hasOne(ApplicationStatus::class, 'application_id', 'id')
                    ->orderByDesc('date')
                    ->orderByDesc('status_id');
    }


    public function applicants()
    {
        return $this->hasMany(Adjudicator::class, 'application_id', 'id');
    }

    public function familyMembers()
    {
        return $this->applicants()->where('is_principal', false);
    }

    

    public function applicantPersonType(): string
    {
        return $this->person?->person_type ?? 'N';
    }

    public function mandatoryRequirementIds()
    {
        return Requirement::required()
            ->forPersonType($this->applicantPersonType())
            ->pluck('id');
    }

    public function compliedRequirementIds()
    {
        return $this->requirements()->pluck('requirements.id');
    }

    public function hasAllMandatoryRequirements(): bool
    {
        $mandatory = $this->mandatoryRequirementIds();

        if ($mandatory->isEmpty()) {
            return true;
        }

        return $mandatory->diff($this->compliedRequirementIds())->isEmpty();
    }

    public function missingMandatoryRequirements()
    {
        $missingIds = $this->mandatoryRequirementIds()
                           ->diff($this->compliedRequirementIds());

        return Requirement::whereIn('id', $missingIds)->get();
    }

    public function hasApplicant(): bool
    {
        return $this->person()->exists();
    }
}