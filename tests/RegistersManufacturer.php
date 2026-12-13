<?php

namespace Tests;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Takes a manufacturer account through every registration step before "review". */
trait RegistersManufacturer
{
    private function manufacturerSteps(User $user, string $name, string $pan, string $gstin): void
    {
        $city = DB::table('cities')->where('name', 'Jaipur')->first();
        $file = fn () => UploadedFile::fake()->createWithContent('doc.pdf', "%PDF-1.4\n%%EOF");
        $steps = [
            'co-details' => [
                'legal_name' => $name, 'company_type_id' => 1, 'business_nature_id' => 1, 'industry_id' => 2,
                'reg_address' => 'Plot 9, Industrial Area', 'reg_state_id' => $city->state_id, 'reg_city_id' => $city->id, 'reg_pincode' => '302003',
                'op_same' => '1', 'contact_mobile' => $user->mobile, 'business_email' => 'works@example.test',
            ],
            'co-representative' => ['rep_name' => 'Kiran Verma', 'rep_designation' => 'Director', 'rep_employee_type_id' => 3, 'rep_signatory' => 'yes'],
            'co-identity' => ['rep_id_type' => 'PAN Card', 'rep_id_number' => 'ABCDE1234F', 'identity_proof' => $file()],
            'co-kyc' => ['pan' => $pan, 'gstin' => $gstin, 'cin' => 'U60231RJ2019PTC654321'],
            'co-documents' => [
                'company_pan' => $file(), 'gst_certificate' => $file(), 'incorporation' => $file(),
                'address_proof' => $file(), 'address_proof_expiry' => date('Y-m-d', strtotime('+1 year')), 'authorized_proof' => $file(),
            ],
        ];

        foreach ($steps as $step => $data) {
            $this->actingAs($user)->post("/onboarding/$step", $data)->assertSessionHasNoErrors();
        }
    }
}
