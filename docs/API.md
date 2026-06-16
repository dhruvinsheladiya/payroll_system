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

## Stubbed endpoints (pending core modules)

Routed and Sanctum-protected so the surface is discoverable, but they return
`501` until their owning modules land (Steps 6–8). Permission middleware will be
attached as each module is implemented.

| Method | Path | Pending module |
|--------|------|----------------|
| `GET`  | `/api/attendance`     | Attendance (Step 6) |
| `POST` | `/api/attendance`     | Attendance (Step 6) |
| `POST` | `/api/leave-request`  | Leave (Step 7) |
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
