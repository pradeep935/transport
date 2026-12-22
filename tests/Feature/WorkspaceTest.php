<?php

namespace Tests\Feature;

use App\Enums\OtpChannel;
use App\Models\Document;
use App\Models\Load;
use App\Models\Master;
use App\Models\Party;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Otp\OtpSender;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private object $sent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->sent = new class implements OtpSender
        {
            public array $codes = [];

            public function send(OtpChannel $channel, string $destination, string $code): void
            {
                $this->codes[$destination] = $code;
            }
        };
        $this->app->instance(OtpSender::class, $this->sent);
        $this->seed(DemoSeeder::class);
        // The demo data used OTP limits; start each test with a clean slate.
        $this->app['cache']->flush();
    }

    private const MAKER = '9000000001';

    private const OTHER_MAKER = '9000000004';

    private const CARRIER = '9000000002';

    private const OTHER_CARRIER = '9000000005';

    private const OWNER = '9812345610';

    private function as(string $mobile): static
    {
        return $this->actingAs(User::where('mobile', $mobile)->firstOrFail());
    }

    private function pdf(string $name = 'paper.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 20, 'application/pdf');
    }

    private function newLoad(): Load
    {
        $city = fn ($name) => DB::table('cities')->where('name', $name)->whereNotNull('latitude')->value('id');
        $this->as(self::MAKER)->post('/app/loads', [
            'load_type_id' => 1, 'material_id' => 7, 'vehicle_type_id' => 8, 'body_type_id' => 3, 'payload_tons' => 16,
            'pickup_city_id' => $city('Jaipur'), 'drop_city_id' => $city('Indore'), 'pickup_date' => today()->addDay()->toDateString(),
            'expected_delivery_date' => today()->addDays(3)->toDateString(), 'offered_amount' => 30000, 'advance_amount' => 8000,
        ])->assertSessionHasNoErrors();

        return Load::latest('id')->first();
    }

    public function test_every_screen_opens_for_the_roles_that_have_it(): void
    {
        $shared = ['home', 'loads', 'track', 'trips', 'messages', 'payments', 'community', 'more'];
        $screens = [
            self::MAKER => [...$shared, 'create-load', 'analytics'],
            self::CARRIER => [...$shared, 'analytics', 'fleet', 'post-truck'],
            self::OWNER => [...$shared, 'post-truck'],
        ];

        foreach ($screens as $mobile => $pages) {
            foreach ($pages as $page) {
                $this->as((string) $mobile)->get("/app/$page")->assertOk();
            }
        }

        $this->as(self::MAKER)->get('/app/fleet')->assertForbidden();
        $this->as(self::CARRIER)->get('/app/create-load')->assertForbidden();
    }

    public function test_a_load_goes_from_posting_to_payment(): void
    {
        $load = $this->newLoad();
        $this->assertSame('WT'.(10000 + $load->id), $load->load_code);

        $this->as(self::CARRIER)->post("/app/loads/{$load->id}/bid", ['mode' => 'own', 'amount' => 31000, 'advance' => null])->assertSessionHasNoErrors();
        $bid = $load->bids()->sole();
        $this->as(self::MAKER)->post("/app/loads/{$load->id}/bids/{$bid->id}/accept")->assertSessionHasNoErrors();
        $trip = Trip::where('load_id', $load->id)->sole();
        $this->assertEquals(8000, $trip->agreed_advance);   // negotiable bid keeps the posted advance

        $this->as(self::CARRIER);
        $this->post("/app/trips/{$trip->id}/start")->assertStatus(409);
        $vehicle = Vehicle::where('registration_number', 'GJ05GH1122')->sole();
        $this->post("/app/trips/{$trip->id}/vehicle", ['vehicle' => 'gj05gh1122'])->assertSessionHasNoErrors();
        $this->get("/app/loads/{$load->id}/assign")->assertInertia(fn (Page $p) => $p->where('step', 2)->has('drivers'));
        $driver = DB::table('drivers')->where('public_code', 'EMP00004')->first();
        $this->post("/app/trips/{$trip->id}/driver", ['driver' => $driver->id])->assertSessionHasNoErrors();
        $this->post("/app/trips/{$trip->id}/consent", ['confirm' => true]);
        $this->post("/app/trips/{$trip->id}/otp/send");
        $code = $this->sent->codes['9812345604'];
        $this->post("/app/trips/{$trip->id}/otp", ['otp' => $code === '000000' ? '111111' : '000000'])->assertSessionHasErrors('otp');
        $this->post("/app/trips/{$trip->id}/otp", ['otp' => $code])->assertSessionHasNoErrors();
        $this->post("/app/trips/{$trip->id}/advance");
        $this->post("/app/trips/{$trip->id}/eway", ['eway' => 'EWB-1001', 'document' => $this->pdf()]);
        $this->post("/app/trips/{$trip->id}/start")->assertRedirect("/app/track?q={$load->load_code}");
        $this->assertSame(2, $vehicle->fresh()->vehicle_status_id);

        $this->post("/app/trips/{$trip->id}/pod", ['pod' => $this->pdf()])->assertStatus(409);
        $this->post("/app/trips/{$trip->id}/deliver");
        $this->post("/app/trips/{$trip->id}/pod", ['pod' => UploadedFile::fake()->create('virus.exe', 5)])->assertSessionHasErrors('pod');
        $this->post("/app/trips/{$trip->id}/pod", ['pod' => $this->pdf('pod.pdf')])->assertSessionHasNoErrors();

        $invoice = $trip->invoice()->sole();
        $this->assertEquals(31000, $invoice->amount);
        $this->assertSame(2, $invoice->invoice_status_id);   // partly paid by the advance

        $this->as(self::MAKER)->post("/app/trips/{$trip->id}/pay");
        $this->assertSame(3, $invoice->fresh()->invoice_status_id);
        $this->assertEquals(31000, $trip->payments()->sum('amount'));
        $this->post("/app/trips/{$trip->id}/pay");
        $this->assertEquals(31000, $trip->payments()->sum('amount'));   // never paid twice
    }

    public function test_an_owner_driver_paper_alert_opens_a_screen_they_have(): void
    {
        $owner = User::where('mobile', self::OWNER)->firstOrFail();
        $vehicle = Vehicle::where('registration_number', 'MH12AB1234')->firstOrFail();
        Document::create([
            'party_id' => $vehicle->owner_party_id, 'vehicle_id' => $vehicle->id, 'document_type_id' => Master::idByCode('document_types', 'puc'),
            'uploaded_by_user_id' => $owner->id, 'storage_key' => 'puc.pdf', 'original_name' => 'puc.pdf', 'mime_type' => 'application/pdf',
            'size_bytes' => 1, 'sha256' => str_repeat('a', 64), 'valid_upto' => date('Y-m-d'), 'verification_status_id' => 4,
        ]);

        $this->as(self::OWNER)->get('/app/home')->assertInertia(fn (Page $page) => $page->where('ws.alerts.0.url', '/app/dashboard'));
        $this->get('/app/dashboard')->assertOk();
    }

    public function test_another_party_cannot_read_or_change_records_by_id(): void
    {
        $load = $this->newLoad();
        $this->as(self::CARRIER)->post("/app/loads/{$load->id}/bid", ['mode' => 'offered']);
        $bid = $load->bids()->sole();

        // Another manufacturer.
        $this->as(self::OTHER_MAKER);
        $this->get("/app/loads/{$load->id}")->assertForbidden();
        $this->post("/app/loads/{$load->id}/bids/{$bid->id}/accept")->assertForbidden();
        $this->post("/app/loads/{$load->id}/bids/{$bid->id}/reject")->assertForbidden();
        $this->post("/app/loads/{$load->id}/raise", ['extra' => 1000])->assertForbidden();

        // A bid belonging to one load cannot be used through another.
        $other = Load::where('load_status_id', 2)->where('id', '!=', $load->id)->where('poster_party_id', $load->poster_party_id)->first();
        $this->as(self::MAKER)->post("/app/loads/{$other->id}/bids/{$bid->id}/accept")->assertNotFound();

        $this->post("/app/loads/{$load->id}/bids/{$bid->id}/accept");
        $trip = Trip::where('load_id', $load->id)->sole();

        // Another carrier, after the load is awarded.
        $this->as(self::OTHER_CARRIER);
        $this->get("/app/loads/{$load->id}")->assertForbidden();
        $this->get("/app/loads/{$load->id}/assign")->assertForbidden();

        foreach (['vehicle', 'driver', 'consent', 'otp/send', 'advance', 'start', 'deliver', 'pay'] as $action) {
            $this->post("/app/trips/{$trip->id}/$action", ['vehicle' => 'MH12EF7788', 'driver' => 1, 'confirm' => true])->assertForbidden();
        }

        // The poster is not the carrier.
        $this->as(self::MAKER)->post("/app/trips/{$trip->id}/deliver")->assertForbidden();

        // Vehicles, driver requests, files and chats of another company.
        $vehicle = Vehicle::where('registration_number', 'GJ05GH1122')->sole();
        $file = DB::table('documents')->value('id');
        $request = DB::table('driver_associations')->where('association_status_id', 1)->value('id');
        $conversation = DB::table('conversations')->value('id');
        $this->as(self::OTHER_CARRIER);
        $this->post("/app/vehicles/{$vehicle->id}/status", ['status' => 8])->assertForbidden();
        $this->post("/app/driver-requests/$request", ['accept' => true])->assertForbidden();
        $this->get("/app/documents/$file")->assertForbidden();
        $this->post("/app/messages/$conversation", ['body' => 'hello'])->assertForbidden();
    }

    public function test_a_carrier_sees_only_their_own_bid(): void
    {
        $load = Load::where('load_status_id', 2)->has('bids', '=', 2)->firstOrFail();

        $this->as(self::CARRIER)->get("/app/loads/{$load->id}")->assertInertia(fn (Page $p) => $p->where('load.bids', [])->where('load.myBid.amount', 36000)->where('load.bidCount', 2));
        $this->as(self::MAKER)->get("/app/loads/{$load->id}")->assertInertia(fn (Page $p) => $p->has('load.bids', 2));
    }

    public function test_bidding_rules(): void
    {
        $load = $this->newLoad();
        $this->as(self::CARRIER);
        $this->post("/app/loads/{$load->id}/bid", ['mode' => 'more', 'extra' => 1000])->assertSessionHasNoErrors();
        $this->post("/app/loads/{$load->id}/bid", ['mode' => 'more', 'extra' => 2000])->assertSessionHasErrors('amount');
        $this->post("/app/loads/{$load->id}/bid", ['mode' => 'own', 'amount' => 20000, 'advance' => 25000])->assertSessionHasErrors('advance');
        $this->assertEquals(31000, $load->bids()->sole()->amount);

        $this->as(self::MAKER)->post("/app/loads/{$load->id}/raise", ['extra' => 2000]);
        $this->post("/app/loads/{$load->id}/raise", ['extra' => 2000])->assertStatus(409);
        $this->assertEquals(32000, $load->fresh()->offered_amount);
    }

    public function test_an_unapproved_account_cannot_post_or_bid(): void
    {
        Party::whereIn('display_name', ['ABC Pvt Limited', 'ABC Transport'])->update(['account_status_id' => 2]);
        $count = Load::count();
        $load = Load::where('load_status_id', 2)->latest('id')->first();
        $bids = $load->bids()->count();

        $this->as(self::MAKER)->post('/app/loads', [])->assertSessionHas('status');
        $this->as(self::CARRIER)->post("/app/loads/{$load->id}/bid", ['mode' => 'offered']);

        $this->assertSame($count, Load::count());
        $this->assertSame($bids, $load->bids()->count());
    }

    public function test_a_role_limits_what_a_member_can_open(): void
    {
        $viewer = DB::table('roles')->where('code', 'viewer')->value('id');
        DB::table('organization_members')->where('user_id', User::where('mobile', self::CARRIER)->value('id'))->update(['role_id' => $viewer]);

        $this->as(self::CARRIER)->get('/app/home')->assertOk();

        foreach (['loads', 'payments', 'fleet', 'trips', 'messages'] as $page) {
            $this->get("/app/$page")->assertForbidden();
        }
    }

    public function test_a_driver_is_added_only_with_the_code_from_their_phone(): void
    {
        $this->as(self::OTHER_CARRIER);
        $this->post('/app/drivers/otp', ['mobile' => '9812345601']);
        $code = $this->sent->codes['9812345601'];

        $this->post('/app/drivers', ['mobile' => '9812345601', 'otp' => $code === '000000' ? '111111' : '000000'])->assertSessionHasErrors('otp');
        $this->post('/app/drivers', ['mobile' => '9812345601', 'otp' => $code])->assertSessionHasNoErrors();
        $this->get('/app/fleet')->assertInertia(fn (Page $p) => $p->has('drivers', 1)->where('drivers.0.name', 'Rahul Sharma'));
    }

    public function test_adding_a_vehicle_needs_its_papers(): void
    {
        $data = ['registration_number' => 'rj 14 ab 9999', 'vehicle_type_id' => 4, 'body_type_id' => 1, 'body_length_id' => 10, 'payload_class_id' => 9, 'permit_type_id' => 1, 'availability' => 1, 'cargo' => [1, 2]];

        $this->as(self::CARRIER)->post('/app/vehicles', $data)->assertSessionHasErrors(['rc', 'insurance', 'fitness', 'puc']);
        $this->post('/app/vehicles', $data + ['rc' => $this->pdf(), 'insurance' => $this->pdf(), 'fitness' => $this->pdf(), 'puc' => $this->pdf()])->assertSessionHasNoErrors();

        $vehicle = Vehicle::where('registration_number', 'RJ14AB9999')->sole();
        $this->assertSame(4, $vehicle->documents()->count());
        $this->get('/app/documents/'.$vehicle->documents()->value('id'))->assertOk();
    }

    public function test_community_posts_likes_comments_and_reports(): void
    {
        $this->as(self::OWNER)->post('/app/posts', ['post_type_id' => 1, 'incident_type_id' => 4, 'place' => 'NH48 · Jaipur', 'body' => 'Jam near the toll'])->assertSessionHasNoErrors();
        $post = DB::table('posts')->max('id');

        $this->post("/app/posts/$post/like");
        $this->post("/app/posts/$post/like");
        $this->assertSame(0, DB::table('post_reactions')->where('post_id', $post)->count());
        $this->post("/app/posts/$post/comments", ['body' => 'Which side?'])->assertSessionHasNoErrors();
        $this->post("/app/posts/$post/report");
        $this->get('/app/community')->assertInertia(fn (Page $p) => $p->where('posts', fn ($posts) => ! collect($posts)->contains('id', $post)));
    }

    public function test_community_feed_shows_comment_authors_and_private_media_and_owner_can_delete(): void
    {
        Storage::fake('local');
        $this->as(self::OWNER)->post('/app/posts', ['post_type_id' => 2, 'body' => 'Truck photo', 'media' => UploadedFile::fake()->image('truck.jpg')])->assertSessionHasNoErrors();
        $post = DB::table('posts')->max('id');
        $this->post("/app/posts/$post/comments", ['body' => 'Nice truck'])->assertSessionHasNoErrors();

        $this->get('/app/community')->assertInertia(fn (Page $p) => $p
            ->where('posts.0.media.kind', 'image')
            ->where('posts.0.mine', true)
            ->where('posts.0.comments.0.text', 'Nice truck')
            ->where('posts.0.comments.0.user', fn ($name) => $name !== 'Wheeltrack user'));
        $this->get("/app/posts/$post/media")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->post("/app/posts/$post/delete")->assertRedirect();
        $this->get("/app/posts/$post/media")->assertNotFound();
    }

    public function test_only_the_author_can_delete_a_post_and_the_feed_can_be_filtered(): void
    {
        $this->as(self::OWNER)->post('/app/posts', ['post_type_id' => 3, 'body' => 'Holiday notice'])->assertSessionHasNoErrors();
        $post = DB::table('posts')->max('id');

        $this->as(self::MAKER)->post("/app/posts/$post/delete")->assertForbidden();
        $this->get('/app/community?type=3')->assertInertia(fn (Page $p) => $p->where('posts', fn ($posts) => collect($posts)->contains('id', $post)));
        $this->get('/app/community?type=1')->assertInertia(fn (Page $p) => $p->where('posts', fn ($posts) => ! collect($posts)->contains('id', $post)));
    }
}
