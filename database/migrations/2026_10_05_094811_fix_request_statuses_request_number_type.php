<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Quitar la PK actual
        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses DROP CONSTRAINT IF EXISTS request_statuses_pkey'
        );

        // 2. Cambiar el tipo integer → varchar(20)
        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses 
             ALTER COLUMN request_number TYPE varchar(20) 
             USING request_number::varchar'
        );

        // 3. Volver a crear la PK compuesta
        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses 
             ADD PRIMARY KEY (request_number, status_id)'
        );

        // 4. Agregar la FK que faltaba hacia `requests`
        DB::connection('sibi')->statement('
            ALTER TABLE request_statuses
            ADD CONSTRAINT request_statuses_request_number_foreign
            FOREIGN KEY (request_number) 
            REFERENCES requests(request_number)
            ON UPDATE CASCADE 
            ON DELETE CASCADE
        ');
    }

    public function down(): void
    {
        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses DROP CONSTRAINT IF EXISTS request_statuses_request_number_foreign'
        );
        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses DROP CONSTRAINT IF EXISTS request_statuses_pkey'
        );
        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses 
             ALTER COLUMN request_number TYPE integer 
             USING request_number::integer'
        );
        DB::connection('sibi')->statement(
            'ALTER TABLE request_statuses 
             ADD PRIMARY KEY (request_number, status_id)'
        );
    }
};
