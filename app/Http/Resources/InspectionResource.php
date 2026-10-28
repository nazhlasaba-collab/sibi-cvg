<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InspectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'application_id'  => $this->application_id,
            'inspection_date' => optional($this->inspection_date)->format('Y-m-d'),
            'observations'    => $this->observations,
            'start_date'      => optional($this->start_date)->format('Y-m-d'),
            'end_date'        => optional($this->end_date)->format('Y-m-d'),
            'status'          => $this->status?->value,
            'status_label'    => $this->status?->label(),
            'user_id'         => $this->user_id,

            // Solicitante de la solicitud (se usa para autocompletar al ocupante "Propietario")
            'applicant' => $this->whenLoaded('request', fn () =>
                $this->request && $this->request->relationLoaded('person') && $this->request->person
                    ? $this->personSummary($this->request->person)
                    : null
            ),

            // Pestaña Información Básica
            'cadastral_code' => $this->whenLoaded('cadastralCode', fn () => $this->cadastralCode ? [
                'id'                => $this->cadastralCode->id,
                'state_code'        => $this->cadastralCode->state_code,
                'municipality_code' => $this->cadastralCode->municipality_code,
                'parish_code'       => $this->cadastralCode->parish_code,
                'sector_code'       => $this->cadastralCode->sector_code,
                'ctu_code'          => $this->cadastralCode->ctu_code,
                'neighborhood_code' => $this->cadastralCode->neighborhood_code,
                'amb'               => $this->cadastralCode->amb,
                'manz'              => $this->cadastralCode->manz,
                'par'               => $this->cadastralCode->par,
                'sbp'               => $this->cadastralCode->sbp,
                'niv'               => $this->cadastralCode->niv,
                'und'               => $this->cadastralCode->und,
                'full_code'         => $this->cadastralCode->fullCode(),
                'sector_id'         => $this->cadastralCode->sector_id,
                'neighborhood_id'   => $this->cadastralCode->neighborhood_id,
            ] : null),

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

            // Pestaña Bienhechurías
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
                            'person_id'    => $o->person_id,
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
                'zoning'              => $this->landData->zoning,
                'unit_price'          => $this->landData->unit_price,
                'land_area'           => $this->landData->land_area,
                'total_price'         => $this->landData->total_price,
            ] : null),

            // Pestaña Datos Operativos
            'operational_data' => $this->whenLoaded('operationalData', fn () => $this->operationalData ? [
                'technician_id'      => $this->operationalData->technician_id,
                'technician_name'    => $this->operationalData->relationLoaded('technician')
                    ? $this->operationalData->technician?->name
                    : null,
                'technician_agency'  => $this->operationalData->relationLoaded('technician')
                    ? $this->operationalData->technician?->agency
                    : null,
                'coordinator_id'     => $this->operationalData->coordinator_id,
                'coordinator_name'   => $this->operationalData->relationLoaded('coordinator')
                    ? $this->operationalData->coordinator?->name
                    : null,
                'committee_number'   => $this->operationalData->committee_number,
                'reviewed_by'        => $this->operationalData->reviewed_by,
                'occupant_full_name' => $this->operationalData->occupant_full_name,
                'occupant_id_number' => $this->operationalData->occupant_id_number,
            ] : null),
        ];
    }

    protected function personSummary($person): array
    {
        return [
            'person_id'     => $person->person_id,
            'cedula_prefix' => $person->cedula_prefix,
            'cedula'        => $person->cedula,
            'first_name'    => $person->first_name,
            'last_name'     => $person->last_name,
            'person_type'   => $person->person_type,
            'phone'         => $person->phone,
            'address'       => $person->address,
        ];
    }
}
