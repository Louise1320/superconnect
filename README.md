# SuperConnect — Super Health Digos Management System

SuperConnect is a web-based health center management system built with Laravel for **Super Health Digos** (Davao del Sur State College capstone). A single shared `Visit` record progresses sequentially across clinic stations under Attribute-Based Access Control (ABAC), encrypted sensitive clinical fields, full audit logging, and real-time AJAX queue polling.

## Stack

- **Backend:** PHP 8.2+, Laravel, Fortify, Policy/Gate ABAC (`AbacService`)
- **Frontend:** Blade, Bootstrap 5, Bootstrap Icons, Chart.js, vanilla JS (AJAX polling every 5–10 seconds, bundled via Vite)
- **Database:** MySQL (runtime) / SQLite (in-memory automated test suite)

## Security & Architecture Highlights

- **Attribute-Based Access Control (ABAC):** Access is evaluated by `App\Services\AbacService` across **user attributes** (`role`, `assigned_station`, `duty_status`, `is_active`, `allowed_ip`), **record attributes** (`sensitivity`, record ownership/type), **visit attributes** (`current_station`, `status`), and **environment attributes** (clinic hours, terminal IP).
- **Station Isolation:** Only active, on-duty personnel assigned to a visit's `current_station` can view or edit that visit. Forwarding immediately revokes access from the previous station. System administrators see aggregated operational metrics and reference data only, not individual clinical diagnosis/treatment details by default.
- **Encryption at Rest:** `Patient` contact details (`contact_no`, `address`, `philhealth_pin`), `VitalSign` nurse assessment (`assessment`), `Consultation` (`diagnosis`, `treatment_notes`), `LabResult` (`result`), and `Prescription` (`instructions`) use Laravel `encrypted` casts. Passwords use Laravel `hashed` casts.
- **Audit Logging:** `AuditLogService` records views, creations, updates, station transitions, slip generations, and ABAC denials in `audit_logs` while redacting encrypted payloads.
- **PhilHealth / YAKAP Isolation:** Internal system tracking only — no live connection to external PhilHealth servers. Generated slips carry the *"System-generated copy for health center record-keeping only. Not an official PhilHealth document."* notice.

---

## Setup Steps

1. **Install dependencies:**
   ```bash
   composer install
   npm install
   ```

2. **Configure environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update database settings in `.env` (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

3. **Run migrations and baseline seeders** (creates 7 role accounts, disease categories, 10 lab services, 15 medicines with initial batches, 30 dummy Digos City patients, and sample station visits):
   ```bash
   php artisan migrate --seed
   ```

4. **(Optional) Seed ~24 months of synthetic historical data** for analytics (includes June–October dengue spikes, respiratory peaks, wait-time logs, and barangay distribution):
   ```bash
   php artisan db:seed --class=DummyHistoricalDataSeeder
   ```

5. **Build frontend assets:**
   ```bash
   npm run build
   ```

6. **Run the application:**
   ```bash
   php artisan serve
   ```
   Or open via your configured local Laravel Herd virtual host.

---

## Seeded Login Credentials (Per Role)

All seeded accounts start `on_duty`, `is_active = true`, verified, and share the password **`password`**:

| Role | Staff Name | Email | Assigned Station | Dashboard Route |
| :--- | :--- | :--- | :--- | :--- |
| **Administrator** | Dr. Elena Santos | `admin@superconnect.test` | Admin Office (`null`) | `/admin/dashboard` |
| **Registration** | Maya Cruz | `registration@superconnect.test` | `registration` | `/registration/dashboard` |
| **PhilHealth / YAKAP** | Paolo Villanueva | `philhealth@superconnect.test` | `philhealth` | `/philhealth/dashboard` |
| **Nurse** | Nurse Clara Bautista | `nurse@superconnect.test` | `nurse` | `/nurse/dashboard` |
| **Doctor** | Dr. Marcus Reyes | `doctor@superconnect.test` | `doctor` | `/doctor/dashboard` |
| **Laboratory** | Jessa Navarro, RMT | `laboratory@superconnect.test` | `laboratory` | `/laboratory/dashboard` |
| **Pharmacy** | Claire Mendoza, RPh | `pharmacy@superconnect.test` | `pharmacy` | `/pharmacy/dashboard` |

---

## Patient End-to-End Walkthrough (`Registration` → `Completed`)

1. **Registration Desk (`registration@superconnect.test`)**
   - Open **Patient Search & Intake** (`/patients`) or **New Patient Intake** (`/patients/create`) to search an existing Digos City patient or register a new dummy patient profile (`barangay` dropdown of Digos barangays).
   - Open a visit (`V-YYYYMMDD-XXX`), which sets `current_station = 'philhealth'`, opens `visit_station_logs`, and prints the queue intake slip.
   - Monitor live facility-wide patient progress and wait times at **Queue Monitor** (`/registration/queue-monitor`), which polls `/poll/registration-queue-monitor` every 5 seconds.

2. **PhilHealth / YAKAP Window (`philhealth@superconnect.test`)**
   - Open **My Queue** (`/station/queue`), select the queued visit, and record verification outcome (`not_verified`, `registered_other_facility`, or `newly_registered_yakap`) plus patient photo via webcam (`getUserMedia`) or file upload fallback.
   - Record utilization transactions to compute the patient's remaining yearly balance strictly from recorded entries, and print internal **Registration Slip** or **QR Authorization Slip**.
   - Click **Forward to Nurse** — PhilHealth immediately loses ABAC access to the visit.

3. **Nurse Triage (`nurse@superconnect.test`)**
   - Open the visit from Nurse **My Queue**, inspect patient demographics and PhilHealth/YAKAP clearance status, and encode vital signs (`bp`, `temp`, `pulse`, `resp_rate`, `weight`, `height`, `chief_complaint`) and encrypted `assessment`.
   - Click **Forward to Doctor**.

4. **Doctor Consultation (`doctor@superconnect.test`)**
   - Open the visit from Doctor **My Queue** to view the **Digital Patient Chart**: current visit vitals/assessment alongside read-only history of **All Previous Visits** across all doctors (`viewContinuity` ABAC gate).
   - Check the recent-lab duplicate warning, record encrypted **Diagnosis** (with `DiseaseCategory` dropdown) and **Treatment Notes**, add `onsite`/`external` **Lab Requests**, and add **Prescriptions** (medicine, quantity, encrypted instructions).
   - Click **Send to Laboratory** (if diagnostics are needed), **Send to Pharmacy**, or **Complete without prescription**.

5. **Clinical Laboratory (`laboratory@superconnect.test`)** *(when sent to Laboratory)*
   - Open **Lab Requests** (`/laboratory/requests`) or the visit card to view `onsite`/`external` requests, update statuses (`pending` → `in_progress` → `completed`), and encode encrypted `LabResult` findings.
   - Once all lab requests on the visit are marked `completed`, the visit automatically returns to **`doctor`** so the attending doctor can review the encoded results on screen and route the patient via **Send to Pharmacy** (or **Complete without prescription**).

6. **Pharmacy & Inventory (`pharmacy@superconnect.test`)**
   - Open the visit from Pharmacy **My Queue** to inspect prescriptions and batch stock status.
   - Click **Dispense & Complete Visit** — inventory is deducted automatically using **FEFO** (earliest-expiry batch first), over-stock dispensing is blocked with a validation error, `DispensingRecord` entries are saved, and the visit status moves to **`completed`**.
   - Manage incoming batches at **Stock-In Batches** (`/pharmacy/stock-in`) and review `Available`, `Low-stock` (below threshold), `Out-of-stock`, `Near-expiry` (within 90 days), and **Top Dispensed Medicines** on **Inventory & Expiry** (`/medications`).

7. **Governance, Reference Data & Analytics (`admin@superconnect.test`)**
   - Manage staff ABAC attributes (`/admin/users`), toggle global ABAC policy settings (`/admin/abac-settings`), filter `/admin/audit-logs`, manage CRUD catalogs & disease-category-to-medicine mappings (`/admin/reference-data`), and review the Chart.js **Descriptive Analytics Dashboard** (`/admin/dashboard` & `/analytics` — also accessible to on-duty doctors).

---

## Testing & Quality Checks

```bash
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=512M --no-progress
php vendor/bin/phpunit --testdox
```
