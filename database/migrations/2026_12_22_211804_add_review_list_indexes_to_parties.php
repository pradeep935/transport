<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Keeps the admin registrations list fast when there are crores of rows. */
    public function up(): void
    {
        Schema::table('parties', function (Blueprint $table) {
            $table->index(['account_status_id', 'updated_at'], 'parties_status_updated_index');
            $table->index(['account_status_id', 'party_type_id', 'updated_at'], 'parties_status_type_updated_index');
            $table->index('display_name', 'parties_display_name_index');
        });
    }

    public function down(): void
    {
        Schema::table('parties', function (Blueprint $table) {
            $table->dropIndex('parties_status_updated_index');
            $table->dropIndex('parties_status_type_updated_index');
            $table->dropIndex('parties_display_name_index');
        });
    }
};
