# Employee Payroll & Attendance Management System

A web-based system for managing employees, attendance, leave, and monthly payroll with
downloadable PDF salary slips. Built as a Laravel application with role-based access control,
a queued payroll pipeline, audit logging, dashboards, reports, and a Sanctum REST API.

## Tech Stack

| Layer | Choice |
|-------|--------|
| Framework | **Laravel 12** (12.62) |
| Language | **PHP 8.2** |
| Database | **MySQL 8** (developed against MariaDB 10.4 via the `mysql` driver — wire compatible) |
| Front-end | **Bootstrap 5** (compiled with Vite) + Blade |
| Auth (web) | `laravel/ui` Bootstrap scaffolding |
| Authorization | **spatie/laravel-permission** (roles + granular permissions) |
| API auth | **Laravel Sanctum** (token-based) |
| PDF | **barryvdh/laravel-dompdf** |
| Queue | database driver |
| Mail | `log` driver (dev) |

## Requirements

- PHP 8.2+ with extensions: `pdo_mysql`, `mbstring`, `openssl`, `zip`, `gd`, `bcmath`, `fileinfo`
- Composer 2
- Node 18+ / npm
- MySQL 8 (or MariaDB 10.4+)

## Setup

```bash
# 1. Install dependencies
composer install
npm install && npm run build

# 2. Environment
cp .env.example .env
php artisan key:generate
# Edit .env: set DB_DATABASE=payroll_system, DB_USERNAME, DB_PASSWORD
#   QUEUE_CONNECTION=database, MAIL_MAILER=log, APP_TIMEZONE=Asia/Kolkata

# 3. Create the database, then build schema + demo data
php artisan migrate:fresh --seed

# 4. Storage symlink (salary slips live on a private disk)
php artisan storage:link

# 5. Run the app
php artisan serve
```

### Importing the SQL dump (alternative to migrate)

A seeded dump is provided at [`database/payroll_system.sql`](database/payroll_system.sql):

```bash
mysql -u root payroll_system < database/payroll_system.sql
```

### Running the queue (required for payroll)

Salary-slip PDF generation, the notification email, and the activity-log entry run on a queued
job. **Payroll stays in `pending` until a worker processes it:**

```bash
php artisan queue:work
```

### Scheduled command

A nightly command closes the day (marks no-shows Absent, dangling clock-ins Half Day). It is
registered on the scheduler (`attendance:close`, daily 23:55). Run the scheduler with
`php artisan schedule:work`, or invoke manually: `php artisan attendance:close`.

## Seeded Logins

All seeded accounts use the password **`password`**.

| Role | Email |
|------|-------|
| Super Admin | `admin@payroll.test` |
| HR Manager | `hr.riya@payroll.test` (also `hr.amit@payroll.test`) |
| Employee | `rahul.mehta@payroll.test` (any seeded `firstname.lastname@payroll.test`) |

## Roles & Authorization (RBAC)

Authorization is owned by **spatie/laravel-permission** — there is **no `users.role` column**.
The `UserRole` enum is the canonical list of role names; the `Permission` enum is the canonical
list of permissions. `RolePermissionSeeder` seeds them.

| Role | Permissions |
|------|-------------|
| **super_admin** | all permissions (seeded manually, never registerable) |
| **hr_manager** | manage employees, archive employees, approve/reject leave, process payroll, generate slips, view reports |
| **employee** | mark attendance, apply leave, view own data |

All checks are **permission-based** — `@can('permission')` in views, `$this->authorize(...)` in
controllers, and `permission:` / `role:` route middleware. The same Policies apply to web and API
routes. Public self-registration is disabled; employees are onboarded by HR.

## Database Structure

| Table | Key columns |
|-------|-------------|
| `users` | id, name, email (unique), password — login identity only |
| `roles`, `permissions`, `model_has_roles`, `role_has_permissions`, … | spatie RBAC tables |
| `departments` | id, name (unique), code (unique), is_active |
| `designations` | id, department_id → departments, title, is_active |
| `employees` | id, **user_id (unique)** → users, **employee_code (unique, EMP-0001)**, phone, date_of_joining, department_id, designation_id, employment_type (enum string), basic_salary `decimal(12,2)`, is_active, **deleted_at** (soft delete) |
| `attendances` | id, employee_id, date, clock_in, clock_out, total_hours, late_minutes, overtime_hours, status (enum string) — **unique(employee_id, date)** |
| `leaves` | id, employee_id, leave_type, start_date, end_date, total_days, reason, status, approved_by → users, approved_at, decision_note |
| `payrolls` | id, employee_id, year, month, status, basic/house/travel/overtime/leave_deduction/tax/other/net `decimal(12,2)`, attendance summary columns, **snapshot (json)**, processed_by, processed_at — **unique(employee_id, year, month)** |
| `salary_slips` | id, payroll_id, employee_id, slip_number (unique), file_disk, file_path, is_current, generated_at |
| `audit_logs` | id, **auditable_type/auditable_id (morph)**, event, old_values (json), new_values (json), user_id, timestamps |

Enums (`UserRole`, `EmploymentType`, `AttendanceStatus`, `LeaveType`, `LeaveStatus`,
`PayrollStatus`, `Permission`) are PHP backed enums stored in plain **string** columns and cast in
the models — no native DB ENUM columns.

## Relationships

- **User 1—1 Employee** — login identity vs employment profile. HR/Super Admin are users **without**
  an employee profile. Archiving soft-deletes the *profile*, never the login.
- **Department 1—* Designation**, **Department 1—* Employee**, **Designation 1—* Employee**
- **Employee 1—* Attendance / Leave / Payroll / SalarySlip**
- **Leave *—1 approver (User)**
- **Payroll 1—* SalarySlip**, `currentSlip()` = the non-superseded slip; **Payroll *—1 processor (User)**
- **AuditLog morphTo auditable** (Employee, Leave, Payroll, …) and **belongsTo User** (actor)

The auto employee code (`EMP-0001`) is generated by the `Employee` model `creating` event using
the next id counted **with trashed**, so archived codes are never reused.

## Payroll Calculation Logic

Formula (`app/Services/PayrollService.php`):

```
Net = Basic
    + House Allowance + Travel Allowance
    + Overtime Amount
    − Unpaid-Leave Deduction
    − Tax
    − Other Deductions
```

- **Config-driven** (`config/payroll.php`): house allowance %, travel fixed amount, overtime
  multiplier, tax %, payable working days, standard daily hours, slip disk/dir. No magic numbers.
- **Sources of truth**: overtime hours come from the month's `attendances`; unpaid-leave days come
  from **approved** `leaves`; the attendance summary is recomputed from attendance rows.
- **Money** is computed with **bcmath** (no float arithmetic) and stored as `decimal:2`.
- **Idempotency**: `unique(employee_id, year, month)` + a `lockForUpdate` guard. Re-running a
  **completed** month is a no-op unless forced; a forced run supersedes the prior slip.
- **Immutable snapshot**: salary breakdown + attendance summary + employee details are frozen into
  the payroll's `snapshot` JSON at generation, so previously issued slips never recompute when the
  underlying data later changes.

## Queue Implementation

Generating payroll dispatches `App\Jobs\GenerateSalarySlip` (`ShouldQueue`, `tries=3`, backoff)
**after the payroll transaction commits**. The job:

1. Is **idempotent** — skips if a current slip file already exists.
2. Renders the salary-slip **PDF** (dompdf) from the immutable snapshot and stores it on the
   **private `slips` disk** (`storage/app/private/slips`) — never a public URL.
3. Records the `SalarySlip` row (superseding any prior current slip).
4. Sends `App\Mail\SalarySlipMail` (PDF attached; `log` mailer in dev).
5. Writes a `payroll_generated` entry to `audit_logs`.
6. On failure, `failed()` sets `PayrollStatus::Failed`.

Run a worker (`php artisan queue:work`) for slips to be produced. Employees download their own
slips from **My Salary Slips**; HR/Admin can download any from the payroll listing.

## Audit Log

Eloquent Observers record changes to the polymorphic `audit_logs` table:

- `EmployeeObserver` → `salary_changed` (basic salary) and `employee_updated` (other profile fields)
- `LeaveObserver` → `leave_status_changed` (approve/reject transition)
- The payroll job writes its own `payroll_generated` activity entry.

Each entry stores the changed attributes (old → new), the **acting user** (`App\Support\AuditActor`
resolves `auth()->id()` with a safe null fallback for console/queue/seeder), the event, and the
timestamp. A read-only **Audit Log** screen (Reports menu) is available to HR/Super Admin.

## API Usage

A Sanctum-protected REST API is provided. Endpoints:

| Method | Endpoint | Purpose |
|--------|----------|---------|
| POST | `/api/login` | Obtain a Sanctum token |
| GET | `/api/employees` | List employees |
| GET | `/api/attendance` | List attendance |
| POST | `/api/attendance` | Clock in / out |
| POST | `/api/leave-request` | Apply for leave |
| GET | `/api/payroll` | List payroll |

Responses use API Resources; authorization reuses the same Policies/permissions as the web app.

- Full reference: [`docs/API.md`](docs/API.md)
- Postman collection: [`postman/payroll-api.postman_collection.json`](postman/payroll-api.postman_collection.json)
  and environment [`postman/payroll-api.postman_environment.json`](postman/payroll-api.postman_environment.json)

## Testing

```bash
php artisan test
```

The feature suite covers RBAC, employee CRUD/archive, attendance metrics + nightly close,
leave overlap/approval write-through, payroll formula/idempotency/queue/snapshot, dashboards,
reports (search/sort/pagination), audit logging, and the API.

## Project Conventions

- Thin controllers; business logic in `app/Services/*` and Eloquent Observers.
- All validation in Form Request classes; all API output through API Resources.
- See [`CLAUDE.md`](CLAUDE.md) for the full architecture working agreement.
