<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        $schema = Schema::connection('sibi');

        if ($schema->hasTable('improvements')) {
            return;
        }

        $schema->create('improvements', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('inspection_id');
            $table->unsignedBigInteger('applicant_id')->nullable();
            $table->string('owner_address', 50)->nullable();
            $table->smallInteger('registry_number')->nullable();
            $table->date('registry_date')->nullable();
            $table->string('volume', 20)->nullable();
            $table->string('circuit', 30)->nullable();

            $table->index('inspection_id');
            $table->index('applicant_id');

            $table->foreign('inspection_id')
                ->references('id')->on('inspections')
                ->onUpdate('cascade')
                ->onDelete('cascade');

            $table->foreign('applicant_id')
                ->references('applicant_id')->on('applicants')
                ->onUpdate('cascade')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('improvements');
    }
};
