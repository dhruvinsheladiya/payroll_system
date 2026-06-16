# CLAUDE.md — Employee Payroll & Attendance Management System

> Working agreement for this project. This file is the source of truth for stack, architecture,
> and process. Read it before making any change. Do not violate the **non-negotiable** rules below.

## 1. What we're building

A web-based **Employee Payroll & Attendance Management System** where an organization manages
employees, attendance, leave requests, and monthly salary processing. Three roles —
**Employee**, **HR Manager**, **Super Admin**. Final deliverables: complete Laravel project,
MySQL database dump, Postman collection, and README.

## 2. Stack (pinned)

| Item | Choice |
|------|--------|
| Framework | **Laravel 12.x** (newest line supporting PHP 8.2; L13 would require PHP ≥ 8.3) |
| PHP | **8.2** (8.2.12 local) |
| Database | **MySQL 8** |
| Auth scaffolding | `laravel/ui` → `php artisan ui bootstrap --auth` (**NOT** Breeze/Jetstream) |
| Authorization | **spatie/laravel-permission** (roles + granular permissions) |
| API auth | **Laravel Sanctum** |
| PDF | **barryvdh/laravel-dompdf** (salary slips) |
| Frontend | Basic **Bootstrap**, Vite + npm asset build |
| Queue | `QUEUE_CONNECTION=database` (+ `jobs` table) |
| Mail | `MAIL_MAILER=log` |

> Target line is **Laravel 12.x** (`composer create-project "laravel/laravel:^12.0"`). The exact
> patch version installed is recorded here once Step 1 runs: **Laravel 12.62.0**.
>
> Note: local DB server is **MariaDB 10.4.32** (XAMPP), driven via Laravel's `mysql` driver
> (wire-compatible with MySQL 8). Documented in the README.

**Ask before adding any dependency not listed above.**

## 3. Roles & access

- `super_admin` — seeded **manually** (never registerable). Manage HR managers + employees, view
  company reports, **archive employees**.
- `hr_manager` — manage employees (incl. archive/restore), approve/reject leave, process payroll,
  generate slips, reports.
- `employee` — mark attendance, apply for leave, view attendance history, view/download salary slips.

Public self-registration is **disabled/gated** — nobody self-assigns salary/department. HR
onboarding is the canonical employee-create path.

## 4. Architecture rules (NON-NEGOTIABLE)

- **Identity/profile split.** `users` = login identity. `employees` = employment profile with a
  one-to-one `user_id`. HR/Super Admin are users **without** an employee profile.
  **Archive (soft delete) acts on the employee profile, NEVER the login.**
- **Backed PHP enums in plain string columns** (no DB ENUM columns), cast in models:
  `UserRole`, `EmploymentType`, `AttendanceStatus`, `LeaveType`, `LeaveStatus`, `PayrollStatus`.
- **HR onboarding** creates user + employee profile in **one DB transaction**.
- **RBAC = spatie/laravel-permission** is the single source of truth for authorization.
  - There is **no `users.role` column**. The `UserRole` enum (`super_admin`, `hr_manager`,
    `employee`) is the canonical list of role *names*; the `Permission` enum is the canonical
    list of granular permissions. Both are seeded into spatie by `RolePermissionSeeder`.
  - Roles → permissions: **super_admin** = all; **hr_manager** = manage employees, archive
    employees, approve/reject leave, process payroll, generate slips, view reports;
    **employee** = mark attendance, apply leave, view own data.
    (Archive was originally super-admin-only; widened to HR by decision in Step 5.)
  - Permissions/roles use the **`web` guard** (also covers Sanctum API — the model's default guard).
  - **All authorization is permission-based** via Policies/Gates: `@can('permission')` in views,
    `$this->authorize(...)` in controllers, and route middleware `permission:` / `role:`
    (spatie aliases registered in `bootstrap/app.php`). **No inline role-string comparisons.**
    `User::isSuperAdmin()/isHrManager()/isStaff()` exist for UX only and resolve via spatie.
  - Apply the **same authorization to web AND API** routes.
- **Thin controllers.** Business logic lives in **Service/Action** classes.
- **All validation in Form Request** classes. **All API output through API Resources.**
- **Polymorphic `audit_logs`** (auditable morph, `old_values` json, `new_values` json, `user_id`,
  timestamp), written by **Eloquent Observers** for: employee updates, salary changes,
  leave-status changes. The payroll queue job also writes an activity entry.
  Provide an **explicit acting-user mechanism** (a context holder set in middleware/CLI), because
  `auth()->id()` is null in CLI/queue/seeders — `updated_by` must always be correct.
- **Auto employee code `EMP-0001`** via the Employee model `creating` event, computing the next id
  with `withTrashed()` so archived codes are **never reused**.
- **Config-driven business rules** in `config/payroll.php`: standard hours, late-grace minutes,
  overtime rate, tax %, payable working days, slip disk/path. **No magic numbers in services.**
- **Money** = `decimal:2` casts, **no float arithmetic**; currency symbol applied **only** at the
  Resource/Blade layer.

## 5. Payroll formula

```
Net Salary = Basic
           + House Allowance + Travel Allowance
           + Overtime Amount
           − Unpaid-Leave Deduction
           − Tax Amount
           − Other Deductions
```

Fields tracked: Basic, House Allowance, Travel Allowance, Overtime Amount, Tax Amount,
Other Deductions, Net Salary.

## 6. Domain details

**Employee:** Employee Code (auto), Full Name, Email, Phone, Date of Joining, Department,
Designation, Employment Type, Basic Salary, Status (Active/Inactive).

**Attendance:** Clock In / Clock Out → auto Total Working Hours, Late Entries, Overtime Hours.
Status: Present / Absent / Half Day / Leave.

**Leave:** Types Casual / Sick / Paid / Unpaid. Fields: Leave Type, Start Date, End Date, Reason.
HR approves/rejects.

## 7. Edge cases to ENFORCE

- **Attendance:** unique(`employee_id`, `date`); reject duplicate/second clock-in while a record is
  open; a **nightly scheduled command** closes dangling open records (→ Half Day/Absent).
  `app.timezone` is pinned.
- **Leave:** reject overlapping pending/approved leaves per employee (FormRequest **and** query
  guard); on approval, write Leave-status attendance rows across the span. Payroll reads
  **approved leaves** as the source of truth for leave days.
- **Payroll:** unique(`employee_id`, `year`, `month`); **idempotent** — re-running a completed
  period is a no-op unless forced; a forced run voids/supersedes the prior slip. **Snapshot** basic
  salary + allowances + attendance summary at generation; **never recompute** when re-downloading
  old slips. Wrap in a transaction; dispatch the job with `->afterCommit()`.
- **Queue job:** set `tries`/`backoff`; idempotent (skip if slip exists); generate PDF → persist
  path → then email; `failed()` sets `PayrollStatus::Failed`.
- **Reports:** **whitelist sortable columns** (never raw `orderBy` from request input); eager-load
  to avoid N+1; search/filter via **Eloquent scopes**.

## 8. Infra checklist (Step 1)

`QUEUE_CONNECTION=database` (+ jobs table), `MAIL_MAILER=log`, `storage:link`, Sanctum installed,
configured slip storage disk, `app.timezone` set.

## 9. Build order (PAUSE for sign-off after EACH step)

1. Project setup + Bootstrap auth (`laravel/ui`) + infra checklist.
2. Migrations, models, relationships (`users`, `employees`, `departments`, `designations`,
   `attendance`, `leaves`, `payrolls`, `salary_slips`, `audit_logs`).
3. Seeders: Super Admin (manual), departments, designations, sample HR + employees.
4. RBAC: spatie roles + permissions, Policies/Gates, middleware (web + API).
5. Employee module: CRUD, auto-code, soft-delete archive/restore.
6. Attendance: clock in/out + auto hours/late/overtime + status; nightly close command.
7. Leave: apply (overlap-guarded) + HR approve/reject + attendance write-through.
8. Payroll: Service + queued job + dompdf slip + email + activity log; downloadable history.
9. Dashboards: Employee + HR with Today/Week/Month/Year/Custom filters.
10. Reports: Attendance, Payroll, Department-wise, Leave — search/sort/pagination.
11. Audit log: wire Observers across employee/salary/leave; verify entries.
12. REST APIs (login, employees, attendance GET/POST, leave-request, payroll) — Sanctum +
    Resources; produce a Postman collection.
13. README (DB structure, relationships, payroll logic, queue, API usage) + MySQL dump.

**Do not scaffold future steps early.**

### Tiering
Keep a **Tier-1 slice always runnable** (auth+RBAC, employee CRUD, attendance, leave,
payroll+PDF+queue, the 6 APIs, README+dump) before polishing **Tier-2** (all reports, custom
dashboard ranges, extra tests).

## 10. REST API surface

`POST /api/login`, `GET /api/employees`, `GET /api/attendance`, `POST /api/attendance`,
`POST /api/leave-request`, `GET /api/payroll`. Sanctum-protected (except login); API Resource
responses; same Policies as web.

## 11. Definition of Done (every step)

- `php artisan migrate:fresh --seed` runs clean.
- ≥1 feature test for the step's core behavior; `php artisan test` is green.
  Priority tests: **payroll formula, payroll idempotency, RBAC denial, leave-overlap rejection,
  double clock-in rejection.**
- One **conventional commit** (e.g. `feat(payroll): queued slip generation`).
- Print a short list of files added/changed, then **PAUSE** and wait for approval before the
  next step.
