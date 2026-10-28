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

        if ($schema->hasTable('application_deletion_histories')) {
            return;
        }

        $schema->create('application_deletion_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('application_id', 20);
            $table->json('payload');
            $table->unsignedBigInteger('deleted_by_user_id')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('deleted_at');

            $table->index('application_id');
            $table->index('deleted_at');
            $table->index('deleted_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('application_deletion_histories');
    }
};
