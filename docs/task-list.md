# Wheeltrack: Work Plan

Backend: Laravel (current stable release) with MySQL 8. The current screens stay; sample data is replaced by API calls.
Database: see [database-design.md](database-design.md). Code: `backend/`.

"Days" are rough working days for one experienced Laravel developer. They are planning figures, not a commitment, and exclude waiting for providers.

## Before development (client)

| ID | Task | Why now |
|---|---|---|
| C-01 | Answer decisions D1 to D6 in the database design | They change tables |
| C-02 | Choose hosting (Indian region) and domain | Needed for staging |
| C-03 | Start SMS sender and DLT template registration | Takes time; OTP cannot go live without it |
| C-04 | Choose a KYC vendor for Aadhaar, PAN, GSTIN, DL, RC | Contract and test keys needed for phase 4 |
| C-05 | Get Terms and Privacy Policy reviewed by a lawyer (DPDP Act) | Needed before real user data |
| C-06 | Decide how Wheeltrack earns: commission or subscription | Affects billing |

## Phase 1: Foundation

| ID | Task | Needs | Days | Done when |
|---|---|---|---|---|
| T-101 | Create Laravel project, Git, `.env`, staging server, daily backup | C-02 | 2 | Staging opens over HTTPS; a backup has been restored once |
| T-102 | Migrations and seeders for master tables, with fixed IDs | C-01 | 3 | `migrate --seed` runs cleanly on an empty database |
| T-103 | Migrations for users, parties, organizations, members, drivers | T-102 | 3 | Foreign keys and unique rules tested |
| T-104 | Register, login, OTP, forgot password and user ID | T-103 | 5 | Rate limits and OTP expiry tested; passwords hashed |
| T-105 | Roles, permissions and Policies | T-104 | 3 | A test proves one party cannot read another's records by changing an ID |
| T-106 | Private file storage with type, size and malware checks | T-103 | 3 | Files open only through signed, permitted links |
| T-107 | Audit log | T-103 | 1 | Sensitive actions appear with user and time |

## Phase 2: Registration and admin approval

| ID | Task | Needs | Days | Done when |
|---|---|---|---|---|
| T-201 | Driver registration screens on the real API | T-104, T-106 | 4 | A driver registers on one phone and logs in on another |
| T-202 | Transporter registration screens on the real API | T-104, T-106 | 5 | Company, representatives, KYC and documents saved |
| T-203 | Manufacturer registration (full company form, not the mockup one) | T-202 | 3 | Same approval path as transporter |
| T-204 | Admin panel: login, queues, approve, reject, ask for more | T-201 to T-203 | 6 | No account can trade before approval |
| T-205 | Driver and transporter association, Parent ID, people requests | T-201, T-202 | 3 | Request, accept, reject and withdraw work |
| T-206 | Vehicles, cargo types, documents, assignment to driver | T-202 | 4 | One open assignment per vehicle and driver is enforced |

## Phase 3: Loads to delivery (first launch)

| ID | Task | Needs | Days | Done when |
|---|---|---|---|---|
| T-301 | Create load, city distance, load list and filters | Phase 2 | 4 | Lists are paged and filtered on the server |
| T-302 | Bidding, "offer more" once, reject, truck availability post | T-301 | 4 | Rules are checked on the server |
| T-303 | Accept bid and create trip in one transaction | T-302 | 2 | Two simultaneous accepts produce one trip |
| T-304 | Assignment, consent, start OTP, advance record, e-way number, start | T-303, T-206 | 4 | A trip cannot start with a missing step or expired document |
| T-305 | Trip status updates, delivery, POD upload | T-304 | 3 | Status history is complete |
| T-306 | Invoice and manual payment record | T-305 | 3 | Outstanding and overdue are calculated correctly |
| T-307 | Home figures, alerts and notifications | T-306 | 4 | Every number matches its list |
| T-308 | Security review, load test, user testing, bug fixing | T-307 | 6 | No open high-severity issue |

**Launch here.** Phases 1 to 3 are about 75 developer days.

## Phase 4: Real verification

| ID | Task | Needs | Days | Done when |
|---|---|---|---|---|
| T-401 | SMS and email OTP providers | C-03 | 2 | Delivery and failures are logged |
| T-402 | Aadhaar, PAN, GSTIN, CIN checks | C-04 | 5 | Provider keys stay on the server; manual review is the fallback |
| T-403 | Driving licence, RC, insurance, PUC, fitness checks | C-04 | 4 | Same as above |
| T-404 | Document expiry reminders | T-403 | 2 | Reminders go out before expiry |

## Phase 5: Messages, community, analytics

| ID | Task | Needs | Days | Done when |
|---|---|---|---|---|
| T-501 | Load, trip and driver messages | Phase 3 | 4 | Only members can read a conversation |
| T-502 | Community feed, posts, media, comments, ranking | Phase 3 | 5 | Feed ranks by route, verified user, recency |
| T-503 | Report, admin review, remove post, block user | T-502 | 3 | A blocked user cannot post |
| T-504 | Analytics and trip expenses | T-306 | 6 | Totals reconcile with invoices |
| T-505 | Hindi for all screens | Phase 3 | 4 | No English label left in Hindi mode |

## Phase 6: Tracking and payments

| ID | Task | Needs | Days | Done when |
|---|---|---|---|---|
| T-601 | Android driver app sending location in the background | Phase 3 | 15 | Location arrives with the screen off |
| T-602 | Maps, road distance, ETA, delay and stationary alerts | T-601 | 6 | Alerts match real movement |
| T-603 | Online payment through a licensed gateway | D3, C-06 | 8 | Reconciliation report matches the gateway |

## Progress (13 December 2026)

| ID | State |
|---|---|
| T-101 | Part done: Laravel 13 + Vue 3 project in `backend/`, running locally. Staging server and backup wait for C-02. |
| T-102, T-103 | Done: master tables with fixed IDs, 36 states and 774 cities; account, party, organization, member and driver tables. |
| T-104 | Done: register (both OTPs, consent), login by password or OTP, forgot password and user ID. OTPs are written to a local log file; an SMS and email provider is still needed. |
| T-105 | Done: party isolation through Laravel Policies, role and per-representative permissions, tests that another party is refused. |
| T-106 | Done in code: private storage, type and size checks, permitted downloads, virus scan hook (`FILE_SCANNER`). A scanner must be installed on the server. |
| T-107 | Done: admin actions and customers' changes are logged; each company sees its own log. |
| T-201 | Done with manual verification. Aadhaar, licence and RC are not checked online (C-04). |
| T-202 | Done: company registration with the primary representative; more representatives are added from the dashboard with mobile and email OTP, roles and permissions. |
| T-203 | Done: manufacturers fill the full company form (details, representative, identity, KYC, documents, review). |
| T-204 | Done: review queues, approve, reject, ask for more, suspend, restore, vehicle approval, reported posts and user blocking, staff accounts, two-factor login. |
| T-205, T-206 | Done: driver requests (accept, reject, withdraw), vehicles, documents with renewal history, vehicle assignment to drivers. |
| T-301 to T-306 | Done: load to payment. Loads, Trips and Payments lists are paged (20 rows) and filtered on the server. Home, Track and Analytics still read all of a party's loads. |
| T-307 | Done: home figures and in-app alerts. No push, SMS or email notifications. |
| T-308 | Not done: needs a staging server and real users. |
| T-401 to T-403 | Not done: need providers (C-03, C-04). |
| T-404 | Part done: expiring vehicle papers show as alerts. Reminders by SMS or email need T-401. |
| T-501 to T-503 | Done: messages, community feed, reports, post removal, user blocking. |
| T-504 | Done: analytics and trip expenses. |
| T-505 | Done: English and Hindi on the screens. Legal policy text and some server validation messages stay in English. |
| T-601, T-602 | Not done: Android driver app and maps. |
| T-603 | Not done: payment gateway (D3, C-06). Payments are recorded by hand. |
| Screens | Landing, registration type, business partner pages, owner driver and transporter driver dashboards, company profile, representatives, vehicle assignment, documents and audit are built. Business partner categories have no online registration, as in the mockup. |

## Testing rule for every task

A task is done only with automated tests for its rules, including one test that another party is refused.

## Fix before anything goes online

| ID | Item |
|---|---|
| S-01 | The mockup screens under `app/` open without login. Do not publish them as a live product. |
| S-02 | `database/` is served by the web server. In Laravel only `public/` is served. |
| S-03 | `tmp/screenshots` is committed to Git. Remove it from the repository. |
