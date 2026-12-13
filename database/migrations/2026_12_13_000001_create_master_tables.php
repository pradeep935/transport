<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Every dropdown and status is a master table with the same base columns. */
    private const MASTERS = [
        'party_types', 'company_types', 'industries', 'business_natures', 'load_types', 'materials',
        'vehicle_types', 'body_types', 'body_lengths', 'payload_classes', 'cargo_types', 'permit_types',
        'document_types', 'employee_types', 'roles', 'permissions', 'languages', 'expense_types', 'alert_types',
        'genders', 'address_types', 'policy_types', 'otp_channels', 'otp_purposes', 'verification_types',
        'conversation_types', 'payment_methods', 'report_actions', 'post_types', 'incident_types', 'states',
        'account_statuses', 'verification_statuses', 'association_statuses', 'vehicle_statuses', 'load_statuses',
        'bid_statuses', 'trip_statuses', 'duty_statuses', 'invoice_statuses', 'payment_statuses',
    ];

    public function up(): void
    {
        foreach (self::MASTERS as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $this->base($table);

                if ($name === 'payload_classes') {
                    $table->decimal('tons_min', 6, 2)->nullable();
                    $table->decimal('tons_max', 6, 2)->nullable();
                }

                if ($name === 'document_types') {
                    $table->string('applies_to', 20);
                    $table->boolean('has_expiry')->default(false);
                    $table->boolean('is_mandatory')->default(false);
                }
            });
        }

        Schema::create('cities', function (Blueprint $table) {
            $this->base($table);
            $table->foreignId('state_id')->constrained('states');
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unique(['state_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');

        foreach (array_reverse(self::MASTERS) as $name) {
            Schema::dropIfExists($name);
        }
    }

    private function base(Blueprint $table): void
    {
        $table->id();
        $table->string('code', 100)->unique();
        $table->string('name', 150);
        $table->string('name_hi', 150)->nullable();
        $table->unsignedSmallInteger('sort_order')->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    }
};
