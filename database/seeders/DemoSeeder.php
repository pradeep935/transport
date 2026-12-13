<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\AssociationStatus;
use App\Enums\DutyStatus;
use App\Enums\LoadStatus;
use App\Enums\SignupType;
use App\Models\Admin;
use App\Models\City;
use App\Models\Driver;
use App\Models\DriverAssociation;
use App\Models\Load;
use App\Models\Master;
use App\Models\Message;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Party;
use App\Models\Post;
use App\Models\TruckAvailability;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Chat;
use App\Services\LoadService;
use App\Services\TripService;
use App\Support\Geo;
use App\Support\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

/**
 * The mockup's sample data as real records, for trying the workspace on a developer machine.
 * Run: php artisan db:seed --class=DemoSeeder   (password for every demo login: demo12345)
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'demo12345';

    public const ADMIN = 'admin@demo.test';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo data is for developer machines only.');
        }

        Admin::firstOrCreate(['email' => self::ADMIN], ['name' => 'Demo Admin', 'password' => self::PASSWORD, 'role_id' => Master::idByCode('roles', 'platform_admin')]);

        if (User::where('mobile', '9000000001')->exists()) {
            return;
        }

        $abc = $this->company('9000000001', 'maker@demo.test', SignupType::Manufacturer, 1, 'ABC Pvt Limited', 'WT-MFG-1024');
        $xyz = $this->company('9000000004', 'xyz@demo.test', SignupType::Manufacturer, 1, 'XYZ Pvt Ltd', 'WT-MFG-1025');
        $carrier = $this->company('9000000002', 'transporter@demo.test', SignupType::Transporter, 2, 'ABC Transport', 'WTT-10021');
        $raj = $this->company('9000000005', 'raj@demo.test', SignupType::Transporter, 2, 'Raj Cargo', 'WTT-10022');
        $owner = $this->driver('9812345610', 'driver@demo.test', 'Rajesh', 'Kumar', 'WT-DRV-2048', true);

        $drivers = [];
        foreach ([['9812345601', 'Rahul', 'Sharma', DutyStatus::Break], ['9812345602', 'Imran', 'Khan', DutyStatus::Active], ['9812345603', 'Suresh', 'Yadav', DutyStatus::Rest], ['9812345604', 'Ajay', 'Patil', DutyStatus::Rest]] as $i => [$mobile, $first, $last, $duty]) {
            $driver = $this->driver($mobile, strtolower($first).'@demo.test', $first, $last, 'EMP0000'.($i + 1), false, $duty);
            $drivers[] = $driver;
            $this->associate($driver, $carrier, AssociationStatus::Approved);
        }
        $this->associate($this->driver('9876500011', 'vikram@demo.test', 'Vikram', 'Meena', 'EMP00007', false), $carrier, AssociationStatus::Pending);

        $vehicles = [];
        foreach ([['RJ14XX1234', 8, 'Container', 16], ['DL01AB2345', 8, 'Closed Body', 16], ['HR36A9333', 4, 'Open Body', 20], ['MH12EF7788', 3, 'Open Body', 7], ['GJ05GH1122', 2, 'Closed Body', 1], ['RJ19LM3344', 4, 'Open Body', 25]] as [$no, $type, $body, $tons]) {
            $vehicles[$no] = $this->vehicle($carrier, $no, $type, $body, $tons);
        }
        $vehicles['MH12AB1234'] = $this->vehicle($owner, 'MH12AB1234', 8, 'Container', 16);

        // Open loads with bids.
        $open = $this->load($abc, 'Lucknow', 'Guwahati', 'Seeds', 30, 5, 'Open Body', 35000, 10000, 3, 7);
        $this->bid($open, $raj, 35000, 20000);
        $this->bid($open, $carrier, 36000, null);
        $this->load($abc, 'Jaipur', 'Mumbai', 'FMCG', 5, 3, 'Closed Body', 20000, 5000, 4, 6, 2);
        $this->load($xyz, 'Mumbai', 'Delhi', 'Machinery', 30, 5, 'Flatbed', 45000, 12000, 2, 5);
        $this->load($xyz, 'Gurugram', 'Ludhiana', 'Electronics', 5, 3, 'Container', 20000, 6000, 2, 3, 2);

        // Trips at different stages: two on the road, one won and waiting, two delivered.
        $this->trip($this->load($abc, 'Jaipur', 'Delhi', 'Electronics', 16, 8, 'Container', 42000, 15000, 0, 0), $carrier, $vehicles['RJ14XX1234'], $drivers[0], 'start', -1);
        $this->trip($this->load($abc, 'Delhi', 'Mumbai', 'Furniture', 16, 8, 'Closed Body', 58000, 20000, 0, 2), $carrier, $vehicles['DL01AB2345'], $drivers[1], 'start');
        $this->trip($this->load($abc, 'Ahmedabad', 'Pune', 'General Cargo', 20, 4, 'Open Body', 36000, 10000, 0, 2), $carrier, $vehicles['HR36A9333'], $drivers[2], 'invoice');
        $this->trip($this->load($xyz, 'Pune', 'Bengaluru', 'Agriculture Produce', 7, 3, 'Open Body', 24000, 0, 0, 2, 2), $carrier, $vehicles['MH12EF7788'], $drivers[3], 'deliver');
        $this->trip($this->load($xyz, 'Pune', 'Surat', 'Industrial Goods', 16, 8, 'Container', 28000, 9000, 0, 2), $owner, $vehicles['MH12AB1234'], $owner->driver, 'start');
        $this->trip($this->load($xyz, 'Surat', 'Indore', 'Furniture', 10, 8, 'Container', 18000, 5000, 3, 4), $owner, null, null, 'award');

        TruckAvailability::post(['vehicle_id' => $vehicles['GJ05GH1122']->id, 'party_id' => $carrier->id, 'from_city_id' => $this->city('Surat'), 'to_city_id' => $this->city('Mumbai'), 'available_from' => date('Y-m-d', strtotime('+1 day'))]);

        foreach ([[$owner, 1, 1, 'NH48 · Jaipur', 'Accident reported ahead. Traffic is moving very slowly.'], [$raj, 2, null, 'Bhiwandi · Mumbai', 'Loading bays are running about 2 hours late today.'], [$abc, 3, null, 'Lucknow', 'New gate timings at our plant: 8 AM to 8 PM.']] as [$party, $type, $incident, $place, $text]) {
            Post::create(['user_id' => $this->userOf($party), 'party_id' => $party->id, 'post_type_id' => $type, 'incident_type_id' => $incident, 'place' => $place, 'body' => $text]);
        }

        $chat = app(Chat::class)->open('load', $open->id, null, [$this->userOf($abc), $this->userOf($carrier)]);
        Message::create(['conversation_id' => $chat->id, 'sender_user_id' => $this->userOf($abc), 'body' => 'Is a 30 ton trailer available for this load?']);
    }

    private function user(string $mobile, string $email, SignupType $type): User
    {
        $user = User::create(['mobile' => $mobile, 'email' => $email, 'password' => Hash::make(self::PASSWORD), 'language_id' => 1, 'signup_type_id' => $type->value]);
        $user->forceFill(['mobile_verified_at' => date('Y-m-d H:i:s'), 'email_verified_at' => date('Y-m-d H:i:s')])->save();

        return $user;
    }

    private function party(int $typeId, string $name, string $code): Party
    {
        return Party::create(['party_type_id' => $typeId, 'public_code' => $code, 'display_name' => $name, 'account_status_id' => AccountStatus::Approved->value, 'referral_code' => 'WT-REF-'.substr(md5($code), 0, 6), 'approved_at' => date('Y-m-d H:i:s')]);
    }

    private function company(string $mobile, string $email, SignupType $signup, int $typeId, string $name, string $code): Party
    {
        $user = $this->user($mobile, $email, $signup);
        $party = $this->party($typeId, $name, $code);
        $pan = 'AAACA'.substr($mobile, -4).'A';
        $organization = Organization::create(['party_id' => $party->id, 'legal_name' => $name, 'company_type_id' => 1, 'industry_id' => 1, 'contact_mobile' => $mobile, 'business_email' => $email, 'pan' => $pan, 'pan_hash' => hash('sha256', $pan)]);
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $user->id, 'role_id' => 1, 'employee_type_id' => 3, 'designation' => 'Director', 'is_primary' => true, 'account_status_id' => AccountStatus::Approved->value]);

        return $party;
    }

    /** An owner driver returns their party; an employed driver returns the driver record. */
    private function driver(string $mobile, string $email, string $first, string $last, string $code, bool $owner, DutyStatus $duty = DutyStatus::Active): Party|Driver
    {
        $user = $this->user($mobile, $email, SignupType::Driver);
        $party = $owner ? $this->party(3, "$first $last", $code) : null;
        $driver = Driver::create(['user_id' => $user->id, 'party_id' => $party?->id, 'public_code' => $code, 'first_name' => $first, 'last_name' => $last, 'dob' => '1990-01-01', 'gender_id' => 1, 'current_city_id' => $this->city('Jaipur'), 'current_address' => 'Demo address', 'pincode' => '302001', 'duty_status_id' => $duty->value, 'account_status_id' => AccountStatus::Approved->value]);

        return $owner ? $party : $driver;
    }

    private function associate(Driver $driver, Party $carrier, AssociationStatus $status): void
    {
        DriverAssociation::create([
            'driver_id' => $driver->id, 'organization_id' => $carrier->organization->id,
            'association_status_id' => $status->value, 'requested_at' => date('Y-m-d H:i:s'),
            'decided_at' => $status === AssociationStatus::Approved ? date('Y-m-d H:i:s') : null,
        ]);
    }

    private function vehicle(Party $party, string $no, int $type, string $body, int $tons): Vehicle
    {
        return Vehicle::create([
            'owner_party_id' => $party->id, 'registration_number' => $no, 'vehicle_type_id' => $type,
            'body_type_id' => Master::idByName('body_types', $body),
            'payload_class_id' => Master::payloadClassFor($tons),
            'payload_tons' => $tons, 'permit_type_id' => 1, 'vehicle_status_id' => 1, 'account_status_id' => AccountStatus::Approved->value,
        ]);
    }

    private function city(string $name): int
    {
        return City::located()->firstWhere('name', $name)->id;
    }

    private function load(Party $maker, string $from, string $to, string $material, int $tons, int $vehicleType, string $body, int $amount, int $advance, int $pickupIn, int $deliverIn, int $loadType = 1): Load
    {
        $load = Load::create([
            'load_code' => 'tmp'.uniqid(), 'poster_party_id' => $maker->id, 'posted_by_user_id' => $this->userOf($maker), 'load_type_id' => $loadType,
            'material_id' => Master::idByName('materials', $material), 'payload_tons' => $tons, 'vehicle_type_id' => $vehicleType,
            'body_type_id' => Master::idByName('body_types', $body),
            'pickup_city_id' => $this->city($from), 'drop_city_id' => $this->city($to), 'distance_km' => Geo::distance($this->city($from), $this->city($to)),
            'pickup_date' => date('Y-m-d', strtotime("$pickupIn days")), 'expected_delivery_date' => date('Y-m-d', strtotime("$deliverIn days")),
            'offered_amount' => $amount, 'advance_amount' => $advance ?: null, 'load_status_id' => LoadStatus::Open->value,
        ]);
        $load->update(['load_code' => 'WT'.(10000 + $load->id)]);

        return $load;
    }

    private function userOf(Party $party): int
    {
        return $party->driver?->user_id ?? OrganizationMember::where('organization_id', $party->organization->id)->value('user_id');
    }

    private function bid(Load $load, Party $carrier, int $amount, ?int $advance)
    {
        return app(LoadService::class)->bid($load, Workspace::for(User::find($this->userOf($carrier))), $amount, $advance);
    }

    /** Takes a load through the real services up to the wanted stage. */
    private function trip(Load $load, Party $carrier, ?Vehicle $vehicle, ?Driver $driver, string $until, int $lateDays = 0): void
    {
        $trips = app(TripService::class);
        $ws = Workspace::for(User::find($this->userOf($carrier)));
        $trip = app(LoadService::class)->accept($load, $this->bid($load, $carrier, (int) $load->offered_amount, (int) $load->advance_amount));

        if ($until === 'award') {
            return;
        }

        $trips->assignVehicle($trip, $ws, $vehicle->registration_number);
        $trips->assignDriver($trip, $ws, $driver->id);
        $trips->consent($trip, $ws);
        $trip->update(['start_otp_verified_at' => date('Y-m-d H:i:s'), 'trip_status_id' => 3]);
        $trips->advanceReceived($trip);
        $trips->eway($trip, $ws, 'EWB-DEMO-'.$trip->id, null);
        $trips->start($trip, $ws);

        if ($lateDays) {
            $load->update(['expected_delivery_date' => date('Y-m-d', strtotime("$lateDays days")), 'pickup_date' => date('Y-m-d', strtotime("$lateDays days"))]);
        }

        if ($until === 'start') {
            return;
        }

        $trips->deliver($trip, $ws);

        if ($until === 'invoice') {
            $trips->uploadPod($trip, $ws, UploadedFile::fake()->create('pod.pdf', 10, 'application/pdf'));
            $trips->pay($trip);
        }
    }
}
