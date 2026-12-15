<?php

namespace Tests\Feature;

use App\Models\OnboardingDraft;
use App\Models\ServiceSetting;
use App\Models\User;
use App\Services\AadhaarLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class AadhaarLookupTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const NUMBER = '234567890124';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function switchOn(): void
    {
        ServiceSetting::forCode('aadhaar')->fill(['settings' => ['base_url' => 'https://aadhaar.example.test/lookup', 'api_key' => 'k-1'], 'is_active' => true])->save();
    }

    private function fakeAnswer(): void
    {
        $city = DB::table('cities')->where('name', 'Jaipur')->first();
        Http::fake(['aadhaar.example.test/*' => Http::response(['data' => [
            'full_name' => 'Ravi Kumar Meena', 'dob' => '05-05-1990', 'gender' => 'M', 'father_name' => 'Mohan Meena',
            'address' => ['line' => '12 Station Road, Jaipur', 'district' => 'Jaipur', 'state' => DB::table('states')->where('id', $city->state_id)->value('name'), 'pincode' => '302001'],
        ]])]);
    }

    private function driver(): User
    {
        return User::factory()->create(['signup_type_id' => 1, 'mobile' => '9111111111']);
    }

    public function test_check_digit_rejects_mistyped_numbers(): void
    {
        $this->assertTrue(AadhaarLookup::isValidNumber(self::NUMBER));
        $this->assertFalse(AadhaarLookup::isValidNumber('234567890125'));
        $this->assertFalse(AadhaarLookup::isValidNumber('12345'));
    }

    public function test_the_step_is_filled_by_hand_while_the_lookup_is_off(): void
    {
        $user = $this->driver();

        $this->actingAs($user)->get('/onboarding/personal-details')->assertInertia(fn (Page $page) => $page->where('sections.0.fields.0.name', 'first_name'));
        $this->actingAs($user)->post('/onboarding/aadhaar/fetch', ['aadhaar_number' => self::NUMBER])->assertNotFound();
    }

    public function test_the_number_comes_first_and_fetching_saves_and_locks_the_details(): void
    {
        $this->switchOn();
        $this->fakeAnswer();
        $user = $this->driver();

        $this->actingAs($user)->get('/onboarding/personal-details')->assertInertia(fn (Page $page) => $page->where('sections.0.fields.0.name', 'aadhaar_number'));
        $this->post('/onboarding/aadhaar/fetch', ['aadhaar_number' => self::NUMBER])->assertSessionHasNoErrors();

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer k-1') && $request['aadhaar_number'] === self::NUMBER);
        $this->get('/onboarding/personal-details')->assertInertia(fn (Page $page) => $page
            ->where('values.first_name', 'Ravi')->where('values.middle_name', 'Kumar')->where('values.last_name', 'Meena')
            ->where('values.dob', '1990-05-05')->where('values.gender_id', 1)->where('values.pincode', '302001')
            ->where('sections.1.fields.0.readonly', true));
    }

    public function test_fetched_details_cannot_be_changed_and_the_step_needs_a_fetch(): void
    {
        $this->switchOn();
        $this->fakeAnswer();
        $user = $this->driver();

        $this->actingAs($user)->post('/onboarding/personal-details', ['aadhaar_number' => self::NUMBER])->assertSessionHasErrors('aadhaar_number');

        $this->post('/onboarding/aadhaar/fetch', ['aadhaar_number' => self::NUMBER]);
        $city = DB::table('cities')->where('name', 'Jaipur')->first();
        $image = fn (string $name) => UploadedFile::fake()->createWithContent($name, base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAAA//EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AN//Z'));
        $this->post('/onboarding/personal-details', [
            'aadhaar_number' => self::NUMBER, 'first_name' => 'Someone Else', 'last_name' => 'Else', 'dob' => '1980-01-01', 'gender_id' => 2, 'current_address' => 'Some other long address',
            'permanent_same' => '1', 'state_id' => $city->state_id, 'city_id' => $city->id, 'pincode' => '111111', 'id_proof' => 'Aadhaar Card',
            'aadhaar_front' => $image('a.jpg'), 'aadhaar_back' => $image('b.jpg'), 'profile_photo' => $image('c.jpg'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Ravi', '1990-05-05', 1, '302001'], array_values(array_intersect_key($this->draftData($user), array_flip(['first_name', 'dob', 'gender_id', 'pincode']))));
        $this->post('/onboarding/personal-details', ['aadhaar_number' => '234567890000'])->assertSessionHasErrors('aadhaar_number');
    }

    public function test_a_wrong_or_unknown_number_shows_a_message(): void
    {
        $this->switchOn();
        Http::fake(['aadhaar.example.test/*' => Http::response(['message' => 'not found'], 404)]);
        $user = $this->driver();

        $this->actingAs($user)->post('/onboarding/aadhaar/fetch', ['aadhaar_number' => '234567890125'])->assertSessionHasErrors('aadhaar_number');
        $this->post('/onboarding/aadhaar/fetch', ['aadhaar_number' => self::NUMBER])->assertSessionHasErrors('aadhaar_number');
    }

    private function draftData(User $user): array
    {
        return OnboardingDraft::where('user_id', $user->id)->firstOrFail()->data;
    }
}
