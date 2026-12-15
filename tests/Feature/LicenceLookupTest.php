<?php

namespace Tests\Feature;

use App\Models\OnboardingDraft;
use App\Models\ServiceSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class LicenceLookupTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function switchOn(): void
    {
        ServiceSetting::forCode('licence')->fill(['settings' => ['base_url' => 'https://licence.example.test/lookup', 'api_key' => 'k-2'], 'is_active' => true])->save();
    }

    private function image(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAAA//EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AN//Z'));
    }

    /** A driver who has finished the steps before the licence. */
    private function driver(): User
    {
        $user = User::factory()->create(['signup_type_id' => 1, 'mobile' => '9222222222']);
        $city = DB::table('cities')->where('name', 'Jaipur')->first();
        $this->actingAs($user)->post('/onboarding/personal-details', [
            'first_name' => 'Ravi', 'last_name' => 'Meena', 'dob' => '1990-05-05', 'gender_id' => 1, 'current_address' => '12 Station Road, Jaipur',
            'permanent_same' => '1', 'state_id' => $city->state_id, 'city_id' => $city->id, 'pincode' => '302001', 'id_proof' => 'Aadhaar Card',
            'aadhaar_front' => $this->image('a.jpg'), 'aadhaar_back' => $this->image('b.jpg'), 'profile_photo' => $this->image('c.jpg'),
        ])->assertSessionHasNoErrors();
        $this->post('/onboarding/identity', [])->assertSessionHasNoErrors();

        return $user;
    }

    private function fakeAnswer(): void
    {
        Http::fake(['licence.example.test/*' => Http::response(['data' => [
            'state' => DB::table('states')->where('id', DB::table('cities')->where('name', 'Jaipur')->value('state_id'))->value('name'),
            'issuing_authority' => 'RTO Jaipur', 'licence_type' => 'Transport', 'issue_date' => '01-01-2012', 'expiry_date' => '2040-01-01', 'vehicle_classes' => ['LMV', 'HMV'],
        ]])]);
    }

    public function test_the_licence_is_filled_by_hand_while_the_lookup_is_off(): void
    {
        $user = $this->driver();

        $this->get('/onboarding/driving-licence')->assertInertia(fn (Page $page) => $page->where('sections.0.fields.0.type', 'text'));
        $this->post('/onboarding/licence/fetch', ['dl_number' => 'RJ1420110012345'])->assertNotFound();
        $this->assertNotNull($user);
    }

    public function test_fetching_fills_the_licence_and_every_field_stays_editable(): void
    {
        $this->switchOn();
        $this->fakeAnswer();
        $this->driver();

        $this->get('/onboarding/driving-licence')->assertInertia(fn (Page $page) => $page->where('sections.0.fields.0.type', 'lookup'));
        $this->post('/onboarding/licence/fetch', ['dl_number' => 'rj14 20110012345'])->assertSessionHasNoErrors();

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer k-2') && $request['dl_number'] === 'RJ14 20110012345' && $request['dob'] === '1990-05-05');
        $this->get('/onboarding/driving-licence')->assertInertia(fn (Page $page) => $page
            ->where('values.dl_authority', 'RTO Jaipur')->where('values.dl_type', 'Transport')->where('values.dl_issue_date', '2012-01-01')
            ->where('values.dl_expiry', '2040-01-01')->where('values.dl_classes', 'LMV, HMV'));

        $state = DB::table('cities')->where('name', 'Jaipur')->value('state_id');
        $this->post('/onboarding/driving-licence', [
            'dl_number' => 'RJ14 20110012345', 'dl_state_id' => $state, 'dl_type' => 'Non-Transport', 'dl_issue_date' => '2012-01-01', 'dl_expiry' => '2041-02-02',
            'dl_front' => $this->image('f.jpg'), 'dl_back' => $this->image('g.jpg'),
        ])->assertSessionHasNoErrors();
        $this->assertSame('2041-02-02', OnboardingDraft::firstWhere('user_id', auth()->id())->data['dl_expiry']);
    }

    public function test_a_licence_that_cannot_be_found_shows_a_message(): void
    {
        $this->switchOn();
        Http::fake(['licence.example.test/*' => Http::response(['message' => 'not found'], 404)]);
        $this->driver();

        $this->post('/onboarding/licence/fetch', ['dl_number' => '12'])->assertSessionHasErrors('dl_number');
        $this->post('/onboarding/licence/fetch', ['dl_number' => 'RJ1420110012345'])->assertSessionHasErrors('dl_number');
    }
}
