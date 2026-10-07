<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ctus')) {
            Schema::create('ctus', function (Blueprint $table) {
                $table->increments('id');

                // Association data
                $table->string('partner_code', 10)->nullable();
                $table->string('name', 50)->nullable();
                $table->string('representative_name', 40)->nullable();
                $table->string('representative_id', 11)->nullable();
                $table->string('position', 20)->nullable();
                $table->string('phone', 50)->nullable();

                // Financial data
                $table->float('purchase_area')->nullable();
                $table->float('reserve_amount')->nullable();
                $table->float('initial_payment')->nullable();
                $table->float('discount')->nullable();

                // Registration data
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
        Schema::dropIfExists('ctus');
    }
};
