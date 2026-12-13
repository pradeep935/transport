<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->char('mobile', 10)->unique();
            $table->timestamp('mobile_verified_at')->nullable();
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->foreignId('language_id')->constrained('languages');
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        // Laravel's own session table, used as it is.
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('otp_channel_id')->constrained('otp_channels');
            $table->string('destination');
            $table->foreignId('otp_purpose_id')->constrained('otp_purposes');
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index(['destination', 'otp_purpose_id']);
        });

        Schema::create('policy_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_type_id')->constrained('policy_types');
            $table->unsignedSmallInteger('version');
            $table->longText('body');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['policy_type_id', 'version']);
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('policy_version_id')->constrained('policy_versions');
            $table->timestamp('accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'policy_version_id']);
        });

        Schema::create('parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('party_type_id')->constrained('party_types');
            $table->string('public_code', 20)->unique();
            $table->string('display_name', 200);
            $table->foreignId('account_status_id')->constrained('account_statuses');
            $table->string('referral_code', 20)->unique();
            $table->foreignId('referred_by_party_id')->nullable()->constrained('parties');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('party_id')->unique()->constrained('parties');
            $table->string('legal_name', 200);
            $table->string('trade_name', 200)->nullable();
            $table->foreignId('company_type_id')->constrained('company_types');
            $table->foreignId('business_nature_id')->nullable()->constrained('business_natures');
            $table->foreignId('industry_id')->constrained('industries');
            $table->unsignedSmallInteger('year_established')->nullable();
            $table->char('contact_mobile', 10);
            $table->string('business_email');
            $table->string('website')->nullable();
            $table->text('pan');                              // encrypted by the model
            $table->char('pan_hash', 64)->unique();           // for duplicate detection
            $table->char('gstin', 15)->nullable()->unique();
            $table->string('cin', 21)->nullable()->unique();
            $table->unsignedInteger('fleet_size')->nullable();
            $table->unsignedInteger('location_count')->nullable();
            $table->timestamps();
        });

        Schema::create('organization_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations');
            $table->foreignId('address_type_id')->constrained('address_types');
            $table->string('line', 500);
            $table->foreignId('city_id')->constrained('cities');
            $table->char('pincode', 6);
            $table->timestamps();
            $table->unique(['organization_id', 'address_type_id']);
        });

        Schema::create('organization_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations');
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('role_id')->constrained('roles');
            $table->string('employee_code', 60)->nullable();
            $table->foreignId('employee_type_id')->constrained('employee_types');
            $table->string('designation', 120);
            $table->string('department', 120)->nullable();
            $table->date('joining_date')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_signatory')->default(false);
            $table->foreignId('account_status_id')->constrained('account_statuses');
            $table->timestamps();
            $table->unique(['organization_id', 'user_id']);
            $table->unique(['organization_id', 'employee_code']);
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles');
            $table->foreignId('permission_id')->constrained('permissions');
            $table->timestamps();
            $table->unique(['role_id', 'permission_id']);
        });

        Schema::create('member_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_member_id')->constrained('organization_members')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions');
            $table->timestamps();
            $table->unique(['organization_member_id', 'permission_id']);
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users');
            $table->foreignId('party_id')->nullable()->unique()->constrained('parties'); // owner drivers only
            $table->string('public_code', 20)->unique();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80);
            $table->date('dob');
            $table->foreignId('gender_id')->constrained('genders');
            $table->string('guardian_name', 150)->nullable();
            $table->unsignedBigInteger('photo_document_id')->nullable();  // constrained after documents exist
            $table->foreignId('current_city_id')->constrained('cities');
            $table->foreignId('birth_city_id')->nullable()->constrained('cities');
            $table->string('current_address', 500);
            $table->string('permanent_address', 500)->nullable();
            $table->char('pincode', 6);
            $table->string('emergency_name', 150)->nullable();
            $table->char('emergency_mobile', 10)->nullable();
            $table->foreignId('parent_member_id')->nullable()->constrained('organization_members'); // "Parent ID"
            $table->foreignId('duty_status_id')->constrained('duty_statuses');
            $table->foreignId('account_status_id')->constrained('account_statuses');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('driver_preferred_cities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers');
            $table->foreignId('city_id')->constrained('cities');
            $table->timestamps();
            $table->unique(['driver_id', 'city_id']);
        });

        Schema::create('driver_licences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers');
            $table->char('number_hash', 64)->unique();
            $table->text('number');                           // encrypted by the model
            $table->date('issue_date')->nullable();
            $table->date('valid_non_transport')->nullable();
            $table->date('valid_transport')->nullable();
            $table->foreignId('state_id')->constrained('states');
            $table->foreignId('verification_status_id')->constrained('verification_statuses');
            $table->timestamps();
        });

        Schema::create('driver_associations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers');
            $table->foreignId('organization_id')->constrained('organizations');
            $table->foreignId('association_status_id')->constrained('association_statuses');
            $table->string('reason', 1000)->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by_member_id')->nullable()->constrained('organization_members');
            $table->timestamps();
            // At most one pending (1) or approved (2) request per driver and organization.
            $table->string('open_key', 45)->nullable()
                ->storedAs("IF(association_status_id IN (1, 2), CONCAT(driver_id, ':', organization_id), NULL)")->unique();
        });
    }

    public function down(): void
    {
        foreach ([
            'driver_associations', 'driver_licences', 'driver_preferred_cities', 'drivers', 'member_permissions',
            'role_permissions', 'organization_members', 'organization_addresses', 'organizations', 'parties',
            'consents', 'policy_versions', 'otp_codes', 'sessions', 'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
