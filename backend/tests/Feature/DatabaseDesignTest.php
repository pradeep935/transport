<?php

namespace Tests\Feature;

use App\Enums;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseDesignTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    /** Laravel's own tables keep their own shape. */
    private const FRAMEWORK = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    private function columns()
    {
        return collect(DB::select('SELECT TABLE_NAME AS t, COLUMN_NAME AS c, COLUMN_KEY AS k, DATA_TYPE AS d FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()'))
            ->reject(fn ($col) => in_array($col->t, self::FRAMEWORK));
    }

    public function test_every_table_has_an_id_primary_key(): void
    {
        $tables = $this->columns()->pluck('t')->unique();
        $withId = $this->columns()->filter(fn ($col) => $col->c === 'id' && $col->k === 'PRI')->pluck('t');

        $this->assertSame([], $tables->diff($withId)->values()->all());
    }

    public function test_every_id_column_is_a_foreign_key_and_there_are_no_enum_columns(): void
    {
        $keys = collect(DB::select('SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL'))
            ->map(fn ($k) => "$k->t.$k->c");

        $loose = $this->columns()
            ->filter(fn ($col) => str_ends_with($col->c, '_id'))
            ->map(fn ($col) => "$col->t.$col->c")
            ->diff($keys)
            ->diff(['audit_logs.subject_id'])   // history must outlive the record it describes
            ->values()->all();

        $this->assertSame([], $loose);
        $this->assertSame(0, $this->columns()->where('d', 'enum')->count());
    }

    public function test_enum_values_match_the_seeded_ids(): void
    {
        $map = [
            'party_types' => Enums\PartyType::class, 'account_statuses' => Enums\AccountStatus::class,
            'verification_statuses' => Enums\VerificationStatus::class, 'association_statuses' => Enums\AssociationStatus::class,
            'vehicle_statuses' => Enums\VehicleStatus::class, 'load_statuses' => Enums\LoadStatus::class,
            'bid_statuses' => Enums\BidStatus::class, 'trip_statuses' => Enums\TripStatus::class,
            'duty_statuses' => Enums\DutyStatus::class, 'invoice_statuses' => Enums\InvoiceStatus::class,
            'payment_statuses' => Enums\PaymentStatus::class, 'languages' => Enums\Language::class,
            'signup_types' => Enums\SignupType::class, 'policy_types' => Enums\PolicyType::class,
            'otp_purposes' => Enums\OtpPurpose::class, 'otp_channels' => Enums\OtpChannel::class,
        ];

        foreach ($map as $table => $enum) {
            $expected = collect($enum::cases())->mapWithKeys(fn ($case) => [$case->value => Str::snake($case->name)])->all();
            $this->assertSame($expected, DB::table($table)->orderBy('id')->pluck('code', 'id')->all(), $table);
        }
    }

    public function test_seeding_again_creates_no_duplicates(): void
    {
        $before = [DB::table('cities')->count(), DB::table('role_permissions')->count(), DB::table('document_types')->count()];
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, [DB::table('cities')->count(), DB::table('role_permissions')->count(), DB::table('document_types')->count()]);
    }

    public function test_one_open_vehicle_assignment_per_vehicle_and_driver(): void
    {
        [$driverA, $driverB] = [$this->driver(), $this->driver()];
        $vehicle = $this->vehicle($this->party());
        $user = User::factory()->create();
        $assign = fn (int $driver) => DB::table('vehicle_assignments')->insertGetId(['vehicle_id' => $vehicle, 'driver_id' => $driver, 'assigned_by_user_id' => $user->id, 'assigned_at' => now()]);

        $first = $assign($driverA);
        $this->assertRejected(fn () => $assign($driverB));

        DB::table('vehicle_assignments')->where('id', $first)->update(['removed_at' => now()]);
        $this->assertNotNull($assign($driverB));
    }

    public function test_a_party_cannot_bid_twice_and_unknown_ids_are_refused(): void
    {
        $user = User::factory()->create();
        $poster = $this->party();
        $bidder = $this->party();
        $city = DB::table('cities')->value('id');
        $load = DB::table('loads')->insertGetId([
            'load_code' => 'WT1', 'poster_party_id' => $poster, 'posted_by_user_id' => $user->id, 'load_type_id' => 1, 'material_id' => 1,
            'payload_tons' => 5, 'vehicle_type_id' => 3, 'pickup_city_id' => $city, 'drop_city_id' => $city, 'pickup_date' => now(),
            'expected_delivery_date' => now(), 'offered_amount' => 1000, 'load_status_id' => Enums\LoadStatus::Open->value,
        ]);
        $bid = fn (int $party) => DB::table('bids')->insert(['load_id' => $load, 'bidder_party_id' => $party, 'placed_by_user_id' => $user->id, 'amount' => 900, 'bid_status_id' => Enums\BidStatus::Pending->value]);

        $this->assertTrue($bid($bidder));
        $this->assertRejected(fn () => $bid($bidder));
        $this->assertRejected(fn () => $bid(999999));
    }

    private function assertRejected(callable $write): void
    {
        try {
            $write();
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The database accepted a row it must refuse.');
    }

    private function party(): int
    {
        return DB::table('parties')->insertGetId([
            'party_type_id' => Enums\PartyType::Transporter->value, 'public_code' => Str::random(10), 'display_name' => 'Test',
            'account_status_id' => Enums\AccountStatus::Approved->value, 'referral_code' => Str::random(10),
        ]);
    }

    private function driver(): int
    {
        return DB::table('drivers')->insertGetId([
            'user_id' => User::factory()->create()->id, 'public_code' => Str::random(10), 'first_name' => 'A', 'last_name' => 'B', 'dob' => '1990-01-01',
            'gender_id' => 1, 'current_city_id' => DB::table('cities')->value('id'), 'current_address' => 'x', 'pincode' => '302001',
            'duty_status_id' => Enums\DutyStatus::Rest->value, 'account_status_id' => Enums\AccountStatus::Approved->value,
        ]);
    }

    private function vehicle(int $party): int
    {
        return DB::table('vehicles')->insertGetId([
            'owner_party_id' => $party, 'registration_number' => strtoupper(Str::random(10)), 'vehicle_type_id' => 3, 'body_type_id' => 1,
            'payload_class_id' => 5, 'payload_tons' => 5, 'permit_type_id' => 1, 'vehicle_status_id' => Enums\VehicleStatus::Available->value,
            'account_status_id' => Enums\AccountStatus::Approved->value,
        ]);
    }
}
