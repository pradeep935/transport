<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_settings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            // Encrypted JSON of the service's fields, keys and passwords included.
            $table->text('settings');
            $table->boolean('is_active')->default(false);
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_settings');
    }
};
