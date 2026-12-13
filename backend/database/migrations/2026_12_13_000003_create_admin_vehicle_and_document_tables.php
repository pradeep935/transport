<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email')->unique();
            $table->string('password');
            $table->foreignId('role_id')->constrained('roles');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_party_id')->constrained('parties');
            $table->string('registration_number', 13)->unique();
            $table->foreignId('vehicle_type_id')->constrained('vehicle_types');
            $table->foreignId('body_type_id')->constrained('body_types');
            $table->foreignId('body_length_id')->nullable()->constrained('body_lengths');
            $table->foreignId('payload_class_id')->constrained('payload_classes');
            $table->decimal('payload_tons', 6, 2);
            $table->foreignId('permit_type_id')->constrained('permit_types');
            $table->foreignId('vehicle_status_id')->constrained('vehicle_statuses');
            $table->foreignId('account_status_id')->constrained('account_statuses');
            $table->boolean('has_gps')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vehicle_cargo_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('cargo_type_id')->constrained('cargo_types');
            $table->timestamps();
            $table->unique(['vehicle_id', 'cargo_type_id']);
        });

        Schema::create('vehicle_permit_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('state_id')->constrained('states');
            $table->timestamps();
            $table->unique(['vehicle_id', 'state_id']);
        });

        Schema::create('vehicle_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->foreignId('driver_id')->constrained('drivers');
            $table->foreignId('assigned_by_user_id')->constrained('users');
            $table->timestamp('assigned_at');
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
            // One open assignment per vehicle and per driver.
            $table->unsignedBigInteger('current_vehicle')->nullable()
                ->storedAs('IF(removed_at IS NULL, vehicle_id, NULL)')->unique();
            $table->unsignedBigInteger('current_driver')->nullable()
                ->storedAs('IF(removed_at IS NULL, driver_id, NULL)')->unique();
        });

        Schema::create('truck_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->foreignId('party_id')->constrained('parties');
            $table->foreignId('from_city_id')->constrained('cities');
            $table->foreignId('to_city_id')->nullable()->constrained('cities');
            $table->date('available_from');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('party_id')->nullable()->constrained('parties');
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles');
            $table->foreignId('verification_type_id')->constrained('verification_types');
            $table->foreignId('verification_status_id')->constrained('verification_statuses');
            $table->string('provider', 60)->nullable();
            $table->string('provider_reference', 120)->nullable();
            $table->string('masked_number', 30)->nullable();  // never a full Aadhaar number
            $table->json('result')->nullable();
            $table->string('failure_code', 40)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('party_id')->constrained('parties');
            $table->foreignId('account_status_id')->constrained('account_statuses');
            $table->unsignedSmallInteger('version')->default(1);
            $table->json('snapshot');
            $table->timestamp('submitted_at');
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by_admin_id')->nullable()->constrained('admins');
            $table->string('remarks', 1000)->nullable();
            $table->timestamps();
            $table->unique(['party_id', 'version']);
        });

        Schema::create('approval_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained('approval_requests');
            $table->foreignId('from_status_id')->nullable()->constrained('account_statuses');
            $table->foreignId('to_status_id')->constrained('account_statuses');
            $table->foreignId('admin_id')->nullable()->constrained('admins');
            $table->string('remarks', 1000)->nullable();
            $table->timestamps();
        });

        // subject_table + subject_id deliberately have no foreign key: history outlives the record.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('admin_id')->nullable()->constrained('admins');
            $table->foreignId('party_id')->nullable()->constrained('parties');
            $table->string('action', 80);
            $table->string('subject_table', 64);
            $table->unsignedBigInteger('subject_id');
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['subject_table', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'audit_logs', 'approval_history', 'approval_requests', 'verifications', 'truck_availabilities',
            'vehicle_assignments', 'vehicle_permit_states', 'vehicle_cargo_types', 'vehicles', 'admins',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
