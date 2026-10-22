<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'ambiente';

    public function up(): void
    {
        if (! Schema::connection('ambiente')->hasTable('sector_uds')) {
            Schema::connection('ambiente')->create('sector_uds', function (Blueprint $table) {
                $table->integer('id')->primary();
                $table->char('code', 3)->nullable();
                $table->string('name', 50)->nullable();

                $table->unsignedBigInteger('parish_id')->nullable()->index();

                $table->foreign('parish_id')
                    ->references('id')
                    ->on('parishes')
                    ->cascadeOnDelete();

                $table->unique(
                    ['parish_id', 'code'],
                    'sector_uds_parish_code_unique'
                );
            });
        }

        if (! Schema::connection('ambiente')->hasTable('ctus')) {
            Schema::connection('ambiente')->create('ctus', function (Blueprint $table) {
                $table->increments('id');
                $table->string('partner_code', 10)->nullable();
                $table->string('name', 50)->nullable();
                $table->string('representative_name', 40)->nullable();
                $table->string('representative_id', 11)->nullable();
                $table->string('position', 20)->nullable();
                $table->string('phone', 50)->nullable();
                $table->float('purchase_area')->nullable();
                $table->float('reserve_amount')->nullable();
                $table->float('initial_payment')->nullable();
                $table->float('discount')->nullable();
                $table->smallInteger('installment_count')->nullable();
                $table->string('registration_number', 10)->nullable();
                $table->string('protocol', 60)->nullable();
                $table->string('office', 50)->nullable();
                $table->string('year', 4)->nullable();
                $table->date('registration_date')->nullable();
                $table->smallInteger('registration_order')->default(0);
                $table->string('quarter', 40)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::connection('ambiente')->dropIfExists('ctus');
        Schema::connection('ambiente')->dropIfExists('sector_uds');
    }
};
