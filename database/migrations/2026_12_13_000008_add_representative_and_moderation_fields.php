<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_members', function (Blueprint $table) {
            $table->string('name', 150)->nullable()->after('user_id');
            $table->timestamp('deactivated_at')->nullable();
        });

        Schema::table('admins', function (Blueprint $table) {
            $table->timestamp('disabled_at')->nullable();
            $table->text('two_factor_secret')->nullable();          // encrypted by the model
            $table->timestamp('two_factor_confirmed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('organization_members', fn (Blueprint $table) => $table->dropColumn(['name', 'deactivated_at']));
        Schema::table('admins', fn (Blueprint $table) => $table->dropColumn(['disabled_at', 'two_factor_secret', 'two_factor_confirmed_at']));
    }
};
