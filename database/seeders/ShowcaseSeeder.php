<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\AssociationStatus;
use App\Enums\DutyStatus;
use App\Enums\InvoiceStatus;
use App\Enums\LoadStatus;
use App\Enums\PartyType;
use App\Enums\PaymentStatus;
use App\Enums\SignupType;
use App\Enums\TripStatus;
use App\Enums\VehicleStatus;
use App\Enums\VerificationStatus;
use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\Bid;
use App\Models\City;
use App\Models\Driver;
use App\Models\DriverAssociation;
use App\Models\DriverLicence;
use App\Models\Invoice;
use App\Models\Load;
use App\Models\Master;
use App\Models\Message;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Post;
use App\Models\Trip;
use App\Models\TruckAvailability;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\Verification;
use App\Onboarding\Onboarding;
use App\Services\Chat;
use App\Services\LoadService;
use App\Services\TripService;
use App\Support\Files;
use App\Support\Geo;
use App\Support\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * A fuller, made-up business for showing the product to a client: company profiles, fleet papers,
 * six months of finished trips, live trips, open loads, community posts and an admin review queue.
 * Adds to the DemoSeeder records; running it again changes nothing.
 * Run: php artisan db:seed --class=ShowcaseSeeder   (password for every login: demo12345)
 */
class ShowcaseSeeder extends Seeder
{
    /** The first pending applicant; its account also marks that this seeder has run. */
    private const APPLICANT = '9000000011';

    private const CITIES = ['Jaipur', 'Delhi', 'Mumbai', 'Ahmedabad', 'Pune', 'Bengaluru', 'Surat', 'Indore', 'Lucknow', 'Kanpur', 'Nagpur', 'Hyderabad', 'Chennai', 'Kolkata', 'Ludhiana', 'Gurugram'];

    /** Material, tonnes, vehicle type ID, body type, freight per kilometre in rupees. */
    private const CARGO = [
        ['FMCG', 16, 8, 'Container', 46], ['Cement', 25, 4, 'Open Body', 52], ['Electronics', 7, 3, 'Closed Body', 34],
        ['Machinery', 30, 5, 'Flatbed', 68], ['Furniture', 10, 8, 'Container', 38], ['Agriculture Produce', 16, 4, 'Open Body', 42],
        ['Industrial Goods', 20, 8, 'Container', 49], ['Construction Materials', 25, 7, 'Tipper', 55], ['Seeds', 7, 3, 'Open Body', 30],
    ];

    private int $admin;

    private int $sample = 0;

    public function run(): void
    {
        $this->call(DemoSeeder::class);

        if (User::where('mobile', self::APPLICANT)->exists()) {
            return;
        }

        $maker = $this->partyOf('9000000001');
        $secondMaker = $this->partyOf('9000000004');
        $carrier = $this->partyOf('9000000002');
        $secondCarrier = $this->partyOf('9000000005');
        $owner = $this->partyOf('9812345610');
        $this->admin = (int) DB::table('admins')->where('email', DemoSeeder::ADMIN)->value('id');

        DB::transaction(function () use ($maker, $secondMaker, $carrier, $secondCarrier, $owner) {
            $this->profiles($maker, $secondMaker, $carrier, $secondCarrier);
            $this->fleet($carrier, $secondCarrier, $owner);
            $this->history([$maker, $secondMaker], $carrier, $secondCarrier, $owner);
            $this->liveTrips([$maker, $secondMaker], $carrier);
            $this->openLoads([$maker, $secondMaker], [$carrier, $secondCarrier, $owner]);
            $this->community($maker, $secondMaker, $carrier, $secondCarrier, $owner);
            $this->messages($maker, $secondMaker, $carrier, $owner);
            $this->activity($maker, $carrier);
            $this->applicants();
        });
    }

    private function profiles(Party $maker, Party $secondMaker, Party $carrier, Party $secondCarrier): void
    {
        $rows = [
            [$maker, 'Aravali Foods', 'Aravali Foods Private Limited', 'Neha Agarwal', 'Plot 12, Sitapura Industrial Area', 'Jaipur', '302022', '08', 'AAKCA4821F', 'U15490RJ2012PTC038214', 2012, 5, 3, null],
            [$secondMaker, 'Deccan Industries', 'Deccan Industries Limited', 'Sanjay Kulkarni', 'Gat 45, Chakan MIDC Phase II', 'Pune', '410501', '27', 'AABCD7390K', 'L29100PN2006PLC021877', 2006, 5, 4, null],
            [$carrier, 'Shree Balaji Roadlines', 'Shree Balaji Roadlines Private Limited', 'Vikas Choudhary', '7, Transport Nagar, Agra Road', 'Jaipur', '302003', '08', 'AAJCS6158M', 'U60231RJ2015PTC047902', 2015, 3, 6, 12],
            [$secondCarrier, 'Marudhar Cargo Movers', 'Marudhar Cargo Movers', 'Mahendra Rathore', 'Shop 18, Bhiwandi Godown Complex', 'Mumbai', '400070', '27', 'AAXFM2047P', null, 2018, 3, 2, 4],
        ];

        foreach ($rows as [$party, $name, $legal, $director, $line, $city, $pincode, $state, $pan, $cin, $year, $nature, $locations, $fleet]) {
            $party->update(['display_name' => $name]);
            $organization = $party->organization;
            $domain = strtolower(str_replace(' ', '', $name)).'.example';
            $organization->update([
                'legal_name' => $legal, 'trade_name' => $name, 'business_nature_id' => $nature === 3 ? Master::idByCode('business_natures', 'transporter') : Master::idByCode('business_natures', 'shipper'),
                'year_established' => $year, 'website' => "https://www.$domain", 'business_email' => "accounts@$domain",
                'pan' => $pan, 'pan_hash' => hash('sha256', $pan), 'gstin' => $state.$pan.'1Z5', 'cin' => $cin,
                'location_count' => $locations, 'fleet_size' => $fleet,
            ]);
            $organization->setAddress(1, $line, $this->city($city), $pincode);
            foreach (array_filter(['pan' => $pan, 'gstin' => $state.$pan.'1Z5', 'cin' => $cin]) as $type => $number) {
                Verification::queue($type, Onboarding::mask($number), ['party_id' => $party->id]);
            }
            Verification::markVerified('party_id', $party->id);
            OrganizationMember::where('organization_id', $organization->id)->where('is_primary', true)
                ->update(['name' => $director, 'is_signatory' => true, 'employee_code' => 'EMP-001', 'department' => 'Management', 'joining_date' => "$year-04-01"]);

            foreach (['company_pan', 'gst_certificate', 'incorporation', 'address_proof', 'authorized_proof', 'bank_proof'] as $type) {
                $this->paper($type, ['party_id' => $party->id], $this->userOf($party), $type === 'address_proof' ? date('Y-m-d', strtotime('+14 months')) : null);
            }
        }

        foreach ([[$maker, '9000000021', 'pooja', 'Pooja Sharma', 'Dispatch Manager', 'operations_manager'], [$maker, '9000000022', 'arun', 'Arun Mathur', 'Accounts Executive', 'finance_manager'],
            [$carrier, '9000000023', 'deepak', 'Deepak Saini', 'Fleet Manager', 'fleet_manager'], [$carrier, '9000000024', 'kavita', 'Kavita Joshi', 'Compliance Officer', 'document_compliance_manager']] as $i => [$party, $mobile, $login, $name, $designation, $role]) {
            $user = $this->user($mobile, "$login@demo.test", $party->party_type_id === PartyType::Manufacturer->value ? SignupType::Manufacturer : SignupType::Transporter);
            OrganizationMember::create([
                'organization_id' => $party->organization->id, 'user_id' => $user->id, 'role_id' => Master::idByCode('roles', $role),
                'name' => $name, 'designation' => $designation, 'employee_type_id' => 1, 'employee_code' => 'EMP-10'.($i + 1),
                'account_status_id' => AccountStatus::Approved->value,
            ]);
        }
    }

    private function fleet(Party $carrier, Party $secondCarrier, Party $owner): void
    {
        foreach (['RJ14XX1234' => 'RJ14GC4821', 'DL01AB2345' => 'DL01LM7745', 'HR36A9333' => 'HR55AK9033', 'MH12EF7788' => 'MH12QW6190', 'GJ05GH1122' => 'GJ05BT2256', 'RJ19LM3344' => 'RJ19GF8412', 'MH12AB1234' => 'MH14HG5307'] as $old => $new) {
            Vehicle::where('registration_number', $old)->update(['registration_number' => $new]);
        }

        foreach ([['RJ14GD1180', 8, 'Container', 16, VehicleStatus::Available], ['RJ14GE5521', 4, 'Open Body', 25, VehicleStatus::Available], ['RJ14GF9034', 8, 'Container', 20, VehicleStatus::Available],
            ['RJ32GA2210', 5, 'Flatbed', 30, VehicleStatus::Loading], ['RJ14GH6678', 7, 'Tipper', 25, VehicleStatus::Holding], ['RJ14GJ3090', 3, 'Closed Body', 7, VehicleStatus::Maintenance],
            ['RJ27GB7412', 4, 'Open Body', 20, VehicleStatus::Breakdown]] as [$number, $type, $body, $tons, $status]) {
            $this->vehicle($carrier, $number, $type, $body, $tons, $status);
        }

        foreach ([['MH04KU2041', 8, 'Container', 16], ['MH43BX8890', 4, 'Open Body', 20], ['MH04KV7716', 3, 'Closed Body', 7]] as [$number, $type, $body, $tons]) {
            $this->vehicle($secondCarrier, $number, $type, $body, $tons, VehicleStatus::Available);
        }

        // Every vehicle gets its five papers; a few run out soon or have run out, so renewal alerts show.
        $due = ['RJ14GD1180' => ['insurance', '+12 days'], 'RJ14GE5521' => ['puc', '+6 days'], 'RJ27GB7412' => ['fitness', '-20 days'], 'MH14HG5307' => ['puc', '+21 days']];

        foreach (Vehicle::whereIn('owner_party_id', [$carrier->id, $secondCarrier->id, $owner->id])->orderBy('id')->get() as $index => $vehicle) {
            foreach (['rc' => 40, 'insurance' => 8, 'puc' => 5, 'fitness' => 14, 'permit' => 20] as $type => $months) {
                $soon = ($due[$vehicle->registration_number][0] ?? null) === $type ? $due[$vehicle->registration_number][1] : null;
                $this->paper(
                    $type,
                    ['party_id' => $vehicle->owner_party_id, 'vehicle_id' => $vehicle->id, 'number' => strtoupper($type).'-'.(48000 + $vehicle->id * 37)],
                    $this->userOf(Party::find($vehicle->owner_party_id)),
                    date('Y-m-d', strtotime($soon ?? '+'.($months + $index % 4).' months')),
                );
            }
        }

        foreach ([['9812345621', 'Mukesh', 'Gurjar', 'Ajmer Road'], ['9812345622', 'Harish', 'Saini', 'Sanganer'], ['9812345623', 'Ramesh', 'Bishnoi', 'Murlipura'],
            ['9812345624', 'Sunil', 'Jat', 'Jhotwara'], ['9812345625', 'Govind', 'Kumawat', 'Vidhyadhar Nagar'], ['9812345626', 'Salim', 'Qureshi', 'Ramganj']] as $i => [$mobile, $first, $last, $address]) {
            $user = $this->user($mobile, strtolower($first).'.'.strtolower($last).'@demo.test', SignupType::Driver);
            $driver = Driver::create([
                'user_id' => $user->id, 'public_code' => 'EMP'.(20011 + $i), 'first_name' => $first, 'last_name' => $last, 'dob' => (1984 + $i).'-0'.($i + 1).'-15', 'gender_id' => 1,
                'current_city_id' => $this->city('Jaipur'), 'current_address' => $address, 'pincode' => '30200'.($i + 2), 'duty_status_id' => ($i === 5 ? DutyStatus::Rest : DutyStatus::Active)->value,
                'account_status_id' => AccountStatus::Approved->value,
            ]);
            DriverAssociation::create(['driver_id' => $driver->id, 'organization_id' => $carrier->organization->id, 'association_status_id' => AssociationStatus::Approved->value, 'requested_at' => $this->ago(120 - $i * 9), 'decided_at' => $this->ago(118 - $i * 9)]);
        }

        foreach (Driver::orderBy('id')->get() as $i => $driver) {
            $driver->update([
                'birth_city_id' => $this->city(self::CITIES[$i % 8]), 'emergency_name' => ['Sita Devi', 'Rakesh Sharma', 'Farida Khan', 'Manju Yadav'][$i % 4], 'emergency_mobile' => '98290'.(11200 + $i),
                'current_address' => $driver->current_address === 'Demo address' ? (14 + $i).', Shastri Nagar' : $driver->current_address,
            ]);
            $number = 'RJ14 2015'.(1000000 + $driver->id * 7919);
            DriverLicence::saveFor($driver->id, [
                'number' => encrypt($number, false), 'number_hash' => hash('sha256', $number), 'issue_date' => '2015-0'.(1 + $i % 9).'-10',
                'valid_transport' => date('Y-m-d', strtotime('+'.(9 + $i * 3).' months')), 'state_id' => City::whereKey($this->city('Jaipur'))->value('state_id'),
                'verification_status_id' => VerificationStatus::Verified->value,
            ]);
            $this->paper('driving_licence', ['party_id' => $driver->party_id, 'user_id' => $driver->user_id], $driver->user_id);
            $driver->preferCities([$this->city(self::CITIES[($i + 1) % 8]), $this->city(self::CITIES[($i + 4) % 8])]);
        }

        foreach ($this->carrierDrivers($carrier) as $i => $driver) {
            $vehicle = Vehicle::where('owner_party_id', $carrier->id)->orderBy('id')->skip($i)->first();

            if ($vehicle) {
                VehicleAssignment::assign($vehicle->id, $driver->id, $this->userOf($carrier));
            }
        }
    }

    /** Six months of delivered trips, so payments, analytics and dashboards have something to add up. */
    private function history(array $makers, Party $carrier, Party $secondCarrier, Party $owner): void
    {
        $drivers = $this->carrierDrivers($carrier);
        $vehicles = Vehicle::where('owner_party_id', $carrier->id)->orderBy('id')->get();
        $secondVehicles = Vehicle::where('owner_party_id', $secondCarrier->id)->orderBy('id')->get();
        $ownerVehicle = Vehicle::where('owner_party_id', $owner->id)->orderBy('id')->firstOrFail();

        // Oldest first, so that newer trips also have the newer numbers. Index 0 is the latest one.
        for ($i = 47; $i >= 0; $i--) {
            $delivered = 2 + (int) round($i * 3.6);
            $who = match (true) {
                $i % 6 === 4 => $owner,
                $i % 6 === 5 => $secondCarrier,
                default => $carrier,
            };
            [$load, $bid] = $this->wonLoad($makers[$i % 2], $who, $i, $delivered + 3, $delivered, $i % 4 === 1 || $i === 2 ? 0 : 0.3);
            $vehicle = match ($who->id) {
                $owner->id => $ownerVehicle,
                $secondCarrier->id => $secondVehicles[$i % $secondVehicles->count()],
                default => $vehicles[$i % $vehicles->count()],
            };
            $driver = match ($who->id) {
                $owner->id => $owner->driver,
                $secondCarrier->id => null,
                default => $drivers[$i % $drivers->count()],
            };
            $this->finish($load, $bid, $who, $vehicle, $driver, $delivered, $i);
        }
    }

    /** Fills in every step of a delivered trip, dated in the past. */
    private function finish(Load $load, $bid, Party $carrier, Vehicle $vehicle, ?Driver $driver, int $daysAgo, int $i): void
    {
        $trip = app(LoadService::class)->accept($load, $bid);
        $user = $this->userOf($carrier);
        $started = $this->ago($daysAgo + 2);
        // Every ninth trip arrives a day late, so the on-time figure is not a flat 100%.
        $delivered = $this->ago($daysAgo - ($i % 9 === 8 ? 1 : 0));
        $pod = Files::store($this->file('Proof of delivery'), 'pod', $user, ['trip_id' => $trip->id, 'party_id' => $carrier->id]);

        $trip->update([
            'vehicle_id' => $vehicle->id, 'driver_id' => $driver?->id, 'consent_at' => $this->ago($daysAgo + 3), 'consent_user_id' => $user,
            'start_otp_verified_at' => $started, 'advance_received_at' => $started, 'eway_bill_number' => (string) (331000000000 + $trip->id * 9173),
            'started_at' => $started, 'eta_at' => $this->ago($daysAgo), 'delivered_at' => $delivered, 'pod_document_id' => $pod->id,
            'trip_status_id' => TripStatus::Closed->value, 'created_at' => $this->ago($daysAgo + 4),
        ]);
        $load->update(['load_status_id' => LoadStatus::Delivered->value]);

        $advance = (float) $trip->agreed_advance;
        // Older invoices are paid; a few were left open so that every payment tab has rows.
        $settled = ! in_array($i, [0, 1, 2, 3, 9, 14], true);
        $paid = $settled ? (float) $trip->agreed_amount : $advance;
        $invoiceDate = date('Y-m-d', strtotime($delivered));

        $invoice = Invoice::create([
            'invoice_number' => sprintf('INV-%s-%05d', date('Y', strtotime($delivered)), $trip->id), 'trip_id' => $trip->id,
            'from_party_id' => $carrier->id, 'to_party_id' => $load->poster_party_id, 'amount' => $trip->agreed_amount,
            'invoice_date' => $invoiceDate, 'due_date' => date('Y-m-d', strtotime("$invoiceDate +15 days")),
            'invoice_status_id' => ($settled ? InvoiceStatus::Paid : ($paid > 0 ? InvoiceStatus::PartiallyPaid : InvoiceStatus::Pending))->value,
        ]);

        if ($advance > 0) {
            $this->payment($trip, $invoice, $advance, true, $started);
        }
        if ($settled) {
            $this->payment($trip, $invoice, $paid - $advance, false, $this->ago(max(0, $daysAgo - 7)));
        }

        $distance = (int) $load->distance_km;
        $litres = round($distance / 4.2, 1);
        foreach ([['fuel', $litres * 92, $litres], ['toll', $distance * 4.5, null], ['driver_allowance', 1200 + ($i % 4) * 300, null], ['loading', 800 + ($i % 3) * 450, null]] as [$type, $amount, $quantity]) {
            $trip->addExpense(Master::idByCode('expense_types', $type), round($amount), $quantity);
        }
    }

    /** Trips that are on the road, waiting for a step or just delivered today. */
    private function liveTrips(array $makers, Party $carrier): void
    {
        $trips = app(TripService::class);
        $ws = Workspace::for(User::find($this->userOf($carrier)));
        $stages = ['road', 'road', 'late', 'delivered', 'steps', 'won'];

        foreach ($stages as $i => $stage) {
            [$load, $bid] = $this->wonLoad($makers[$i % 2], $carrier, $i + 2, $stage === 'late' ? 4 : ($stage === 'road' ? 1 : 0), $stage === 'late' ? 1 : ($stage === 'delivered' ? 0 : -3), 0.3);
            $trip = app(LoadService::class)->accept($load, $bid);

            if ($stage === 'won') {
                continue;
            }

            $trips->assignVehicle($trip, $ws, $trips->freeVehicles($ws)->first()->registration_number);
            $trips->assignDriver($trip, $ws, $trips->freeDrivers($ws)->first()->id);
            VehicleAssignment::assign($trip->vehicle_id, $trip->driver_id, $ws->user->id);

            if ($stage === 'steps') {
                continue;
            }

            $trips->consent($trip, $ws);
            $trip->update(['start_otp_verified_at' => $this->ago(1), 'trip_status_id' => TripStatus::Ready->value]);
            $trips->advanceReceived($trip);
            $trips->eway($trip, $ws, (string) (331900000000 + $trip->id * 311), null);
            $trips->start($trip, $ws);
            if ($stage === 'late') {
                $trip->update(['started_at' => $this->ago(3)]);
            }

            if ($stage === 'delivered') {
                $trips->deliver($trip, $ws);
            }
        }
    }

    private function openLoads(array $makers, array $carriers): void
    {
        for ($i = 0; $i < 22; $i++) {
            $load = $this->load($makers[$i % 2], $i + 5, -(1 + $i % 6), -(4 + $i % 6), $i % 7 === 3 ? 0 : 0.25, $i % 5 === 2 ? 2 : 1);
            // Most loads have offers to compare; some are still waiting for the first one.
            foreach (array_slice($carriers, $i % 3, $i % 9 === 4 ? 0 : 1 + $i % 3) as $n => $carrier) {
                app(LoadService::class)->bid($load, Workspace::for(User::find($this->userOf($carrier))), (float) $load->offered_amount + $n * 1500 - 500, $n ? null : (float) $load->advance_amount);
            }
        }

        foreach ([['RJ14GD1180', 'Jaipur', 'Delhi', 0], ['RJ14GE5521', 'Jaipur', 'Ahmedabad', 1], ['RJ14GF9034', 'Delhi', 'Jaipur', 2]] as [$number, $from, $to, $days]) {
            $vehicle = Vehicle::where('registration_number', $number)->firstOrFail();
            TruckAvailability::post(['vehicle_id' => $vehicle->id, 'party_id' => $vehicle->owner_party_id, 'from_city_id' => $this->city($from), 'to_city_id' => $this->city($to), 'available_from' => date('Y-m-d', strtotime("+$days days"))]);
        }
    }

    private function community(Party $maker, Party $secondMaker, Party $carrier, Party $secondCarrier, Party $owner): void
    {
        $posts = [
            [$carrier, 1, 4, 'NH48 · Shahpura', 'Heavy traffic near the Shahpura flyover. Add about 45 minutes to Delhi bound trips.', 20],
            [$owner, 1, 5, 'Pune – Bengaluru highway · Satara', 'Light rain and low visibility on the ghat section. Drive slow.', 7],
            [$maker, 3, null, 'Sitapura, Jaipur', 'Our loading bay now works from 7 AM to 10 PM, Monday to Saturday.', 52],
            [$secondCarrier, 2, null, 'Bhiwandi', 'Two 16 ton containers free for Gujarat this week. Message us for rates.', 30],
            [$secondMaker, 2, null, 'Chakan, Pune', 'Looking for regular carriers on the Pune to Chennai lane from next month.', 75],
            [$carrier, 1, 3, 'Ajmer Road, Jaipur', 'Service road closed for repair works. Use the Bhankrota diversion.', 98],
            [$owner, 4, null, 'Manesar', 'Good parking and food stop opposite the toll plaza, clean washrooms.', 140],
        ];

        foreach ($posts as $i => [$party, $type, $incident, $place, $text, $hours]) {
            $at = date('Y-m-d H:i:s', strtotime("-$hours hours"));
            $post = Post::create(['user_id' => $this->userOf($party), 'party_id' => $party->id, 'post_type_id' => $type, 'incident_type_id' => $incident, 'place' => $place, 'body' => $text]);
            Post::whereKey($post->id)->update(['created_at' => $at, 'updated_at' => $at]);

            foreach (array_slice([$carrier, $secondCarrier, $owner, $maker], 0, ($i % 4) + 1) as $reader) {
                $post->toggleLike($this->userOf($reader));
            }
            if ($i < 4) {
                $post->addComment($this->userOf($i % 2 ? $carrier : $owner), ($i % 2 ? $carrier : $owner)->id, ['Thanks for the update.', 'Noted, we will start early.', 'Can we book a morning slot?', 'Sending details in a message.'][$i]);
            }
        }

        $ad = Post::create(['user_id' => $this->userOf($secondCarrier), 'party_id' => $secondCarrier->id, 'post_type_id' => 4, 'place' => 'Mumbai', 'body' => 'Earn money from home, call now for a sure shot offer!']);
        $ad->report($this->userOf($carrier), 'Advertisement, not related to transport');
        $ad->report($this->userOf($maker), 'Looks like spam');
    }

    private function messages(Party $maker, Party $secondMaker, Party $carrier, Party $owner): void
    {
        $threads = [
            [$maker, $carrier, ['Can your truck reach our Sitapura plant by 9 AM tomorrow?', 'Yes, RJ14 container will report by 8:30.', 'Good. Please share the driver number.', 'Driver details are on the trip page now.']],
            [$secondMaker, $carrier, ['The consignee at Chennai closes at 6 PM.', 'Understood. We will plan to arrive before noon.']],
            [$maker, $owner, ['Is your container free on Friday?', 'Yes, I am returning from Surat on Thursday night.', 'Great, placing the load today.']],
        ];

        foreach ($threads as [$from, $to, $lines]) {
            $load = Load::where('poster_party_id', $from->id)->whereIn('id', Trip::where('carrier_party_id', $to->id)->select('load_id'))->latest('id')->first();

            if (! $load) {
                continue;
            }

            $chat = app(Chat::class)->open('load', $load->id, null, [$this->userOf($from), $this->userOf($to)]);
            foreach ($lines as $n => $line) {
                Message::create(['conversation_id' => $chat->id, 'sender_user_id' => $this->userOf($n % 2 ? $to : $from), 'body' => $line]);
            }
        }
    }

    private function activity(Party $maker, Party $carrier): void
    {
        // What happened => the kind of record it happened to, which is what the log's filter reads.
        foreach ([[$maker, ['Load posted' => 'loads', 'Bid accepted' => 'loads', 'Payment recorded' => 'trips', 'Representative added' => 'organization_members', 'Document uploaded' => 'documents', 'Company profile changed' => 'organizations']],
            [$carrier, ['Bid placed' => 'loads', 'Trip vehicle assigned' => 'trips', 'Trip driver assigned' => 'trips', 'Trip started' => 'trips', 'Trip delivered' => 'trips', 'POD uploaded' => 'documents', 'Trip expense recorded' => 'trips', 'Vehicle assignment changed' => 'vehicles']]] as [$party, $actions]) {
            foreach ($actions as $action => $table) {
                AuditLog::record([
                    'user_id' => $this->userOf($party), 'party_id' => $party->id, 'action' => $action,
                    'subject_table' => $table, 'subject_id' => $party->organization->id, 'ip_address' => '127.0.0.1',
                ]);
            }
        }
    }

    /** Two registrations waiting for the admin: a transport company and an owner driver. */
    private function applicants(): void
    {
        $user = $this->user(self::APPLICANT, 'office@vindhyalogistics.example', SignupType::Transporter);
        $company = $this->pendingParty(PartyType::Transporter, 'WTT-10031', 'Vindhya Logistics');
        $pan = 'AAKCV3318Q';
        $organization = Organization::create([
            'party_id' => $company->id, 'legal_name' => 'Vindhya Logistics Private Limited', 'trade_name' => 'Vindhya Logistics', 'company_type_id' => 1, 'business_nature_id' => Master::idByCode('business_natures', 'transporter'), 'industry_id' => 1,
            'year_established' => 2020, 'contact_mobile' => self::APPLICANT, 'business_email' => 'office@vindhyalogistics.example', 'pan' => $pan, 'pan_hash' => hash('sha256', $pan), 'gstin' => '23'.$pan.'1Z5', 'cin' => 'U60231MP2020PTC052611', 'fleet_size' => 8,
        ]);
        $organization->setAddress(1, '22, Dewas Naka Transport Hub', $this->city('Indore'), '452010');
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $user->id, 'role_id' => Master::idByCode('roles', 'company_admin'), 'name' => 'Amit Tiwari', 'designation' => 'Director', 'employee_type_id' => 3, 'is_primary' => true, 'is_signatory' => true, 'account_status_id' => AccountStatus::PendingReview->value]);

        foreach (['company_pan', 'gst_certificate', 'incorporation', 'address_proof', 'authorized_proof'] as $type) {
            $this->paper($type, ['party_id' => $company->id], $user->id, $type === 'address_proof' ? date('Y-m-d', strtotime('+1 year')) : null, VerificationStatus::UnderReview);
        }
        ApprovalRequest::submit($company->id, ['legal_name' => 'Vindhya Logistics Private Limited']);

        $user = $this->user('9000000012', 'harpreet@demo.test', SignupType::Driver);
        $party = $this->pendingParty(PartyType::OwnerDriver, 'WTD-10032', 'Harpreet Singh');
        $driver = Driver::create(['user_id' => $user->id, 'party_id' => $party->id, 'public_code' => 'DRV-10032', 'first_name' => 'Harpreet', 'last_name' => 'Singh', 'dob' => '1988-11-02', 'gender_id' => 1, 'current_city_id' => $this->city('Ludhiana'), 'current_address' => '56, Focal Point, Phase V', 'pincode' => '141010', 'duty_status_id' => DutyStatus::Rest->value, 'account_status_id' => AccountStatus::PendingReview->value]);
        $number = 'PB10 20130045128';
        DriverLicence::saveFor($driver->id, ['number' => encrypt($number, false), 'number_hash' => hash('sha256', $number), 'issue_date' => '2013-02-18', 'valid_transport' => date('Y-m-d', strtotime('+3 years')), 'state_id' => City::whereKey($this->city('Ludhiana'))->value('state_id'), 'verification_status_id' => VerificationStatus::UnderReview->value]);
        $this->paper('driving_licence', ['party_id' => $party->id, 'user_id' => $user->id], $user->id, null, VerificationStatus::UnderReview);

        $vehicle = $this->vehicle($party, 'PB10HK4492', 4, 'Open Body', 16, VehicleStatus::Available, AccountStatus::PendingReview);
        foreach (['rc', 'insurance', 'puc', 'fitness'] as $type) {
            $this->paper($type, ['party_id' => $party->id, 'vehicle_id' => $vehicle->id], $user->id, date('Y-m-d', strtotime('+1 year')), VerificationStatus::UnderReview);
        }
        ApprovalRequest::submit($party->id, ['first_name' => 'Harpreet', 'last_name' => 'Singh']);
    }

    private function load(Party $maker, int $i, int $pickupAgo, int $deliveryAgo, float $advanceShare, int $loadType = 1): Load
    {
        [$material, $tons, $vehicleType, $body, $rate] = self::CARGO[$i % count(self::CARGO)];
        $from = self::CITIES[($i * 3) % count(self::CITIES)];
        $to = self::CITIES[($i * 3 + 5 + $i % 4) % count(self::CITIES)];
        $distance = Geo::distance($this->city($from), $this->city($to));
        $amount = (int) (round($distance * $rate / 500) * 500);
        $load = Load::create([
            'load_code' => 'tmp'.uniqid(), 'poster_party_id' => $maker->id, 'posted_by_user_id' => $this->userOf($maker), 'load_type_id' => $loadType,
            'material_id' => Master::idByName('materials', $material), 'payload_tons' => $tons, 'vehicle_type_id' => $vehicleType, 'body_type_id' => Master::idByName('body_types', $body),
            'pickup_city_id' => $this->city($from), 'drop_city_id' => $this->city($to), 'distance_km' => $distance,
            'pickup_date' => date('Y-m-d', strtotime($this->ago($pickupAgo))), 'expected_delivery_date' => date('Y-m-d', strtotime($this->ago($deliveryAgo))),
            'offered_amount' => $amount, 'advance_amount' => $advanceShare ? round($amount * $advanceShare / 500) * 500 : null, 'load_status_id' => LoadStatus::Open->value,
        ]);
        $posted = $this->ago(max(0, $pickupAgo + 2));
        $load->update(['load_code' => 'WT'.(10000 + $load->id), 'created_at' => $posted]);

        return $load;
    }

    /** @return array{0: Load, 1: Bid} A load together with the bid that is about to win it. */
    private function wonLoad(Party $maker, Party $carrier, int $i, int $pickupAgo, int $deliveryAgo, float $advanceShare): array
    {
        $load = $this->load($maker, $i, $pickupAgo, $deliveryAgo, $advanceShare);
        $bid = app(LoadService::class)->bid($load, Workspace::for(User::find($this->userOf($carrier))), (float) $load->offered_amount, (float) $load->advance_amount ?: null);

        return [$load, $bid];
    }

    private function payment(Trip $trip, Invoice $invoice, float $amount, bool $advance, string $at): void
    {
        Payment::create([
            'invoice_id' => $invoice->id, 'trip_id' => $trip->id, 'payer_party_id' => $invoice->to_party_id, 'payee_party_id' => $invoice->from_party_id,
            'amount' => $amount, 'is_advance' => $advance, 'payment_status_id' => PaymentStatus::Success->value,
            'payment_method_id' => Master::idByCode('payment_methods', 'bank_transfer'), 'paid_at' => $at,
        ]);
    }

    private function vehicle(Party $party, string $number, int $type, string $body, int $tons, VehicleStatus $status, AccountStatus $account = AccountStatus::Approved): Vehicle
    {
        return Vehicle::create([
            'owner_party_id' => $party->id, 'registration_number' => $number, 'vehicle_type_id' => $type, 'body_type_id' => Master::idByName('body_types', $body),
            'payload_class_id' => Master::payloadClassFor($tons), 'payload_tons' => $tons, 'permit_type_id' => 1, 'vehicle_status_id' => $status->value,
            'account_status_id' => $account->value, 'has_gps' => true,
        ]);
    }

    /** A placeholder image that says it is a sample, saved the same way as a real upload. */
    private function paper(string $type, array $owner, int $userId, ?string $validUpto = null, VerificationStatus $status = VerificationStatus::Verified): void
    {
        $document = Files::store($this->file(ucwords(str_replace('_', ' ', $type))), $type, $userId, $owner + ['valid_upto' => $validUpto]);
        $document->update(['verification_status_id' => $status->value] + ($status === VerificationStatus::Verified ? ['reviewed_at' => date('Y-m-d H:i:s'), 'reviewed_by_admin_id' => $this->admin] : []));
    }

    private function file(string $title): UploadedFile
    {
        $image = imagecreatetruecolor(640, 400);
        imagefill($image, 0, 0, imagecolorallocate($image, 248, 248, 248));
        $ink = imagecolorallocate($image, 40, 40, 40);
        imagerectangle($image, 12, 12, 627, 387, $ink);
        imagestring($image, 5, 40, 50, strtoupper($title), $ink);
        imagestring($image, 5, 40, 200, 'SAMPLE FOR DEMONSTRATION ONLY', imagecolorallocate($image, 200, 30, 30));
        imagestring($image, 3, 40, 230, 'This is not a real document. Record '.(++$this->sample), $ink);
        $path = tempnam(sys_get_temp_dir(), 'wt');
        imagepng($image, $path);

        return new UploadedFile($path, str_replace(' ', '-', strtolower($title)).'.png', 'image/png', null, true);
    }

    private function user(string $mobile, string $email, SignupType $type): User
    {
        $user = User::create(['mobile' => $mobile, 'email' => $email, 'password' => Hash::make(DemoSeeder::PASSWORD), 'language_id' => 1, 'signup_type_id' => $type->value]);
        $user->forceFill(['mobile_verified_at' => date('Y-m-d H:i:s'), 'email_verified_at' => date('Y-m-d H:i:s')])->save();

        return $user;
    }

    private function pendingParty(PartyType $type, string $code, string $name): Party
    {
        return Party::create(['party_type_id' => $type->value, 'public_code' => $code, 'display_name' => $name, 'account_status_id' => AccountStatus::PendingReview->value, 'referral_code' => 'WT-REF-'.substr(md5($code), 0, 6)]);
    }

    private function partyOf(string $mobile): Party
    {
        $userId = User::where('mobile', $mobile)->firstOrFail()->id;
        $partyId = Driver::where('user_id', $userId)->value('party_id')
            ?? Organization::whereKey(OrganizationMember::where('user_id', $userId)->value('organization_id'))->value('party_id');

        return Party::findOrFail($partyId);
    }

    private function userOf(Party $party): int
    {
        return $party->driver?->user_id ?? OrganizationMember::where('organization_id', $party->organization->id)->where('is_primary', true)->value('user_id');
    }

    private function carrierDrivers(Party $carrier)
    {
        return Driver::whereIn('id', DriverAssociation::approvedDriverIds($carrier->organization->id))->orderBy('id')->get();
    }

    private function city(string $name): int
    {
        return City::located()->firstWhere('name', $name)->id;
    }

    /** Date and time this many days back; a negative number is in the future. */
    private function ago(int $days): string
    {
        return date('Y-m-d H:i:s', strtotime(-$days.' days'));
    }
}
