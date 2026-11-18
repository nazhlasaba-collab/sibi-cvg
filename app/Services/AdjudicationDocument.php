<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\ApplicationType;
use App\Models\Authority;
use App\Models\DocumentFormat;
use App\Models\Inspection;
use App\Support\SpanishNumber;

class AdjudicationDocument
{
    public function activeFormat(Application $application): ?DocumentFormat
    {
        $type = (int) $application->application_type_id === ApplicationType::RURAL ? 'R' : 'U';

        return DocumentFormat::query()
            ->where('status', 'A')
            ->where('format_type', $type)
            ->where('form', 'S')
            ->orderByDesc('format_id')
            ->first();
    }

    public function fill(Application $application, Inspection $inspection, string $template): string
    {
        $values = $this->values($application, $inspection);

        return preg_replace_callback(
            '/<\$([A-Za-z0-9_]+)>|\$([A-Za-z0-9_]+)\$/',
            function (array $match) use ($values) {
                $key = strtolower($match[1] !== '' ? $match[1] : $match[2]);
                if (! array_key_exists($key, $values) || $values[$key] === null || $values[$key] === '') {
                    return $match[0];
                }

                return htmlspecialchars((string) $values[$key], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            },
            $template
        ) ?? $template;
    }

    protected function values(Application $application, Inspection $inspection): array
    {
        $application->loadMissing(['applicant', 'ctu', 'sectorUd']);
        $inspection->loadMissing(['cadastralCode.plots', 'cadastralCode.neighborhood', 'boundary', 'landData']);

        $values = [
            'norte' => 'NORTE',
            'sur'   => 'SUR',
            'este'  => 'ESTE',
            'oeste' => 'OESTE',
        ];

        $this->putApplicant($values, $application->applicant);
        $this->putPresident($values);
        $this->putLocation($values, $application, $inspection);
        $this->putLand($values, $inspection);

        return $values;
    }

    protected function putApplicant(array &$values, ?Applicant $applicant): void
    {
        if (! $applicant) {
            return;
        }

        $female = strtoupper((string) $applicant->gender) === 'F';

        $values['ciudadano'] = $female ? 'a la ciudadana' : 'al ciudadano';
        $values['venezolano'] = $female ? 'venezolana' : 'venezolano';
        $values['adjudicatario'] = $female ? 'LA ADJUDICATARIA' : 'EL ADJUDICATARIO';
        $values['beneficiario'] = $female ? 'beneficiaria' : 'beneficiario';
        $values['unico'] = $female ? 'única' : 'único';
        $values['propietario'] = $female ? 'propietaria' : 'propietario';
        $values['identificado'] = $female ? 'identificada' : 'identificado';
        $values['nomb_solicitante'] = mb_strtoupper(trim($applicant->first_name . ' ' . $applicant->last_name), 'UTF-8');
        $values['ci_solicitante'] = $this->identity($applicant->cedula_prefix, $applicant->cedula);
        $values['rif_solicitante'] = $this->identity($applicant->rif_prefix, $applicant->rif);
        $values['edocivil_solicitante'] = $applicant->marital_status;
    }

    protected function putPresident(array &$values): void
    {
        $president = Authority::query()
            ->where('authority_type', 'PRESIDENTE')
            ->where('active', 'S')
            ->orderByDesc('id')
            ->first();

        if (! $president) {
            return;
        }

        $female = $president->isFemale();
        $values['ciudadano_p'] = $female ? 'la ciudadana' : 'el ciudadano';
        $values['nomb_presidente'] = mb_strtoupper(trim($president->name . ' ' . $president->last_name), 'UTF-8');
        $values['venezolano_p'] = $female ? 'venezolana' : 'venezolano';
        $values['ci_presidente'] = $this->identity($president->cedula_prefix, $president->cedula) ?: $president->id_number;
        $values['rif_presidente'] = $president->rif;
        $values['resolucion_p'] = $president->resolution;
    }

    protected function putLocation(array &$values, Application $application, Inspection $inspection): void
    {
        $ctu = $application->ctu;
        if ($ctu) {
            $values['nombre_comite'] = $ctu->name;
            $values['nro_ctu'] = $ctu->partner_code;
        }

        $sector = $application->sectorUd;
        if ($sector?->name) {
            $values['und_desarrollo'] = $sector->name;
        }

        $code = $inspection->cadastralCode;
        if (! $code) {
            return;
        }

        $values['nro_parcelario'] = $code->par;
        $values['cod_catastral'] = $code->fullCode();

        $plot = $code->plots->first();
        $place = [];
        if ($plot?->urban_zone) {
            $place[] = 'la Urb. ' . $plot->urban_zone;
        } elseif ($code->neighborhood?->name) {
            $place[] = $code->neighborhood->name;
        } elseif ($sector?->name) {
            $place[] = $sector->name;
        }
        if ($plot?->street) {
            $place[] = $plot->street;
        }
        if ($plot?->house_number) {
            $place[] = 'casa ' . $plot->house_number;
        }
        if ($place !== []) {
            $values['ubicacion'] = implode(', ', $place);
        }

        $boundary = $inspection->boundary;
        if ($boundary) {
            $values['lindero_no'] = $boundary->north;
            $values['lindero_so'] = $boundary->south;
            $values['lindero_ne'] = $boundary->east;
            $values['lindero_se'] = $boundary->west;
        }
    }

    protected function putLand(array &$values, Inspection $inspection): void
    {
        $area = $inspection->landData?->land_area;
        if ($area === null || $area === '') {
            return;
        }

        [$areaWords, $areaNumber] = SpanishNumber::meters((float) $area);
        $values['area_parcela'] = $areaWords;
        $values['area_metros'] = $areaNumber;

        [$priceWords, $priceNumber] = SpanishNumber::bolivares((float) $area * 0.001);
        $values['precio_parcela'] = $priceWords;
        $values['precio_centimos'] = $priceNumber;
    }

    protected function identity(?string $prefix, ?string $number): ?string
    {
        $number = trim((string) $number);
        if ($number === '') {
            return null;
        }

        $prefix = strtoupper(trim((string) $prefix));

        return $prefix !== '' ? $prefix . '-' . $number : $number;
    }
}
