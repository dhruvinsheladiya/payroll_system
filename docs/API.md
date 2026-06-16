# REST API

Sanctum-token REST API for the Employee Payroll & Attendance Management System.
Authorization mirrors the web layer exactly — the **same spatie permissions and
Policies** apply to API routes.

> This document covers the API surface implemented so far (Step 12). The full
> project README (Step 13) supersedes/links this once written.

## Conventions

- **Base path:** all endpoints are under `/api`.
- **Always send `Accept: application/json`.** This guarantees auth and validation
  failures render as JSON (401/403/422) instead of a web redirect.
- **Auth:** Sanctum bearer tokens — `Authorization: Bearer <token>`.
- **Response envelope** (consistent across every endpoint):

  Success:
  ```json
  { "success": true, "message": "…", "data": … }
  ```
  Error:
  ```json
  { "success": false, "message": "…", "errors": { "field": ["…"] } }
  ```
  `errors` is present only on `422` validation failures.

- **Pagination:** list endpoints return a wrapped resource collection, so the
  top level also carries Laravel's `links` and `meta` (`current_page`,
  `per_page`, `total`, …) alongside `data`.

### Status codes

| Code | Meaning |
|------|---------|
| 200  | OK |
| 401  | Unauthenticated (missing/invalid token, bad login credentials) |
| 403  | Authenticated but lacking the required permission |
| 422  | Validation failed (`errors` bag included) |
| 501  | Endpoint stubbed — pending its core module |

## Endpoints

### `POST /api/login` — public

Validates credentials and issues a Sanctum token.

Request:
```json
{ "email": "hr.riya@payroll.test", "password": "password", "device_name": "postman" }
```
`device_name` is optional (defaults to `api`) and labels the issued token.

`200` response:
```json
{
  "success": true,
  "message": "Authenticated.",
  "data": {
    "token": "1|xxxxxxxx…",
    "token_type": "Bearer",
    "user": { "id": 2, "name": "Riya Shah", "email": "hr.riya@payroll.test", "roles": ["hr_manager"] }
  }
}
```

- `422` if `email`/`password` are missing or malformed.
- `401` (`Invalid credentials.`) for an unknown email **or** wrong password — one
  generic message so the endpoint does not reveal which emails exist.

### `GET /api/employees` — `auth:sanctum` + permission `manage employees`

Paginated list of active employees, wrapped in `EmployeeResource`. Requires the
`manage employees` permission (HR Manager / Super Admin); an `employee`-role token
receives `403`.

Query params: `search` (code / name / email), `department` (id), `per_page`
(default `15`).

`200` response (truncated):
```json
{
  "data": [
    {
      "id": 1,
      "employee_code": "EMP-0001",
      "name": "Rahul Mehta",
      "email": "rahul.mehta@payroll.test",
      "phone": "+91 90000000…",
      "date_of_joining": "2025-01-01",
      "employment_type": "full_time",
      "basic_salary": "40000.00",
      "is_active": true,
      "department": { "id": 1, "name": "Engineering", "code": "ENG" },
      "designation": { "id": 1, "title": "Software Engineer" }
    }
  ],
  "links": { "first": "…", "last": "…", "prev": null, "next": "…" },
  "meta": { "current_page": 1, "per_page": 15, "total": 20 },
  "success": true,
  "message": "Employees retrieved."
}
```

### `GET /api/attendance` — `auth:sanctum` + permission `view own data` OR `view reports`

Paginated attendance records, wrapped in `AttendanceResource`.

- An **employee** sees only their own records.
- **Staff** (`view reports` — HR Manager / Super Admin) see every employee's
  records, each with a nested `employee` block, and may narrow to one person
  with `employee_id`.

Query params: `from`, `to` (inclusive `YYYY-MM-DD` date range), `employee_id`
(staff only), `per_page` (default `15`).

`200` response (staff view, truncated):
```json
{
  "data": [
    {
      "id": 12,
      "date": "2026-06-12",
      "clock_in": "2026-06-12T09:05:00+00:00",
      "clock_out": "2026-06-12T18:10:00+00:00",
      "total_hours": "9.08",
      "late_minutes": 5,
      "overtime_hours": "1.08",
      "status": "present",
      "remarks": null,
      "employee": { "id": 3, "employee_code": "EMP-0003", "name": "Rahul Mehta" }
    }
  ],
  "links": { "…": "…" },
  "meta": { "current_page": 1, "per_page": 15, "total": 1 },
  "success": true,
  "message": "Attendance retrieved."
}
```

### `POST /api/attendance` — `auth:sanctum` + permission `mark attendance`

Clock in or out for the authenticated employee. The clock logic lives in the
shared `AttendanceService` (same as the web layer).

Request:
```json
{ "action": "in" }   // or "out"
```

- `201` — `data` is the resulting `AttendanceResource` (message `Clocked in.` / `Clocked out.`).
- `422` — `action` missing/invalid (validation), **or** a business-rule conflict
  surfaced from the service:
  - `You have already clocked in today.` (double clock-in)
  - `You need to clock in before clocking out.` (clock-out without clock-in)
  - `You have already clocked out today.`

  Business-rule conflicts use the bare envelope (no `errors` bag):
  ```json
  { "success": false, "message": "You have already clocked in today." }
  ```

### `POST /api/leave-request` — `auth:sanctum` + permission `apply leave`

Apply for leave. Field rules and the **overlap guard** are inherited from the web
`StoreLeaveRequest`; the submission is delegated to the shared `LeaveService`.

Request:
```json
{ "leave_type": "casual", "start_date": "2026-06-15", "end_date": "2026-06-17", "reason": "Family function" }
```
`leave_type` ∈ `casual | sick | paid | unpaid`.

- `201` — `data` is the created `LeaveResource` (status `pending`, `total_days`
  computed from the inclusive span).
- `422` — validation failure, including an overlap with an existing pending/
  approved leave (error on `start_date`):
  ```json
  {
    "success": false,
    "message": "The given data was invalid.",
    "errors": { "start_date": ["You already have a pending or approved leave overlapping these dates."] }
  }
  ```

## Stubbed endpoints (pending core modules)

Routed and Sanctum-protected so the surface is discoverable, but returns `501`
until its owning module lands. Permission middleware will be attached when it is
implemented.

| Method | Path | Pending module |
|--------|------|----------------|
| `GET`  | `/api/payroll`        | Payroll (Step 8) |

## Postman

`postman/` contains a ready-to-run collection and environment:

1. Import `postman/payroll-api.postman_collection.json` and
   `postman/payroll-api.postman_environment.json`.
2. Select the **Payroll API (Local)** environment; adjust `base_url` if you are
   not serving on `http://localhost:8000`.
3. Run **Auth → Login** — its test script saves the returned token into the
   `{{token}}` environment variable.
4. Run **Employees → List Employees** — it uses the saved token automatically
   (collection-level bearer auth).
