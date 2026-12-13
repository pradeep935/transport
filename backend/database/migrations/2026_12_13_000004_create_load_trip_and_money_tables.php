<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loads', function (Blueprint $table) {
            $table->id();
            $table->string('load_code', 20)->unique();
            $table->foreignId('poster_party_id')->constrained('parties');
            $table->foreignId('posted_by_user_id')->constrained('users');
            $table->foreignId('load_type_id')->constrained('load_types');
            $table->foreignId('material_id')->constrained('materials');
            $table->decimal('payload_tons', 6, 2);
            $table->foreignId('vehicle_type_id')->constrained('vehicle_types');
            $table->foreignId('body_type_id')->nullable()->constrained('body_types');
            $table->foreignId('pickup_city_id')->constrained('cities');
            $table->foreignId('drop_city_id')->constrained('cities');
            $table->string('pickup_address', 500)->nullable();
            $table->string('drop_address', 500)->nullable();
            $table->unsignedInteger('distance_km')->nullable();
            $table->date('pickup_date');
            $table->date('expected_delivery_date');
            $table->decimal('offered_amount', 12, 2);
            $table->decimal('advance_amount', 12, 2)->nullable();
            $table->foreignId('load_status_id')->constrained('load_statuses');
            $table->timestamp('price_raised_at')->nullable();   // "Offer more" is allowed once
            $table->timestamps();
            $table->softDeletes();
            $table->index(['load_status_id', 'pickup_date']);
            $table->index(['pickup_city_id', 'drop_city_id']);
        });

        Schema::create('bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('load_id')->constrained('loads');
            $table->foreignId('bidder_party_id')->constrained('parties');
            $table->foreignId('placed_by_user_id')->constrained('users');
            $table->decimal('amount', 12, 2);
            $table->decimal('advance_amount', 12, 2)->nullable(); // null = negotiable
            $table->foreignId('bid_status_id')->constrained('bid_statuses');
            $table->timestamp('raised_at')->nullable();
            $table->timestamps();
            $table->unique(['load_id', 'bidder_party_id']);
        });

        Schema::create('bid_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bid_id')->constrained('bids')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->decimal('advance_amount', 12, 2)->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });

        Schema::create('load_dismissals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('load_id')->constrained('loads');
            $table->foreignId('party_id')->constrained('parties');
            $table->timestamps();
            $table->unique(['load_id', 'party_id']);
        });

        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('load_id')->constrained('loads');
            $table->foreignId('accepted_bid_id')->unique()->constrained('bids');
            $table->foreignId('carrier_party_id')->constrained('parties');
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles');
            $table->foreignId('driver_id')->nullable()->constrained('drivers');
            $table->foreignId('trip_status_id')->constrained('trip_statuses');
            $table->decimal('agreed_amount', 12, 2);
            $table->decimal('agreed_advance', 12, 2)->default(0);
            $table->timestamp('consent_at')->nullable();
            $table->foreignId('consent_user_id')->nullable()->constrained('users');
            $table->timestamp('start_otp_verified_at')->nullable();
            $table->timestamp('advance_received_at')->nullable();
            $table->string('eway_bill_number', 30)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('eta_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->unsignedBigInteger('pod_document_id')->nullable();  // constrained after documents exist
            $table->string('cancelled_reason', 500)->nullable();
            $table->timestamps();
            // One live trip per load; a cancelled trip (status 10) may be replaced.
            $table->unsignedBigInteger('live_load')->nullable()
                ->storedAs('IF(trip_status_id <> 10, load_id, NULL)')->unique();
        });

        Schema::create('trip_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->foreignId('trip_status_id')->constrained('trip_statuses');
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('trip_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->decimal('speed_kmph', 5, 1)->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();
            $table->index(['trip_id', 'recorded_at']);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_type_id')->constrained('document_types');
            $table->foreignId('party_id')->nullable()->constrained('parties');
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles');
            $table->foreignId('trip_id')->nullable()->constrained('trips');
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('storage_key');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size_bytes');
            $table->char('sha256', 64)->index();
            $table->string('scan_result', 20)->nullable();
            $table->string('number', 60)->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_upto')->nullable()->index();
            $table->foreignId('verification_status_id')->constrained('verification_statuses');
            $table->foreignId('reviewed_by_admin_id')->nullable()->constrained('admins');
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason', 1000)->nullable();
            $table->foreignId('uploaded_by_user_id')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('drivers', function (Blueprint $table) {
            $table->foreign('photo_document_id')->references('id')->on('documents');
        });

        Schema::table('trips', function (Blueprint $table) {
            $table->foreign('pod_document_id')->references('id')->on('documents');
        });

        Schema::create('trip_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips');
            $table->foreignId('expense_type_id')->constrained('expense_types');
            $table->decimal('amount', 12, 2);
            $table->decimal('litres', 8, 2)->nullable();
            $table->foreignId('document_id')->nullable()->constrained('documents');
            $table->timestamps();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_type_id')->constrained('alert_types');
            $table->foreignId('party_id')->constrained('parties');
            $table->foreignId('load_id')->nullable()->constrained('loads');
            $table->foreignId('trip_id')->nullable()->constrained('trips');
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles');
            $table->string('message', 500);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('trip_id')->constrained('trips');
            $table->foreignId('from_party_id')->constrained('parties');
            $table->foreignId('to_party_id')->constrained('parties');
            $table->decimal('amount', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->date('due_date');
            $table->date('invoice_date');
            $table->foreignId('invoice_status_id')->constrained('invoice_statuses');
            $table->foreignId('document_id')->nullable()->constrained('documents');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices'); // advances precede the invoice
            $table->foreignId('trip_id')->constrained('trips');
            $table->foreignId('payer_party_id')->constrained('parties');
            $table->foreignId('payee_party_id')->constrained('parties');
            $table->decimal('amount', 12, 2);
            $table->boolean('is_advance')->default(false);
            $table->foreignId('payment_status_id')->constrained('payment_statuses');
            $table->foreignId('payment_method_id')->constrained('payment_methods');
            $table->string('gateway_reference', 120)->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('drivers', fn (Blueprint $table) => $table->dropForeign(['photo_document_id']));
        Schema::table('trips', fn (Blueprint $table) => $table->dropForeign(['pod_document_id']));

        foreach ([
            'payments', 'invoices', 'alerts', 'trip_expenses', 'documents', 'trip_locations',
            'trip_status_history', 'trips', 'load_dismissals', 'bid_revisions', 'bids', 'loads',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
