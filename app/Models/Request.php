<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Request extends Model
{
    protected $connection = 'sibi';
    protected $table = 'requests';
    protected $primaryKey = 'request_number';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'request_number',
        'ctu_id',
        'regularization_type_id',
        'adjudication_id',
        'request_type_id',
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
    ];

    protected $casts = [
        'date'                    => 'date',
        'registration_start_date' => 'date',
        'registration_end_date'   => 'date',
    ];

    /* ============================================================
     |  RELACIONES
     ============================================================ */

    /**
     * ✅ Solicitante principal.
     * La FK vive en `people.request_number` → hasOne
     */
    public function person()
    {
        return $this->hasOne(Person::class, 'request_number', 'request_number');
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

    public function requestType()
    {
        return $this->belongsTo(RequestType::class, 'request_type_id');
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
                'request_number',
                'requirement_id'
            )
            ->withPivot('user_id');
    }

    public function statuses()
    {
        return $this->hasMany(RequestStatus::class, 'request_number', 'request_number')
                    ->orderByDesc('date')
                    ->orderByDesc('status_id');
    }

    public function currentStatus()
    {
        return $this->hasOne(RequestStatus::class, 'request_number', 'request_number')
                    ->orderByDesc('date')
                    ->orderByDesc('status_id');
    }

    /**
     * ✅ Adjudicatarios de la solicitud.
     * `adjudicators.person_id` apunta a `people.person_id`.
     */
    public function applicants()
    {
        return $this->hasMany(Adjudicator::class, 'request_number', 'request_number');
    }

    /**
     * ✅ Familiares de la solicitud.
     * `families.person_id` apunta al familiar en `people`.
     * `families.request_number` apunta aquí.
     */
    public function familyMembers()
    {
        return $this->hasMany(Family::class, 'request_number', 'request_number');
    }

    /* ============================================================
     |  LÓGICA DE EXPEDIENTE
     ============================================================ */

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

    /**
     * ✅ Consulta la relación, no una columna inexistente
     */
    public function hasApplicant(): bool
    {
        return $this->person()->exists();
    }
}