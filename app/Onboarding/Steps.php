<?php

namespace App\Onboarding;

use App\Enums\SignupType;
use App\Models\Master;
use App\Services\AadhaarLookup;
use App\Services\LicenceLookup;
use Illuminate\Validation\Rule;

/**
 * The registration screens of the mockup, in order, for each kind of account.
 * A step is [title, note, icon, sidebar label, sidebar note, sections].
 */
final class Steps
{
    public const MOBILE = 'regex:/^[6-9]\d{9}$/';

    private const PIN = 'regex:/^\d{6}$/';

    private const PAN = 'regex:/^[A-Z]{5}\d{4}[A-Z]$/';

    /** Which flow this account follows. A driver picks it on the operating model step. */
    public static function flow(SignupType $type, array $data): string
    {
        return match ($type) {
            SignupType::Transporter => 'company',
            SignupType::Manufacturer => 'manufacturer',
            SignupType::Driver => match ($data['model'] ?? null) {
                'owner' => 'owner',
                'transporter' => 'linked',
                default => 'driver',
            },
        };
    }

    /** Step keys of a flow. "status" is not in the list: it opens after submitting. */
    public static function keys(string $flow): array
    {
        $driver = ['personal-details', 'identity', 'driving-licence', 'operating-model'];

        return match ($flow) {
            'driver' => $driver,
            'owner' => [...$driver, 'vehicle', 'rc', 'insurance', 'puc', 'fitness-permit', 'compliance', 'review'],
            'linked' => [...$driver, 'transporter-id', 'transporter-details', 'review'],
            // A manufacturer gives the same company details and papers, and is approved the same way.
            'company', 'manufacturer' => ['co-details', 'co-representative', 'co-identity', 'co-kyc', 'co-documents', 'review'],
        };
    }

    public static function meta(string $step): array
    {
        [$label, $sub, $title, $note, $icon] = [
            'personal-details' => ['Personal Details', 'Your basic information', 'Personal Details', 'Tell us a little about yourself so we can complete your driver profile.', 'person'],
            'identity' => ['Identity Verification', 'Checked by Wheeltrack', 'Identity Verification', 'Wheeltrack checks your identity before approval.', 'shield'],
            'driving-licence' => ['Driving Licence', 'Licence verification', 'Driving Licence', 'Enter your licence information.', 'idCard'],
            'operating-model' => ['Operating Model', 'How you operate', 'Operating Model', 'Select the option that best describes how you drive.', 'truck'],
            'vehicle' => ['Vehicle Registration', 'Enter registration number', 'Vehicle Registration', 'Enter your vehicle registration number.', 'truck'],
            'rc' => ['RC Details', 'Vehicle details from RC', 'RC Details', 'Enter the vehicle details exactly as on the Registration Certificate.', 'idCard'],
            'insurance' => ['Insurance', 'Policy & document', 'Insurance Verification', 'Your vehicle insurance policy.', 'shield'],
            'puc' => ['PUC', 'Pollution certificate', 'PUC Verification', 'Pollution Under Control certificate.', 'shield'],
            'fitness-permit' => ['Fitness / Permit', 'Where applicable', 'Fitness / Permit', 'Fitness certificate and permit, where applicable.', 'idCard'],
            'compliance' => ['Compliance Check', 'Automated checks', 'Compliance Check', 'Automated checks across your vehicle documents.', 'shield'],
            'transporter-id' => ['Transporter ID', 'Enter & validate ID', 'Enter Transporter ID', 'Ask your transporter for their Wheeltrack Transporter ID. We\'ll validate it and show their details.', 'idCard'],
            'transporter-details' => ['Transporter Details', 'Confirm your transporter', 'Transporter Details', 'Confirm this is the transporter you drive for.', 'truck'],
            'co-details' => ['Company Details', 'Legal & contact information', 'Company Details', 'Tell us about your business. Fields marked * are required.', 'box'],
            'co-representative' => ['Business Representative', 'People who act for the company', 'Business Representative', 'Tell us about your role. You become the Company Admin after approval.', 'person'],
            'co-identity' => ['Identity Verification', 'Manual review', 'Identity Verification', 'Verify the identity of the primary representative.', 'shield'],
            'co-kyc' => ['Business KYC', 'PAN, GSTIN & CIN', 'Business KYC', 'Enter your business registration numbers. Only checks that apply to your company type are required.', 'idCard'],
            'co-documents' => ['Documents', 'Upload & track documents', 'Documents', 'Upload the documents for your company type. PDF, JPG or PNG files only.', 'idCard'],
            'review' => ['Review & Submit', 'Check & submit', 'Review & Submit', 'Check your details before submitting.', 'idCard'],
            'status' => ['Approval', 'Wheeltrack review', 'Approval Status', 'Track the review of your registration.', 'shield'],
        ][$step];

        return compact('label', 'sub', 'title', 'note', 'icon');
    }

    /** Form sections of a step. Steps with their own screen (choice, review, status) return none. */
    public static function sections(string $step, array $data, int $userId, string $flow = 'company'): array
    {
        $options = fn (string $table) => Master::options($table);
        $exists = fn (string $table) => Rule::exists($table, 'id');
        $pick = fn (array $values) => array_map(fn ($v) => ['id' => $v, 'name' => $v], $values);
        $today = 'before_or_equal:today';
        $future = 'after_or_equal:today';
        $state = fn (string $prefix, string $label = 'State') => Field::make($prefix.'state_id', $label, 'state', ['required', $exists('states')]);
        $city = fn (string $prefix) => Field::make($prefix.'city_id', 'District / City', 'city', ['required', Rule::exists('cities', 'id')->where('state_id', (int) ($data[$prefix.'state_id'] ?? 0))], ['state' => $prefix.'state_id']);
        $pin = fn (string $name) => Field::text($name, 'Pincode', ['required', self::PIN], ['maxlength' => 6, 'inputmode' => 'numeric']);

        return match ($step) {
            'personal-details' => [
                ...(AadhaarLookup::ready() ? [Field::section([
                    Field::make('aadhaar_number', 'Aadhaar Number', 'lookup', ['nullable', 'regex:/^\d{12}$/'], [
                        'maxlength' => 12, 'min_length' => 12, 'inputmode' => 'numeric', 'placeholder' => '12 digit Aadhaar number', 'wide' => true,
                        'lookup_url' => '/onboarding/aadhaar/fetch', 'verified_number' => $data['aadhaar_verified'] ?? null,
                        'fills' => ['first_name', 'middle_name', 'last_name', 'dob', 'gender_id', 'guardian_name', 'current_address', 'state_id', 'city_id', 'pincode'],
                    ]),
                ], 'Aadhaar', 'Enter your Aadhaar number and tap Fetch details to fill the form. Or fill everything in by hand below.', 'idCard', 1)] : []),
                Field::section([
                    Field::text('first_name', 'First Name', ['required', 'max:80']),
                    Field::text('middle_name', 'Middle Name', ['nullable', 'max:80']),
                    Field::text('last_name', 'Last Name', ['required', 'max:80']),
                    Field::date('dob', 'Date of Birth', ['required', 'before_or_equal:'.date('Y-m-d', strtotime('-18 years'))]),
                    Field::select('gender_id', 'Gender', $options('genders'), ['required', $exists('genders')]),
                    Field::text('guardian_name', "Father's / Guardian's Name", ['nullable', 'max:150']),
                    Field::text('emergency_name', 'Emergency Contact Name', ['nullable', 'max:150'], ['recommended' => true]),
                    Field::make('emergency_mobile', 'Emergency Contact Number', 'phone', ['nullable', self::MOBILE], ['recommended' => true]),
                ], columns: 3),
                Field::section([
                    Field::make('current_address', 'Current Address', 'textarea', ['required', 'min:10', 'max:500'], ['wide' => true]),
                    Field::make('permanent_same', 'Permanent address is the same as current address', 'checkbox', ['boolean'], ['wide' => true]),
                    Field::make('permanent_address', 'Permanent Address', 'textarea', ['nullable', 'max:500'], ['wide' => true, 'hidden_when' => 'permanent_same']),
                    $state('', 'State'), $city(''), $pin('pincode'),
                ], 'Address', 'Where you currently live', 'pin', 3),
                Field::section([
                    Field::select('id_proof', 'ID Proof Type', $pick(['Aadhaar Card', 'PAN Card']), ['required', 'in:Aadhaar Card,PAN Card'], ['wide' => true]),
                    Field::text('pan', 'PAN Number', ['nullable', 'required_if:id_proof,PAN Card', self::PAN], ['maxlength' => 10, 'upper' => true, 'show_when' => ['id_proof', 'PAN Card']]),
                    Field::file('aadhaar_front', 'Aadhaar Front', 'aadhaar_front', extra: ['show_when' => ['id_proof', 'Aadhaar Card']]),
                    Field::file('aadhaar_back', 'Aadhaar Back', 'aadhaar_back', extra: ['show_when' => ['id_proof', 'Aadhaar Card']]),
                    Field::file('pan_card', 'PAN Card', 'driver_pan', extra: ['show_when' => ['id_proof', 'PAN Card']]),
                ], 'ID Proof', 'Give your Aadhaar card or PAN card. Wheeltrack reviews it before approval.', 'idCard'),
                Field::section([
                    Field::text('parent_code', 'Parent ID (Transporter Employee Code)', ['nullable', 'max:60']),
                    Field::text('referral_code', 'Referral Code', ['nullable', 'max:20', 'exists:parties,referral_code']),
                ], 'Transporter & Referral', 'Fill these only if you have them', 'users'),
                Field::section([
                    Field::file('profile_photo', 'Profile Photo', 'profile_photo', extra: ['camera' => true, 'wide' => true]),
                ], 'Profile Photo', 'Take a live photo using your device camera', 'person'),
            ],

            'driving-licence' => [
                Field::section([
                    LicenceLookup::ready()
                        ? Field::make('dl_number', 'Driving Licence Number', 'lookup', ['required', 'regex:/^[A-Z0-9 \/-]{8,20}$/'], [
                            'upper' => true, 'min_length' => 8, 'maxlength' => 20, 'placeholder' => 'e.g. RJ14 20110012345', 'wide' => true,
                            'lookup_url' => '/onboarding/licence/fetch', 'verified_number' => $data['dl_verified'] ?? null,
                            'fills' => ['dl_state_id', 'dl_authority', 'dl_type', 'dl_issue_date', 'dl_expiry', 'dl_classes'],
                        ])
                        : Field::text('dl_number', 'Driving Licence Number', ['required', 'regex:/^[A-Z0-9 \/-]{8,20}$/'], ['upper' => true]),
                    Field::select('dl_state_id', 'Issuing State', $options('states'), ['required', $exists('states')]),
                    Field::text('dl_authority', 'Issuing Authority / RTO', ['nullable', 'max:100']),
                    Field::select('dl_type', 'Licence Type / Class', $pick(['Transport', 'Non-Transport']), ['required', 'in:Transport,Non-Transport']),
                    Field::date('dl_issue_date', 'Issue Date', ['required', $today]),
                    Field::date('dl_expiry', 'Expiry / Validity Date', ['required', $future]),
                    Field::text('dl_classes', 'Authorised Vehicle Classes', ['nullable', 'max:100']),
                ], 'Licence Details', LicenceLookup::ready() ? 'Enter your licence number and tap Fetch details to fill these. Or fill them in by hand, exactly as printed on your licence.' : 'Fill these in exactly as printed on your licence', 'idCard', 3),
                Field::section([
                    Field::file('dl_front', 'Driving Licence Front', 'driving_licence'),
                    Field::file('dl_back', 'Driving Licence Back', 'driving_licence'),
                ], 'Licence Images', 'Required for manual verification'),
            ],

            'vehicle' => [Field::section([
                Field::text('registration_number', 'Vehicle Registration Number', ['required', 'regex:/^[A-Z]{2}\d{1,2}[A-Z]{1,3}\d{4}$/'], ['upper' => true, 'maxlength' => 13, 'placeholder' => 'e.g. MH12AB1234']),
                Field::make('gps', 'Does this vehicle have GPS installed?', 'pills', ['nullable', 'in:yes,no,unknown'], ['options' => [['id' => 'yes', 'name' => 'Yes'], ['id' => 'no', 'name' => 'No'], ['id' => 'unknown', 'name' => "Don't Know"]]]),
            ], columns: 1)],

            'rc' => [
                Field::section([
                    Field::select('vehicle_type_id', 'Vehicle Type', $options('vehicle_types'), ['required', $exists('vehicle_types')]),
                    Field::select('body_type_id', 'Body Type', $options('body_types'), ['required', $exists('body_types')]),
                    Field::select('body_length_id', 'Body Length', $options('body_lengths'), ['required', $exists('body_lengths')]),
                    Field::select('payload_class_id', 'Payload Capacity', $options('payload_classes'), ['required', $exists('payload_classes')]),
                    Field::select('permit_type_id', 'Permit', $options('permit_types'), ['required', $exists('permit_types')]),
                    Field::date('rc_valid_upto', 'RC Valid Upto', ['required', $future]),
                ], 'Vehicle Details', 'As printed on the Registration Certificate', 'truck', 3),
                Field::section([
                    Field::make('cargo', 'Cargo Type Supported (Can Carry)', 'checklist', ['required', 'array'], ['options' => $options('cargo_types'), 'wide' => true, 'each' => [$exists('cargo_types')]]),
                ], 'Vehicle Operations', 'What this vehicle can carry', 'box', 1),
                Field::section([Field::file('rc', 'RC Upload', 'rc', extra: ['wide' => true])], 'RC Document', 'Registration Certificate'),
            ],

            'insurance' => [
                Field::section([
                    Field::text('insurance_company', 'Insurance Company', ['required', 'max:100']),
                    Field::text('insurance_policy', 'Policy Number', ['required', 'max:60']),
                    Field::date('insurance_from', 'Valid From', ['required', $today]),
                    Field::date('insurance_upto', 'Valid Upto', ['required', $future]),
                ], 'Insurance Details', 'As printed on the certificate'),
                Field::section([Field::file('insurance', 'Insurance Upload', 'insurance', extra: ['wide' => true])], 'Document', 'Required for verification'),
            ],

            'puc' => [
                Field::section([
                    Field::text('puc_number', 'PUC Number', ['required', 'max:60']),
                    Field::date('puc_from', 'Valid From', ['required', $today]),
                    Field::date('puc_upto', 'Valid Upto', ['required', $future]),
                ], 'PUC Details', 'As printed on the certificate', columns: 3),
                Field::section([Field::file('puc', 'PUC Upload', 'puc', extra: ['wide' => true])], 'Document', 'Required for verification'),
            ],

            'fitness-permit' => [
                Field::section([
                    Field::text('fitness_number', 'Fitness Certificate Number', ['required', 'max:60']),
                    Field::date('fitness_upto', 'Fitness Valid Upto', ['required', $future]),
                    Field::text('permit_number', 'Permit Number', ['nullable', 'max:60']),
                    Field::date('permit_upto', 'Permit Valid Upto', ['nullable', 'required_with:permit_number', $future]),
                ], 'Fitness / Permit Details', 'As printed on the certificate'),
                Field::section([
                    Field::file('fitness', 'Fitness Certificate Upload', 'fitness'),
                    Field::file('permit', 'Permit Upload', 'permit', false),
                ], 'Documents', 'Required for verification'),
            ],

            'transporter-id' => [Field::section([
                Field::text('transporter_code', 'Transporter ID', ['required', 'max:20'], ['upper' => true, 'placeholder' => 'e.g. WTT-10021']),
            ], columns: 1)],

            'co-details' => [
                Field::section([
                    Field::text('legal_name', 'Legal Company Name', ['required', 'min:2', 'max:200']),
                    Field::text('trade_name', 'Trade / Brand Name', ['nullable', 'max:200']),
                    Field::select('company_type_id', 'Company Type', $options('company_types'), ['required', $exists('company_types')]),
                    Field::select('business_nature_id', 'Nature of Business', $options('business_natures'), ['required', $exists('business_natures')]),
                    Field::select('industry_id', 'Industry', $options('industries'), ['required', $exists('industries')]),
                    Field::text('year_established', 'Year of Establishment', ['nullable', 'integer', 'between:1800,'.date('Y')], ['maxlength' => 4, 'inputmode' => 'numeric', 'recommended' => true]),
                    Field::text('fleet_size', 'Number of Vehicles / Fleet', [$flow === 'manufacturer' ? 'nullable' : 'required', 'integer', 'between:0,999999'], ['maxlength' => 6, 'inputmode' => 'numeric']),
                    Field::text('location_count', 'Number of Locations / Plants', ['nullable', 'integer', 'between:0,999999'], ['maxlength' => 6, 'inputmode' => 'numeric']),
                ], columns: 3),
                Field::section([
                    Field::make('reg_address', 'Registered Address', 'textarea', ['required', 'min:10', 'max:500'], ['wide' => true]),
                    $state('reg_'), $city('reg_'), $pin('reg_pincode'),
                ], 'Registered Address', 'Address on your registration documents', 'pin', 3),
                Field::section([
                    Field::make('op_same', 'Same as registered address', 'checkbox', ['boolean'], ['wide' => true]),
                    Field::make('op_address', 'Operating / Factory Address', 'textarea', ['exclude_if:op_same,true', 'required', 'min:10', 'max:500'], ['wide' => true, 'hidden_when' => 'op_same']),
                    ...array_map(fn (array $field) => ['hidden_when' => 'op_same', 'rules' => array_merge(['exclude_if:op_same,true'], $field['rules'])] + $field, [$state('op_'), $city('op_'), $pin('op_pincode')]),
                ], 'Operating / Factory Address', 'Where your business operates', 'box', 3),
                Field::section([
                    Field::make('contact_mobile', 'Contact Number', 'phone', ['required', self::MOBILE]),
                    Field::text('business_email', 'Official Business Email', ['required', 'email', 'max:255']),
                    Field::text('website', 'Website', ['nullable', 'max:255', 'regex:/^(https?:\/\/)?[\w-]+(\.[\w-]+)+([\/?#].*)?$/i']),
                    Field::text('referral_code', 'Referral Code', ['nullable', 'max:20', 'exists:parties,referral_code']),
                ], 'Business Contact', 'How Wheeltrack and drivers can reach you', 'phone', 3),
            ],

            'co-representative' => [Field::section([
                Field::text('rep_name', 'Representative Full Name', ['required', 'min:2', 'max:150']),
                Field::text('rep_designation', 'Designation', ['required', 'max:120']),
                Field::select('rep_employee_type_id', 'Employee Type', $options('employee_types'), ['required', $exists('employee_types')]),
                Field::text('rep_employee_code', 'Employee Code', ['nullable', 'max:60']),
                Field::text('rep_department', 'Department', ['nullable', 'max:120']),
                Field::date('rep_joining_date', 'Joining Date', ['nullable', $today]),
                Field::make('rep_signatory', 'Authorized Signatory', 'pills', ['required', 'in:yes,no'], ['options' => [['id' => 'yes', 'name' => 'Yes'], ['id' => 'no', 'name' => 'No']]]),
                Field::file('employment_letter', 'Joining / Appointment / Authorization Letter', 'employment_letter', false, ['wide' => true]),
            ], 'Primary representative', 'Role: Company Admin', 'person', 3)],

            'co-identity' => [Field::section([
                Field::select('rep_id_type', 'ID Document Type', $pick(['PAN Card', 'Passport', 'Voter ID', 'Driving Licence', 'Other Government ID']), ['required', 'in:PAN Card,Passport,Voter ID,Driving Licence,Other Government ID']),
                Field::text('rep_id_number', 'ID Number', ['required', 'regex:/^[A-Z0-9 \/-]{6,20}$/'], ['upper' => true]),
                Field::file('identity_proof', 'Identity Supporting Document', 'identity_proof', extra: ['wide' => true]),
            ], 'Manual verification', 'Wheeltrack reviews these details before approval', 'shield')],

            'co-kyc' => self::kyc($data),

            'co-documents' => [Field::section(self::companyDocuments($data), columns: 1)],

            default => [],
        };
    }

    /** Which business numbers each company type needs: true = required, false = optional, absent = not asked. */
    public static function kycRules(int $companyTypeId): array
    {
        return match ($companyTypeId) {
            1, 2, 3 => ['pan' => true, 'gstin' => true, 'cin' => true],     // private, public, LLP
            4 => ['pan' => true, 'gstin' => true],                          // partnership
            5 => ['pan' => true, 'gstin' => false],                         // proprietorship
            default => ['pan' => true, 'gstin' => false, 'cin' => false],
        };
    }

    private static function kyc(array $data): array
    {
        $type = (int) ($data['company_type_id'] ?? 0);
        $rules = self::kycRules($type);
        $cin = $type === 3 ? 'LLPIN' : 'CIN';
        $fields = [];

        foreach ($rules as $key => $required) {
            $need = $required ? 'required' : 'nullable';
            $fields[] = match ($key) {
                'pan' => Field::text('pan', 'PAN Number', [$need, self::PAN], ['upper' => true, 'maxlength' => 10, 'placeholder' => 'e.g. AAACW1234F']),
                'gstin' => Field::text('gstin', 'GSTIN Number', [$need, 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z0-9]{3}$/'], ['upper' => true, 'maxlength' => 15, 'placeholder' => 'e.g. 27AAACW1234F1Z5']),
                'cin' => Field::text('cin', $cin.' Number', [$need, $type === 3 ? 'regex:/^[A-Z]{3}-?\d{4}$/' : 'regex:/^[A-Z]\d{5}[A-Z]{2}\d{4}[A-Z]{3}\d{6}$/'], ['upper' => true, 'maxlength' => 21, 'placeholder' => $type === 3 ? 'e.g. AAB-1234' : 'e.g. U60231MH2019PTC123456']),
            };
        }

        return [Field::section($fields, 'Business KYC', 'These numbers are checked by Wheeltrack with your documents', 'idCard', 1)];
    }

    private static function companyDocuments(array $data): array
    {
        $type = (int) ($data['company_type_id'] ?? 0);
        $for = fn (array $types) => in_array($type, $types, true);

        return array_values(array_filter([
            Field::file('company_pan', 'Company PAN Card', 'company_pan'),
            $for([1, 2, 3, 4]) ? Field::file('gst_certificate', 'GST Registration Certificate', 'gst_certificate') : null,
            $for([1, 2, 3]) ? Field::file('incorporation', 'Incorporation Certificate', 'incorporation') : null,
            Field::file('udyam', 'Udyam Registration', 'udyam', false),
            Field::file('address_proof', 'Business Address Proof', 'address_proof', extra: ['expiry' => true]),
            Field::file('authorized_proof', 'Authorized Person Proof', 'authorized_proof'),
            Field::file('bank_proof', 'Company Bank Statement / Business Proof', 'bank_proof', $for([4, 5, 6])),
            $for([4]) ? Field::file('partnership_deed', 'Partnership Deed', 'partnership_deed') : null,
            Field::file('board_resolution', 'Board Resolution / LLP Authorization', 'board_resolution', false),
        ]));
    }
}
