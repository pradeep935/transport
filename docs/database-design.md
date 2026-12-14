# Wheeltrack: Database Design (Laravel + MySQL 8)

Status: implemented as migrations in `database/migrations` (local database `wheeltrack`). Decisions D1 to D4 accepted as assumed on 13 December 2026.
Source: `Initial structure.xlsx` (tabs DriverTransporter and Manufacturer-Supplier), the earlier mockup, and the earlier `database/transporter_schema.sql` (both in Git history up to commit `c45d8ce`).

## 1. ID rules

1. Every table has `id BIGINT UNSIGNED AUTO_INCREMENT` as its primary key. Pivot tables too.
2. Every relation is a `*_id` column with a real foreign key. No relation uses a name, mobile number, code or vehicle number.
3. Every dropdown is a master table. Records store the master `id`, never the text. No MySQL `ENUM`.
4. Master rows are seeded with fixed IDs, mirrored by PHP backed enums (`LoadStatus::Open->value === 1`). Never renumber or delete a seeded row; set `is_active = 0`.
5. Human-readable codes (`WTT-10021`, `WT-MFG-1024`, `WT-DRV-2048`, `WT10240`) are unique display columns only.
6. The one exception: `audit_logs` stores `subject_table` + `subject_id` without a foreign key, so history survives when the record is deleted.
7. An ID in a URL is not a permission. Every request is checked by a Laravel Policy against the caller's `party_id`.

### The one idea that keeps it simple: `parties`

A manufacturer, a transporter and an owner driver can all own things and do business. Each gets one row in `parties`.
Loads, bids, vehicles and invoices point to `party_id`, so there are no "type + id" polymorphic columns.

```
users ──< organization_members >── organizations ── parties
users ── drivers ── parties (owner driver only)
parties ──< loads ──< bids >── parties
bids ── trips ──< invoices ──< payments
```

## 2. Common columns

Not repeated below: all tables have `id`, `created_at`, `updated_at`. Tables marked `[soft]` also have `deleted_at`.
Master tables all have: `code` (unique), `name`, `name_hi`, `sort_order`, `is_active`.
`->` means foreign key. `?` means nullable.

## 3. Master tables

```
states
cities                state_id->states, latitude, longitude
party_types           manufacturer, transporter, owner_driver
company_types         private_limited, public_limited, llp, partnership, proprietorship, other
industries
business_natures      transporter, shipper, both
load_types            FTL, PTL
materials
vehicle_types         mini_truck, pickup, lcv, hcv, trailer, tanker, tipper, container_truck, refrigerated_truck
body_types
body_lengths
payload_classes       tons_min, tons_max
cargo_types
permit_types          national, state
document_types        applies_to, has_expiry, is_mandatory
employee_types
roles
permissions
languages
expense_types         fuel, toll, driver_allowance, loading, repair, other
alert_types           delayed, pickup_missed, stationary, eta_changed, no_suitable_bid, pod_pending, document_expiry
genders               male, female, other
address_types         registered, operating
policy_types          terms, privacy, aadhaar_consent, company_terms, company_privacy
signup_types          driver, transporter, manufacturer
otp_channels          sms, email
otp_purposes          register, login, forgot_password, trip_start
verification_types    aadhaar, pan, gstin, cin, dl, rc, insurance, puc, fitness
conversation_types    load, trip, driver
payment_methods       cash, bank_transfer, upi, gateway
report_actions        dismissed, post_removed, user_blocked
post_types            road_update, logistics_update, announcement, general
incident_types        accident, breakdown, road_closure, traffic, weather, other
```

Status master tables (same shape):

| Table | Values, in order of ID |
|---|---|
| `account_statuses` | draft, pending_review, info_required, rejected, approved, suspended |
| `verification_statuses` | not_started, pending, under_review, verified, failed, rejected |
| `association_statuses` | pending, approved, rejected, removed, withdrawn |
| `vehicle_statuses` | available, on_trip, loading, unloading, holding, breakdown, maintenance, inactive |
| `load_statuses` | draft, open, awarded, in_trip, delivered, cancelled, expired |
| `bid_statuses` | pending, accepted, rejected, withdrawn, expired |
| `trip_statuses` | assigned, documents_pending, ready, started, at_loading, in_transit, at_unloading, delivered, closed, cancelled |
| `duty_statuses` | active, rest, break, shutdown, on_leave |
| `invoice_statuses` | pending, partially_paid, paid, overdue, cancelled |
| `payment_statuses` | initiated, success, failed, refunded |

"Delayed" and "offline" are not statuses: a trip is delayed when `eta_at` is later than the promised delivery, and a vehicle is offline when its last location is old.

## 4. Accounts and parties

```
users [soft]            mobile (unique), mobile_verified_at?, email? (unique), email_verified_at?,
                        password, language_id->languages, signup_type_id->signup_types, last_login_at?
otp_codes               user_id?->users, otp_channel_id->otp_channels, destination, otp_purpose_id->otp_purposes, code_hash, attempts, expires_at, used_at?
onboarding_drafts       user_id->users (unique), data (encrypted: registration answers not yet submitted), submitted_at?
policy_versions         policy_type_id->policy_types, version, body, published_at
consents                user_id->users, policy_version_id->policy_versions, accepted_at, ip_address

parties [soft]          party_type_id->party_types, public_code (unique), display_name,
                        account_status_id->account_statuses, referral_code (unique),
                        referred_by_party_id?->parties, approved_at?

organizations           party_id->parties (unique), legal_name, trade_name?, company_type_id->company_types,
                        business_nature_id?->business_natures, industry_id->industries,
                        year_established?, contact_mobile, business_email, website?,
                        pan (encrypted), pan_hash (unique), gstin? (unique), cin? (unique),
                        fleet_size?, location_count?
organization_addresses  organization_id->organizations, address_type_id->address_types, line, city_id->cities, pincode

organization_members    organization_id->organizations, user_id->users, role_id->roles,
                        employee_code?, employee_type_id->employee_types, designation, department?,
                        joining_date?, is_primary, is_signatory, account_status_id->account_statuses
                        unique(organization_id, user_id), unique(organization_id, employee_code)
role_permissions        role_id->roles, permission_id->permissions
member_permissions      organization_member_id->organization_members, permission_id->permissions

drivers [soft]          user_id->users (unique), party_id?->parties (unique; set for owner drivers),
                        public_code (unique), first_name, middle_name?, last_name, dob, gender_id->genders,
                        guardian_name?, photo_document_id?->documents,
                        current_city_id->cities, birth_city_id?->cities,
                        current_address, permanent_address?, pincode,
                        emergency_name?, emergency_mobile?,
                        parent_member_id?->organization_members,
                        duty_status_id->duty_statuses, account_status_id->account_statuses
driver_preferred_cities driver_id->drivers, city_id->cities
driver_licences         driver_id->drivers, number_hash (unique), number (encrypted), issue_date,
                        valid_non_transport?, valid_transport?, state_id->states,
                        verification_status_id->verification_statuses

driver_associations     driver_id->drivers, organization_id->organizations,
                        association_status_id->association_statuses, reason?,
                        requested_at, decided_at?, decided_by_member_id?->organization_members
```

`parent_member_id` is the "Parent ID" in the sheet: the form takes the transporter's employee code, and the server resolves it to the member's ID.

## 5. Verification, documents and approval

```
verifications           user_id?->users, party_id?->parties, vehicle_id?->vehicles,
                        verification_type_id->verification_types,
                        verification_status_id->verification_statuses, provider, provider_reference,
                        masked_number?, result (json)?, failure_code?, verified_at?
documents [soft]        document_type_id->document_types,
                        party_id?->parties, user_id?->users, vehicle_id?->vehicles, trip_id?->trips,
                        version, storage_key, original_name, mime_type, size_bytes, sha256,
                        scan_result, number?, valid_from?, valid_upto?,
                        verification_status_id->verification_statuses,
                        reviewed_by_admin_id?->admins, reviewed_at?, rejection_reason?,
                        uploaded_by_user_id->users

admins                  name, email (unique), password, role_id->roles
approval_requests       party_id->parties, account_status_id->account_statuses, version,
                        snapshot (json), submitted_at, decided_at?, decided_by_admin_id?->admins, remarks?
approval_history        approval_request_id->approval_requests, from_status_id?->account_statuses,
                        to_status_id->account_statuses, admin_id?->admins, remarks?
audit_logs              user_id?->users, admin_id?->admins, party_id?->parties, action,
                        subject_table, subject_id, details (json)?, ip_address     (append only)
```

The full Aadhaar number is never stored, not even encrypted. Only `masked_number` (last 4 digits) and the provider reference are kept.

## 6. Vehicles

```
vehicles [soft]         owner_party_id->parties, registration_number (unique),
                        vehicle_type_id->vehicle_types, body_type_id->body_types,
                        body_length_id?->body_lengths, payload_class_id->payload_classes, payload_tons,
                        permit_type_id->permit_types, vehicle_status_id->vehicle_statuses,
                        account_status_id->account_statuses, has_gps?
vehicle_cargo_types     vehicle_id->vehicles, cargo_type_id->cargo_types
vehicle_permit_states   vehicle_id->vehicles, state_id->states
vehicle_assignments     vehicle_id->vehicles, driver_id->drivers,
                        assigned_by_user_id->users, assigned_at, removed_at?
truck_availabilities    vehicle_id->vehicles, party_id->parties, from_city_id->cities,
                        to_city_id?->cities, available_from, closed_at?
```

One open assignment per vehicle and per driver: enforce with a generated column and a unique index, as in the existing schema.
The same technique (`trips.live_load`) allows only one trip per load that is not cancelled.

## 7. Loads, bids and trips

```
loads [soft]            load_code (unique), poster_party_id->parties, posted_by_user_id->users,
                        load_type_id->load_types, material_id->materials, payload_tons,
                        vehicle_type_id->vehicle_types, body_type_id?->body_types,
                        pickup_city_id->cities, drop_city_id->cities, pickup_address?, drop_address?,
                        distance_km, pickup_date, expected_delivery_date,
                        offered_amount, advance_amount?, load_status_id->load_statuses,
                        price_raised_at?
bids                    load_id->loads, bidder_party_id->parties, placed_by_user_id->users,
                        amount, advance_amount? (null = negotiable), bid_status_id->bid_statuses,
                        raised_at?
                        unique(load_id, bidder_party_id)
bid_revisions           bid_id->bids, amount, advance_amount?, user_id->users
load_dismissals         load_id->loads, party_id->parties            ("Reject" in Available Loads)

trips                   load_id->loads, accepted_bid_id->bids (unique), carrier_party_id->parties,
                        vehicle_id?->vehicles, driver_id?->drivers,
                        trip_status_id->trip_statuses, agreed_amount, agreed_advance,
                        consent_at?, consent_user_id?->users, start_otp_verified_at?,
                        advance_received_at?, eway_bill_number?, started_at?, eta_at?,
                        delivered_at?, pod_document_id?->documents, cancelled_reason?
trip_status_history     trip_id->trips, trip_status_id->trip_statuses, user_id?->users, note?
trip_locations          trip_id->trips, latitude, longitude, speed_kmph?, recorded_at
                        index(trip_id, recorded_at)
trip_expenses           trip_id->trips, expense_type_id->expense_types, amount, litres?, document_id?->documents
alerts                  alert_type_id->alert_types, party_id->parties, load_id?->loads, trip_id?->trips,
                        vehicle_id?->vehicles, message, resolved_at?
```

Accepting a bid must run in one database transaction with a row lock on the load: mark that bid accepted, the others rejected, the load awarded, and create the trip. This stops two bids being accepted.

## 8. Money

```
invoices                invoice_number (unique), trip_id->trips, from_party_id->parties,
                        to_party_id->parties, amount, tax_amount, due_date, invoice_date,
                        invoice_status_id->invoice_statuses, document_id?->documents
payments                invoice_id?->invoices, trip_id->trips, payer_party_id->parties,
                        payee_party_id->parties, amount, is_advance,
                        payment_status_id->payment_statuses, payment_method_id->payment_methods, gateway_reference?, paid_at?
```

Amounts are `DECIMAL(12,2)` in rupees. Outstanding is calculated from successful payments, not typed in.

## 9. Messages, notifications and community

```
conversations           conversation_type_id->conversation_types, load_id?->loads, trip_id?->trips
conversation_members    conversation_id->conversations, user_id->users, last_read_at?
messages [soft]         conversation_id->conversations, sender_user_id->users, body, document_id?->documents
user_notifications      user_id->users, alert_id?->alerts, title, body, url, read_at?

posts [soft]            user_id->users, party_id->parties, post_type_id->post_types,
                        incident_type_id?->incident_types, city_id?->cities, place?, body, hidden_at?
post_media              post_id->posts, document_id->documents
post_reactions          post_id->posts, user_id->users          unique(post_id, user_id)
post_comments [soft]    post_id->posts, user_id->users, body
post_reports            post_id->posts, user_id->users, reason, reviewed_by_admin_id?->admins, report_action_id?->report_actions
user_blocks             user_id->users, admin_id->admins, reason, ends_at?
```

Laravel's built-in tables (`personal_access_tokens`, `jobs`, `failed_jobs`, `cache`, `sessions`) are used as they are.

## 10. Screen to table check

| Screen in the sheet | Tables |
|---|---|
| Register, Login, Forgot | users, otp_codes, consents, parties, organizations, drivers |
| Home KPIs, Needs attention | loads, bids, trips, alerts (calculated) |
| Loads: Available, My Bids, Won, Completed, Return | loads, bids, load_dismissals, trips |
| Assignment, Start trip | trips, vehicle_assignments, documents, payments |
| Track | trips, trip_locations, drivers, vehicles |
| Fleet, Add Driver, Add Vehicle, People Request | vehicles, vehicle_cargo_types, driver_associations, documents |
| Trips | trips, trip_status_history |
| Messages | conversations, conversation_members, messages |
| Analytics | calculated from trips, invoices, payments, trip_expenses |
| Payment & Invoice | invoices, payments |
| Community | posts and the post_* tables, user_blocks |

## 11. Decisions needed before building

| # | Question | Assumed here |
|---|---|---|
| D1 | Can one vehicle carry several PTL loads in one journey? | No: one trip has one load. Changing this later needs a `trip_loads` table. |
| D2 | May a driver who works for a transporter bid on loads? | No: only owner drivers and transporters bid. |
| D3 | Does money pass through Wheeltrack, or do parties pay each other and only record it? | Recorded only in the first release. |
| D4 | Who pays GST and who raises the invoice? | Carrier raises it to the load poster. |
| D5 | Where do fuel use and empty kilometres come from? | Typed into `trip_expenses`; empty KM needs GPS history. |
| D6 | Business partner modules (Parts, Insurance, GPS, Vehicle Manufacturer) | Not designed: the sheet lists only their names. |

## Columns added after the first design

| Table | Columns | Why |
|---|---|---|
| `organization_members` | `name`, `deactivated_at` | Representative's name; turning a representative's access off without deleting history |
| `admins` | `disabled_at`, `two_factor_secret` (encrypted), `two_factor_confirmed_at` | Staff management (the two-factor columns are no longer used) |

When a member has rows in `member_permissions`, those replace the role's permissions; without rows the role applies.

