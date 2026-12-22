<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Keeps the admin documents list fast, newest first within a status. */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->index(['verification_status_id', 'id'], 'documents_status_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex('documents_status_id_index');
        });
    }
};
