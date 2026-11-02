<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        $schema = Schema::connection('sibi');

        $schema->dropIfExists('parcels');

        if ($schema->hasTable('plots')) {
            return;
        }

        $schema->create('plots', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('cadastral_code_id');
            $table->char('plot_type', 1)->default('N');
            $table->string('house_number', 15)->nullable();
            $table->string('urban_zone', 50)->nullable();
            $table->string('street', 35)->nullable();

            $table->foreign('cadastral_code_id')
                ->references('id')->on('cadastral_codes')
                ->onDelete('cascade');
        });

        DB::connection('sibi')->statement("
            ALTER TABLE plots
            ADD CONSTRAINT plots_plot_type_check
            CHECK (plot_type IN ('N', 'U'))
        ");
    }

    public function down(): void
    {
        DB::connection('sibi')->statement('
            ALTER TABLE plots
            DROP CONSTRAINT IF EXISTS plots_plot_type_check
        ');

        Schema::connection('sibi')->dropIfExists('plots');
    }
};
