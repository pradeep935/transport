<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Keeps the audit log filters (who, action) fast on a very long log. */
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['admin_id', 'id'], 'audit_logs_admin_id_index');
            $table->index(['action', 'id'], 'audit_logs_action_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('audit_logs_admin_id_index');
            $table->dropIndex('audit_logs_action_id_index');
        });
    }
};
