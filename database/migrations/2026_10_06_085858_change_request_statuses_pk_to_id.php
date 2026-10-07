<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Quitar PK compuesta si existe
        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses DROP CONSTRAINT IF EXISTS request_statuses_pkey'
        );

        // 2. Agregar columna id SOLO si no existe
        DB::connection('sibi')->statement('
            DO $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM information_schema.columns
                    WHERE table_name = \'request_statuses\' AND column_name = \'id\'
                ) THEN
                    ALTER TABLE request_statuses ADD COLUMN id bigserial;
                END IF;
            END $$;
        ');

        // 3. Crear la secuencia si no existe y asociarla
        DB::connection('sibi')->statement('
            DO $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM pg_class WHERE relname = \'request_statuses_id_seq\'
                ) THEN
                    CREATE SEQUENCE request_statuses_id_seq;
                    ALTER TABLE request_statuses ALTER COLUMN id SET DEFAULT nextval(\'request_statuses_id_seq\');
                    ALTER SEQUENCE request_statuses_id_seq OWNED BY request_statuses.id;
                END IF;
            END $$;
        ');

        // 4. Rellenar ids nulos (si los hay)
        DB::connection('sibi')->statement('
            UPDATE request_statuses
            SET id = nextval(\'request_statuses_id_seq\')
            WHERE id IS NULL
        ');

        // 5. Crear PK sobre id
        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses ADD PRIMARY KEY (id)'
        );
    }

    public function down(): void
    {
        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses DROP CONSTRAINT IF EXISTS request_statuses_pkey'
        );

        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses DROP COLUMN IF EXISTS id'
        );

        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses ADD PRIMARY KEY (request_number, status_id)'
        );
    }
};