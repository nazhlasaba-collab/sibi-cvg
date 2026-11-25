<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuthoritySeeder extends Seeder
{
    /**
     * Autoridades de Bienes Inmuebles. El nombre queda separado del apellido
     * y la cédula en prefijo y número. Solo Héctor José Silva Hernández está activa.
     */
    public function run(): void
    {
        $db = DB::connection('sibi');

        foreach ($this->rows() as $row) {
            $db->table('authorities')->updateOrInsert(
                ['id' => $row['id']],
                $row
            );
        }

        $db->statement(
            "SELECT setval(pg_get_serial_sequence('authorities', 'id'), (SELECT COALESCE(MAX(id), 1) FROM authorities))"
        );

        if ($db->getSchemaBuilder()->hasTable('format_authorities')) {
            $db->table('format_authorities')->delete();

            foreach ($this->formatAuthorities() as [$formatId, $authorityId]) {
                if (! $db->table('document_formats')->where('format_id', $formatId)->exists()) {
                    continue;
                }

                $db->table('format_authorities')->insert([
                    'format_id' => $formatId,
                    'authority_id' => $authorityId,
                ]);
            }
        }
    }

    /**
     * @return array<int, array{0: int, 1: int}>
     */
    private function formatAuthorities(): array
    {
        return [
            [1, 38],
            [1, 39],
            [2, 1],
            [2, 7],
            [9, 1],
            [9, 2],
            [15, 1],
            [15, 7],
            [21, 38],
            [21, 41],
            [22, 38],
            [22, 41],
            [24, 38],
            [24, 41],
            [25, 38],
            [25, 39],
            [26, 38],
            [26, 39],
            [27, 38],
            [27, 39],
            [28, 46],
            [28, 47],
            [29, 46],
            [29, 47],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rows(): array
    {
        $people = [
            [1, '6374199', 'RODOLFO EDUARDO', 'SANZ', 'M', 'PRESIDENTE', 'Decreto presidencial N° 5.861, publicado en Gaceta Oficial de la República Bolivariana de Venezuela N° 38.869 el 13 de febrero de 2008', 'MIBAM', 'N', null, null],
            [2, '12042058', 'ABOG. GIOVANNI', 'GARCIA ARAUJO', 'M', 'GERENTE', 'Resolución del Presidente de la Corporación Venezolana de Guayana N° 018-08 de fecha 05 de marzo de 2008', 'BIENES INMUEBLES (E)', 'N', null, null],
            [7, '17850048', 'CARMEN', 'QUIROZ', 'F', 'GERENTE', 'NINGUNA RESOLUCION', 'BIENES INMUEBLES', 'N', null, null],
            [29, '16850048', 'ING. RAFAEL', 'CAPOTE', 'M', 'GERENTE', 'IPSA. N° 118.518', 'OFICINA CORPORATIVA DE ASUNTOS LEGALES', 'N', null, null],
            [31, '98944', 'HUGO', 'FERNANDEZ', 'M', 'GERENTE', 'xxxx232', 'BIENES INMUEBLES', 'N', null, null],
            [34, '3230790', 'HAYDEE', 'VALENZUELA', 'F', 'GERENTE', 'DIR N° 068-10 de fecha 15 de junio de 2010', 'BIENES INMUEBLES (E)', 'N', null, null],
            [35, '1111111', 'JOSE SALAMAT', 'KHAN FERNANDEZ', 'M', 'PRESIDENTE', 'Decreto presidencial N° 5.861, publicado en Gaceta Oficial de la República Bolivariana de Venezuela N° 38.869 el 13 de febrero de 2008', 'MIBAM', 'N', null, null],
            [38, '6397281', 'CARLOS', 'OSORIO ZAMBRANO', 'M', 'PRESIDENTE', 'Decreto Presidencial N° 29 de fecha 29 de abril del 2013, publicado en la Gaceta Oficial de la República Bolivariana de Venezuela N° 40.158 de fecha 02 de mayo de 2013', 'MIBAM', 'N', null, null],
            [39, '15640870', 'ECON. GREGORI ALEXANDER', 'NEIRA CACERES', 'M', 'GERENTE', 'Resolución del Presidente de la Corporación Venezolana de Guayana N° 024-13 de fecha 06 de junio de 2013', 'BIENES INMUEBLES', 'N', null, null],
            [40, '13911780', 'ABOG. CARLOS', 'MARTÍNEZ', 'M', 'GERENTE', 'IPSA N° 92.798', 'OFICINA CORPORATIVA DE ASUNTOS LEGALES', 'N', null, null],
            [41, '7099918', 'HUMBERTO JOSE', 'CALLES GONZALEZ', 'M', 'GERENTE', 'Delegación de Firma del Presidente de CVG, Providencia Administrativa Nº 118-2014 de fecha 18 de Septiembre de 2014', 'BIENES INMUEBLES (E)', 'N', "Providencia Administrativa Nº 118-2014\nde fecha 18/09/2014", null],
            [42, '5944426', 'JUSTO JOSE', 'NOQUERA PIETRI', 'M', 'PRESIDENTE', 'Decreto Presidenical Nº 3.108 de fecha 20 de octubre del 2017, publicado en Gaceta Oficial de la Republica Bolívariana de Venezuela Nº 41.261 de fecha 20 de octubre de 2017.', 'MIBAM', 'N', null, null],
            [43, '13207446', 'PEDRO ROLANDO', 'MALDONADO MARÍN', 'M', 'PRESIDENTE', 'Decreto Presidenical Nº 3.520 de fecha 06 de julio del 2018, publicado en Gaceta Oficial de la Republica Bolívariana de Venezuela Nº 41.434 de fecha 06 de julio de 2018.', 'MINPPIBES', 'N', null, '132074468'],
            [44, '16026600', 'LCDA. YUSMELYS', 'ROMERO', 'F', 'GERENTE', 'Resolución del Presidente de la Corporación Venezolana de Guayana N° 002-2022 de fecha 09 de Marzo de 2022', 'BIENES INMUEBLES (E)', 'N', null, '160266003'],
            [45, '16857972', 'ABOG. ISAAC MOUHAMAD', 'SALAZAR GUERRERO', 'M', 'GERENTE', 'IPSA Nº 165.651', 'OFICINA CORPORATIVA DE ASUNTOS LEGALES (E)', 'N', null, '168579728'],
            [46, '15644126', 'HECTOR JOSE', 'SILVA HERNANDEZ', 'M', 'PRESIDENTE', 'Decreto Presidencial N° 4.799, de fecha 31 de marzo de 2023, publicado en la Gaceta Oficial de la República Bolivariana de Venezuela Extraordinario N° 6.741, de la misma fecha', 'MINPPIBES', 'S', null, '156441267'],
            [47, '11367107', 'DOUGLAS RAFAEL', 'CAMACHO PARICA', 'M', 'GERENTE', 'Providencia Administrativa N° 021-2023, de fecha 12 de Junio de 2023.', 'BIENES INMUEBLES', 'N', null, '113671072'],
        ];

        return array_map(function (array $person) {
            return [
                'id'                   => $person[0],
                'cedula_prefix'        => 'V',
                'cedula'               => $person[1],
                'name'                 => $this->splitTitle($person[2])[1],
                'title'                => $this->splitTitle($person[2])[0],
                'last_name'            => $person[3],
                'gender'               => $person[4],
                'authority_type'       => $person[5],
                'resolution'           => $person[6],
                'unit'                 => $person[7],
                'active'               => $person[8],
                'signature_resolution' => $person[9],
                'rif_prefix'           => $person[10] ? 'V' : null,
                'rif'                  => $person[10],
            ];
        }, $people);
    }

    /**
     * @return array{0: ?string, 1: string}
     */
    private function splitTitle(string $name): array
    {
        $name = trim($name);

        if (preg_match('/^(ABOG|ABG|ING|ECON|LCDA|LCDO|LIC|DR|DRA|ARQ|TSU)\.?\s+(.+)$/iu', $name, $matches)) {
            return [rtrim(mb_strtoupper($matches[1]), '.') . '.', trim($matches[2])];
        }

        return [null, $name];
    }
}
