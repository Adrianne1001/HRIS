# Project Specification — FortiTech HRIS

## 1. Overview

A Human Resource Information System (HRIS) for **FortiTech**: a single, authenticated web application for HR staff to manage the full employee lifecycle — personnel records, work schedules, attendance, leave, and payroll — from one place, replacing spreadsheet-driven and manual processes.

- **Type:** Server-rendered monolithic web app (Laravel 12, Blade + Alpine.js + Tailwind).
- **Users:** Internal HR/admin staff (management) and employees (self-service payslip/leave). All access is behind login.
- **Status:** Active development. Core HR, scheduling, attendance, leave, and payroll modules exist; access-control roles and API layer are future work.

## 2. Goals & Objectives

| # | Objective | Success looks like |
|---|-----------|--------------------|
| G1 | **Single source of truth for employee data** | Every employee has one linked User + Employee record with complete, validated HR fields. |
| G2 | **Accurate time & attendance** | Daily time records (DTR) capture time-in/out and auto-compute hours worked and overtime against each employee's shift, including overnight shifts. |
| G3 | **Configurable work schedules** | Shifts are defined once, assigned per employee, with a system default; break time and overnight handling are correct. |
| G4 | **End-to-end leave management** | Employees request leave; balances are tracked per leave type; requests move through approve / reject / cancel with balances updated. |
| G5 | **Automated payroll** | A payroll period can be processed to generate per-employee payroll records with gross/net pay, deductions (statutory + custom), loan amortization, and holiday handling; employees can view payslips. |
| G6 | **Auditability** | Every record tracks who created/modified it and when, automatically. |
| G7 | **Consistency & maintainability** | Enforced naming, enum, validation, and CSS conventions keep the codebase uniform as it grows. |

## 3. Functional Scope

### Implemented modules
- **Employee management** — CRUD, search/filter, profile photo, links User + Employee in one transaction.
- **Work schedules** — CRUD, set-default action, total-work-hours calculation.
- **Attendance / DTR** — index, calendar, show, time-in / time-out, hours & overtime computation.
- **Leave management** — leave types, leave balances (allocate/manage), leave requests (create + approve/reject/cancel).
- **Payroll** — payroll periods (process/complete), payroll records + deductions, deduction types, employee loans, holidays.
- **Payslips** — employee self-service view of their payroll records.
- **Auth & profile** — Laravel Breeze (login, register, password reset, email verification), profile edit/update/delete.

### Out of scope / future
- Role-based access control & granular permissions (policies/gates not yet defined — currently any authenticated user can reach all modules).
- Public/mobile REST API (an `api` subagent and conventions exist, but `routes/api.php` is not built out).
- Reporting/analytics dashboards beyond the basic dashboard.
- Third-party integrations (biometric devices, government e-filing, accounting export).

## 4. Domain Model (summary)

```
User (1) ──── (1) Employee ──┬── (n) AttendanceRecord
                             ├── (n) LeaveBalance / LeaveRequest ── LeaveType
                             ├── (n) PayrollRecord ── (n) PayrollDeduction ── DeductionType
                             ├── (n) EmployeeLoan
                             └── (1) WorkSchedule
Holiday, PayrollPeriod are period/calendar-level entities feeding attendance & payroll.
```

Employee is the domain hub (PK `employeeID`). See `CLAUDE.md` for field-naming and audit conventions.

## 5. Non-Functional Requirements

- **Data integrity:** DB-level foreign keys; multi-model writes wrapped in transactions; validated inputs on every write.
- **Auditability:** automatic create/modify stamping on all HR records (`HasSystemFields`).
- **Consistency:** enforced conventions for naming, enums, inline validation, and semantic-CSS-only Blade (see `CLAUDE.md`).
- **Testability:** Playwright headed e2e (`tests/e2e/`) is the primary verification for all UI/route/feature changes (incl. auth/authorization/validation via `page.request`); Pest is retained only for pure backend logic with no HTTP/UI surface (service computations, model methods, enums).
- **Quality gate:** changes must clear a 9/10 code review and be verified with headed Playwright e2e (`npm run test:e2e`) — plus `composer test` when backend-only logic changed — before being called done. Do not run Playwright and Pest concurrently (shared MySQL dev DB).

## 6. Tech Stack

PHP 8.2+ · Laravel 12 · Laravel Breeze · Pest 4 · Playwright · Laravel Pint · Tailwind CSS · Alpine.js · Vite · MySQL (dev, InnoDB) · in-memory SQLite (Pest tests) · MySQL (prod).

> DB note: the dev database is **MySQL** (not SQLite). The connection's default engine is set to **InnoDB** (`config/database.php`) — required for real foreign keys and transactions; MySQL's server default here was MyISAM, which silently ignores both. Only the Pest test suite uses in-memory SQLite (`phpunit.xml`).

## 7. Working Agreement

Development is organized around layer-specialized Claude Code subagents in `.claude/agents/` (orchestrated in dependency order: migration → model → service → controller → validation → routing → ui-ux → testing). This spec and `CLAUDE.md` are living documents — update them whenever a module, convention, or objective changes (Operating Rule 7).
