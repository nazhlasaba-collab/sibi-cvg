<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Application extends Model
{
    use SoftDeletes;

    protected $connection = 'sibi';
    protected $table = 'application';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    
    public ?int $deletedByUserId = null;

    public ?string $deletionReason = null;

    /** Campos que solo existen en la respuesta del API. */
    public const PRESENTATION_ATTRIBUTES = [
        'state',
        'municipality',
        'parish',
        'sector',
        'ctu',
        'state_name',
        'municipality_name',
        'parish_name',
        'cadastral_code',
        'current_status',
    ];

    public function getDirty()
    {
        $dirty = parent::getDirty();

        foreach (self::PRESENTATION_ATTRIBUTES as $attribute) {
            unset($dirty[$attribute]);
        }

        return $dirty;
    }

    protected static function booted(): void
    {
        static::deleting(function (Application $application) {
            if ($application->isForceDeleting()) {
                return;
            }

            ApplicationDeletionHistory::create([
                'application_id'       => $application->id,
                'payload'              => $application->buildDeletionSnapshot(),
                'deleted_by_user_id'   => $application->deletedByUserId,
                'reason'               => $application->deletionReason,
                'deleted_at'           => now(),
            ]);
        });
    }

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
        'date'                    => 'date:Y-m-d',
        'registration_start_date' => 'date:Y-m-d',
        'registration_end_date'   => 'date:Y-m-d',
    ];

    public function applicant()
    {
        return $this->hasOne(Applicant::class, 'application_id', 'id');
    }

    public function person()
    {
        return $this->applicant();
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
                'application_expedients',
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


    public function inspections()
    {
        return $this->hasMany(Inspection::class, 'application_id', 'id');
    }

    public function adjudicators()
    {
        return $this->hasMany(Adjudicator::class, 'application_id', 'id');
    }

    public function applicants()
    {
        return $this->adjudicators();
    }

    public function familyMembers()
    {
        return $this->adjudicators()->where('is_principal', false);
    }

    public function applicantType(): string
    {
        return $this->applicant?->applicant_type ?? 'N';
    }

    public function applicantPersonType(): string
    {
        return $this->applicantType();
    }

    public function mandatoryRequirementIds()
    {
        return Requirement::required()
            ->forApplicantType($this->applicantType())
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
        return $this->applicant()->exists();
    }

    public function deletionHistories()
    {
        return $this->hasMany(ApplicationDeletionHistory::class, 'application_id', 'id');
    }

    public function buildDeletionSnapshot(): array
    {
        $this->loadMissing([
            'person.legalEntity',
            'applicationType',
            'regularizationType',
            'adjudication',
            'currentStatus.status',
        ]);

        return [
            'application' => $this->toArray(),
            'applicant'   => $this->person?->toArray(),
            'legal_entity' => $this->person?->legalEntity?->toArray(),
            'status'      => $this->currentStatus?->toArray(),
        ];
    }
}