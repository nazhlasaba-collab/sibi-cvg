<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('sibi')->hasTable('application_statuses')) {
            Schema::connection('sibi')->create('application_statuses', function (Blueprint $table) {
                $table->string('application_id', 20);
                $table->unsignedInteger('status_id');

                $table->date('date')->nullable();
                $table->string('observation', 255)->nullable();

                $table->primary(['application_id', 'status_id']);

                $table->foreign('application_id')
                      ->references('request_number')->on('requests')
                      ->cascadeOnUpdate()
                      ->cascadeOnDelete();

                $table->foreign('status_id')
                      ->references('id')->on('statuses')
                      ->cascadeOnUpdate()
                      ->cascadeOnDelete();

                $table->index('application_id');
                $table->index('status_id');
            });
        }
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('application_statuses');
    }
};
