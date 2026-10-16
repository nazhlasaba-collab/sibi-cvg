<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->create('inspections', function (Blueprint $table) {
            $table->bigIncrements('id');

            // ⚠️ En el dump la columna es smallint, pero en la práctica
            //    el request_number es varchar(20). Lo dejamos varchar
            //    para que coincida con `requests.request_number`.
            $table->string('request_number', 20)->nullable();

            $table->date('inspection_date')->nullable();
            $table->text('observations')->nullable();
            $table->date('start_date')->nullable();
            $table->string('status', 1)->default('0');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->date('end_date')->nullable();

            $table->index('request_number');
            $table->index('status');
            $table->index('user_id');

            // FK a requests (request_number es PK de requests)
            $table->foreign('request_number')
                ->references('request_number')
                ->on('requests')
                ->onUpdate('cascade')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('inspections');
    }
};