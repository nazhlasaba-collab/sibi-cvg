<?php

namespace App\Http\Resources;

use App\Enums\CurrentUseEnum;
use App\Models\CadastralCodeObservation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InspectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'application_id'  => $this->application_id,
            'ctu_number'      => $this->whenLoaded('application', fn () => $this->application?->ctu?->partner_code),
            'ctu'             => $this->whenLoaded('application', fn () => $this->application?->relationLoaded('ctu') && $this->application->ctu
                ? [
                    'id'           => $this->application->ctu->id,
                    'partner_code' => $this->application->ctu->partner_code,
                    'name'         => $this->application->ctu->name,
                ]
                : null
            ),
            'registration_end_date' => $this->whenLoaded('application', fn () =>
                optional($this->application?->registration_end_date)->format('Y-m-d')
            ),
            'inspection_date' => optional($this->inspection_date)->format('Y-m-d'),
            'observations'    => $this->observations,
            'cadastral_observation' => (bool) $this->cadastral_observation,
            'start_date'      => optional($this->start_date)->format('Y-m-d'),
            'end_date'        => optional($this->end_date)->format('Y-m-d'),
            'status'          => $this->status?->value,
            'status_label'    => $this->status?->label(),
            'user_id'         => $this->user_id,

            // Solicitante de la solicitud (se usa para autocompletar al ocupante "Propietario")
            'applicant' => $this->whenLoaded('application', fn () =>
                $this->application && $this->application->relationLoaded('person') && $this->application->person
                    ? $this->personSummary($this->application->person)
                    : null
            ),

            // Pestaña Información Básica
            'cadastral_code' => $this->when(
                $this->relationLoaded('cadastralCode') || $this->relationLoaded('observedCadastralCode'),
                fn () => $this->cadastralCodePayload()
            ),

            'plot' => $this->when(
                $this->relationLoaded('cadastralCode'),
                fn () => $this->plotPayload()
            ),

            // Pestaña Linderos
            'boundary' => $this->whenLoaded('boundary', fn () => $this->boundary ? [
                'id'            => $this->boundary->id,
                'boundary_type' => $this->boundary->boundary_type,
                'type_label'    => $this->boundary->boundaryTypeLabel(),
                'north'         => $this->boundary->north,
                'south'         => $this->boundary->south,
                'east'          => $this->boundary->east,
                'west'          => $this->boundary->west,
                'sketch_path'   => $this->boundary->sketch_path,
            ] : null),

            // Pestaña Bienhechurías (después de linderos, antes de datos del terreno)
            'improvements' => $this->whenLoaded('improvements', fn () =>
                $this->improvements->map(fn ($item) => [
                    'id'                   => $item->id,
                    'description'          => $item->description,
                    'occupant_occupation'  => $item->occupant_occupation,
                    'occupation_label'     => $item->occupationLabel(),
                    'owner_address'        => $item->owner_address,
                    'registry_number' => $item->registry_number,
                    'registry_date'   => optional($item->registry_date)->format('Y-m-d'),
                    'volume'          => $item->volume,
                    'circuit'         => $item->circuit,
                    'occupant' => $item->relationLoaded('occupant') && $item->occupant
                        ? [
                            'id'           => $item->occupant->id,
                            'applicant'    => $item->occupant->relationLoaded('applicant') && $item->occupant->applicant
                                ? $this->personSummary($item->occupant->applicant)
                                : null,
                        ]
                        : null,
                ])
            ),

            'benefactions' => $this->whenLoaded('benefactions', fn () =>
                $this->benefactions->map(fn ($b) => [
                    'id'                      => $b->id,
                    'occupation_type'         => $b->occupation_type,
                    'owner_first_name'        => $b->owner_first_name,
                    'owner_last_name'         => $b->owner_last_name,
                    'owner_id_type'           => $b->owner_id_type,
                    'owner_id_number'         => $b->owner_id_number,
                    'registry_number'         => $b->registry_number,
                    'registry_date'           => optional($b->registry_date)->format('Y-m-d'),
                    'registry_volume'         => $b->registry_volume,
                    'registry_circuit'        => $b->registry_circuit,
                    'owner_address'           => $b->owner_address,
                    'benefaction_description' => $b->benefaction_description,

                    'occupants' => $b->relationLoaded('occupants')
                        ? $b->occupants->map(fn ($o) => [
                            'id'           => $o->id,
                            'is_applicant' => $this->application_id !== null
                                && $o->relationLoaded('person')
                                && $o->person?->application_id === $this->application_id,
                            'person'       => $o->relationLoaded('person') && $o->person
                                ? $this->personSummary($o->person)
                                : null,
                        ])
                        : [],
                ])
            ),

            // Pestaña Datos del Terreno
            'land_data' => $this->whenLoaded('landData', fn () => $this->landData ? [
                'road_service'        => $this->landData->road_service,
                'electricity_service' => $this->landData->electricity_service,
                'water_service'       => $this->landData->water_service,
                'transport_service'   => $this->landData->transport_service,
                'phone_service'       => $this->landData->phone_service,
                'topography'          => $this->landData->topography,
                'current_use'         => $this->landData->current_use,
                'current_use_label'   => CurrentUseEnum::fromInput($this->landData->current_use)?->label(),
                'zoning'              => $this->landData->zoning,
                'unit_price'          => $this->landData->unit_price,
                'land_area'           => $this->landData->land_area,
                'total_price'         => $this->landData->total_price,
            ] : null),

            // Pestaña Datos Operativos
            'operational_data' => $this->whenLoaded('operationalData', fn () => $this->operationalData ? [
                'technician_id'      => $this->operationalData->technician_id,
                'technician_name'    => $this->operationalData->technician_name
                    ?: ($this->operationalData->relationLoaded('technician')
                        ? $this->operationalData->technician?->name
                        : null),
                'technician_agency'  => $this->operationalData->relationLoaded('technician')
                    ? $this->operationalData->technician?->agency
                    : null,
                'coordinator_id'     => $this->operationalData->coordinator_id,
                'coordinator_name'   => $this->operationalData->coordinator_name
                    ?: ($this->operationalData->relationLoaded('coordinator')
                        ? $this->operationalData->coordinator?->name
                        : null),
                'committee_number'   => $this->operationalData->committee_number,
                'reviewed_by'        => $this->operationalData->reviewed_by,
                'occupant_full_name' => $this->operationalData->occupant_full_name,
                'occupant_id_number' => $this->operationalData->occupant_id_number,
            ] : null),
        ];
    }

    protected function cadastralCodePayload(): ?array
    {
        $code = $this->cadastralCode ?? $this->observedCadastralCode;
        if (! $code) {
            return null;
        }

        $payload = [
            'id'                => $code->id,
            'state_code'        => $code->state_code,
            'municipality_code' => $code->municipality_code,
            'parish_code'       => $code->parish_code,
            'sector_code'       => $code->sector_code,
            'ctu_code'          => $code->ctu_code,
            'neighborhood_code' => $code->neighborhood_code,
            'amb'               => $code->amb,
            'manz'              => $code->manz,
            'par'               => $code->par,
            'sbp'               => $code->sbp,
            'niv'               => $code->niv,
            'und'               => $code->und,
            'full_code'         => $code->fullCode(),
            'sector_id'         => $code->sector_id,
            'neighborhood_id'   => $code->neighborhood_id,
        ];

        if ($code instanceof CadastralCodeObservation) {
            $payload['observed'] = true;
            $payload['source_application_id'] = $code->source_application_id;
        }

        return $payload;
    }

    protected function plotPayload(): ?array
    {
        $code = $this->cadastralCode;
        if (! $code || ! $code->relationLoaded('plots')) {
            return null;
        }

        $plot = $code->plots->first();
        if (! $plot) {
            return null;
        }

        return [
            'id'           => $plot->id,
            'urban_zone'   => $plot->urban_zone,
            'street'       => $plot->street,
            'house_number' => $plot->house_number,
        ];
    }

    protected function personSummary($person): array
    {
        return [
            'id'            => $person->id,
            'cedula_prefix' => $person->cedula_prefix,
            'cedula'        => $person->cedula,
            'first_name'    => $person->first_name,
            'last_name'     => $person->last_name,
            'nationality'   => $person->nationality,
            'person_type'   => $person->person_type,
            'phone'         => $person->phone,
            'address'       => $person->address,
        ];
    }
}
