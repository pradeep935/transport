<?php

namespace App\Support;

/** The outside services the admin panel holds settings for. */
final class Services
{
    /**
     * code => title, note, whether the app already uses it, and its fields:
     * name => [label, secret, extra validation rules].
     *
     * @return array<string, array{title: string, note: string, connected: bool, fields: array<string, array{0: string, 1: bool, 2?: array<int, string>}>}>
     */
    public static function all(): array
    {
        $url = ['url:http,https'];

        return [
            'contact' => ['title' => 'Contact details', 'note' => 'Shown on the website. An empty field is hidden.', 'connected' => true, 'fields' => [
                'phone' => ['Customer care number', false, ['regex:/^\+?[0-9 ()-]{8,20}$/']], 'email' => ['Support email', false, ['email']],
                'about_url' => ['About Us page address', false, $url], 'instagram_url' => ['Instagram address', false, $url], 'linkedin_url' => ['LinkedIn address', false, $url],
            ]],
            'mail' => ['title' => 'Email (SMTP)', 'note' => 'Email OTPs are sent through this account.', 'connected' => true, 'fields' => [
                'host' => ['SMTP host', false], 'port' => ['Port (587 or 465)', false, ['integer', 'between:1,65535']], 'username' => ['Username', false], 'password' => ['Password', true],
                'from_address' => ['From email', false, ['email']], 'from_name' => ['From name', false],
            ]],
            'aadhaar' => ['title' => 'Aadhaar details lookup', 'note' => 'On: a driver types the Aadhaar number and the name, birth date, gender and address are fetched and saved. Off: drivers fill these in by hand.', 'connected' => true, 'fields' => [
                'base_url' => ['API address', false, $url], 'api_key' => ['API key', true], 'client_id' => ['Client ID', false],
            ]],
            'licence' => ['title' => 'Driving licence lookup', 'note' => 'On: a driver types the licence number and the state, dates and class are fetched and saved (the date of birth from the earlier step is sent with it). Off: drivers fill these in by hand.', 'connected' => true, 'fields' => [
                'base_url' => ['API address', false, $url], 'api_key' => ['API key', true], 'client_id' => ['Client ID', false],
            ]],
            'sms' => ['title' => 'SMS OTP', 'note' => 'Needs DLT registration.', 'connected' => false, 'fields' => [
                'provider' => ['Provider', false], 'api_key' => ['API key', true], 'sender_header' => ['Header (sender ID)', false], 'dlt_entity' => ['DLT Entity ID', false], 'dlt_template' => ['DLT Template ID', false],
            ]],
            'kyc' => ['title' => 'KYC and RTO verification', 'note' => 'Aadhaar, PAN, GSTIN, licence and vehicle RC checks.', 'connected' => false, 'fields' => [
                'provider' => ['Provider', false], 'base_url' => ['API address', false, $url], 'client_id' => ['Client ID', false], 'api_key' => ['API key', true],
            ]],
            'maps' => ['title' => 'Maps', 'note' => 'Distance, routes and the map.', 'connected' => false, 'fields' => [
                'provider' => ['Provider', false], 'api_key' => ['API key', true],
            ]],
            'gps' => ['title' => 'GPS and FASTag', 'note' => 'Vehicle location.', 'connected' => false, 'fields' => [
                'provider' => ['Provider', false], 'base_url' => ['API address', false, $url], 'username' => ['Username', false], 'api_key' => ['API key', true],
            ]],
            'eway' => ['title' => 'E-Way Bill', 'note' => 'Through a GSP.', 'connected' => false, 'fields' => [
                'gsp' => ['GSP', false], 'username' => ['API username', false], 'password' => ['API password', true], 'client_id' => ['Client ID', false], 'client_secret' => ['Client secret', true],
            ]],
            'payment' => ['title' => 'Payment gateway', 'note' => 'Payments are recorded by hand until this is connected.', 'connected' => false, 'fields' => [
                'provider' => ['Provider', false], 'key_id' => ['Key ID', false], 'key_secret' => ['Key secret', true], 'webhook_secret' => ['Webhook secret', true],
            ]],
            'whatsapp' => ['title' => 'WhatsApp', 'note' => 'WhatsApp Business API.', 'connected' => false, 'fields' => [
                'provider' => ['Provider', false], 'phone_number' => ['Phone number ID', false], 'access_token' => ['Access token', true],
            ]],
        ];
    }
}
