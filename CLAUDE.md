# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Operating Rules (read every session)

1. **Always read first** — Read this `CLAUDE.md` and `project_specs.md` before starting any task.
2. **Challenge the direction** — If the requested approach isn't the most optimized path to the user's actual goal, say so and propose a better alternative before implementing.
3. **9/10 quality gate** — Work must pass a code review at 9/10 or higher before it is considered done. Run `/code-review` (or self-review against it) and fix findings until the bar is met.
4. **Test before you respond — Playwright is the primary verification tool.** Every UI, route, or feature change MUST be verified end-to-end with Playwright in **headed (non-headless)** mode before it is reported as working — run `npm run test:e2e` (headed by default; the config auto-starts `php artisan serve` on port 8001 and reuses a running one). Config: `playwright.config.js`; specs in `tests/e2e/`. Headless/CI run: `npm run test:e2e:ci`. Playwright also covers HTTP-level behavior (auth, authorization/403s, redirects, validation) via `page.request.get()`/`post()`, so use it for those too. **Pest (`composer test`) is kept only for pure backend logic that has no HTTP/UI surface** — e.g. service computations (`PayrollComputationService`), model methods, enums. Do not run Pest and Playwright concurrently: they contend on the shared MySQL dev DB (causes flaky auth). If a change touches both a UI/route and backend-only logic, run Playwright first, then `composer test`.
5. **Reduce context** — Actively minimize context-window usage: delegate broad searches to subagents, read only the file ranges you need, and prefer targeted tools (Grep/Glob) over dumping whole trees.
6. **Suggest system upgrades** — Proactively surface worthwhile tooling, dependency, or architecture upgrades when you spot them.
7. **Keep docs current** — After any major correction, modification, or new feature/module, update the relevant subagent skills, `project_specs.md`, and/or this `CLAUDE.md` so they never drift from reality.
8. **Delegate through the orchestrator** — For any non-trivial task, invoke the `orchestrator` agent and let it delegate to the appropriate subagents (custom or built-in). See **Subagents** below. Only handle trivial one-off changes or plain questions directly.

## Subagents

**Default workflow: always route work through the `orchestrator` agent.** For any non-trivial task, invoke `orchestrator` first and let it decompose the request and delegate to the right subagents in dependency order — pick whichever fits best, whether a custom project subagent in `.claude/agents/` or a built-in Claude Code agent (e.g. `Explore`, `general-purpose`, `Plan`). Only skip the orchestrator for truly trivial, single-file changes or plain questions where delegation adds no value; when in doubt, use it.

Specialized subagents live in `.claude/agents/` and are invokable by name via the Task tool. Each owns one layer and stays in its lane. The **orchestrator** decomposes multi-layer feature requests and delegates in dependency order.

| Agent | Owns | Model |
|-------|------|-------|
| `orchestrator` | Task decomposition & delegation | opus |
| `ui-ux` | Blade views + `resources/css/` partials | opus |
| `controller` | Controllers / CRUD / form handling | opus |
| `service` | Business logic in `app/Services/` | opus |
| `refactor` | Code-quality / performance cleanups | opus |
| `model` | Eloquent models, relations, casts | sonnet |
| `migration` | DB migrations | sonnet |
| `routing` | `routes/web.php`, `routes/api.php` | sonnet |
| `validation` | Validation rules / Form Requests | sonnet |
| `auth` | Policies, gates, middleware, Breeze | sonnet |
| `api` | API Resources + API controllers | sonnet |
| `testing` | Playwright e2e (primary) + Pest (backend-only logic) | sonnet |

> Model values use Claude Code aliases (`opus`, `sonnet`) which resolve to the current best version. "Sonnet 4.6" / "Opus 4.6" are **not** valid IDs — use the alias, or a full ID like `claude-opus-4-8`. The legacy Copilot definitions in `.github/agents/` are kept for GitHub Copilot; `.claude/agents/` is the source of truth for Claude Code.

**Dependency order for a new feature:** migration → model → service (if needed) → controller → validation (inline) → routing → ui-ux → testing.

## Commands

```bash
composer setup     # First-time: install deps, copy .env, key:generate, migrate, npm install, build
composer dev       # Run all dev servers concurrently (serve :8000, queue, pail logs, vite)
composer test      # Clear config, then run the Pest suite
php artisan test tests/Feature/EmployeeLoanTest.php   # Single test file
php artisan test --filter="can store new record"       # Single test by name
./vendor/bin/pint  # Format PHP (Laravel Pint)
npm run dev        # Vite dev server only
npm run build      # Production asset build
```

Note: `composer dev` starts a second `php artisan serve` on the default port (8000); `composer setup`'s dev script also references `--port=8001`.

## Architecture

Laravel 12 HRIS for FortiTech. Auth is Laravel Breeze (Blade + Tailwind). Frontend is server-rendered Blade + Alpine.js + Tailwind, bundled by Vite. DB is **MySQL** for dev/prod; the connection default engine is **InnoDB** (`config/database.php`) — required for real foreign keys and transactions (the MySQL server default here was MyISAM, which silently ignores both). Only the Pest suite runs on in-memory SQLite (`phpunit.xml`).

### Domain model
- **User** — auth/identity (`firstName`, `lastName`, `middleName`, `email`); `hasOne(Employee, 'userID')`.
- **Employee** — HR record, PK `employeeID`, linked 1:1 to User via `userID` and to a `WorkSchedule` via `workScheduleID`. Hub of the domain: `hasMany` AttendanceRecord, LeaveBalance, LeaveRequest, PayrollRecord, EmployeeLoan.
- **WorkSchedule** — shift definitions (start/end time, working days, break, `isDefault`); overnight shifts handled when endTime ≤ startTime.
- **AttendanceRecord** — daily time records (FK `employee_id` → `employees.employeeID`); computes hours worked and overtime relative to the assigned shift.
- **Leave** — LeaveType, LeaveBalance, LeaveRequest (approve/reject/cancel workflow).
- **Payroll** — PayrollPeriod (process/complete workflow) → PayrollRecord + PayrollDeduction; DeductionType and EmployeeLoan feed deductions. Computation lives in `app/Services/PayrollComputationService.php`.
- **Holiday** — holiday calendar affecting attendance/payroll.

### Cross-cutting conventions (critical — enforced everywhere)

**Naming** (mixed by design — do not "normalize"):
| Context | Convention | Examples |
|---------|------------|----------|
| Primary keys | camelCase + `ID` | `employeeID` (custom), `id` (default) |
| Foreign keys | camelCase + `ID` | `userID`, `workScheduleID` |
| System/audit fields | **PascalCase** | `CreatedDateTime`, `CreatedByID`, `LastModifiedDateTime`, `LastModifiedByID` |
| Other columns | camelCase | `dateOfBirth`, `basicMonthlySalary`, `phoneNbr` |
| Tables | snake_case plural | `work_schedules`, `attendance_records` |

**Audit fields** — models use the `HasSystemFields` trait (`app/Traits/HasSystemFields.php`), which auto-fills `CreatedDateTime`/`CreatedByID` on create and `LastModifiedDateTime`/`LastModifiedByID` on update from `Auth`, and exposes `createdBy()`/`lastModifiedBy()` relations. Migrations add these columns via `MigrationHelper::addSystemFields($table)` (`app/Support/MigrationHelper.php`) — always call it last, after `$table->timestamps()`.

**Enums** — all categorical/dropdown values are PHP string-backed enums in `app/Enums/` (Department, Position, Gender, MaritalStatus, EmploymentStatus, EmploymentType, LeaveStatus, HolidayType, LoanType, PayrollPeriodStatus/Type, HalfDayPeriod). Cast them in the model (`'department' => Department::class`), pass `Enum::cases()` to views, validate with `Rule::in(array_column(Enum::cases(), 'value'))`, and use them directly in factories via `fake()->randomElement(Enum::cases())`.

**Controllers** — thin, with **inline validation** in `store`/`update` (not Form Request classes). Wrap multi-model writes (e.g. User + Employee) in `DB::transaction()`. Paginate lists (default 10). Push heavy computation into services or model methods.

**Views/CSS** — the UI convention is **semantic CSS classes only, no inline Tailwind utilities in Blade**. Classes are defined with `@apply` in `resources/css/` partials (`components/`, `layouts/`, `modules/`) and each partial is `@import`-ed in `resources/css/app.css`. Reuse existing classes before adding new ones. (Note: several existing Blade files predate this rule and still contain utility classes — bring them into compliance opportunistically, don't mass-refactor.)

**Routing** — feature routes live inside one `Route::middleware('auth')->group()` in `routes/web.php`. Custom action routes (e.g. `payroll.process`, `leave-requests.approve`, `work-schedules.set-default`) are declared **before** their `Route::resource()` to avoid parameter collisions. Auth routes are in `routes/auth.php`.

### Testing
**Playwright is the primary verification tool (see Operating Rule 4).** Verify every UI/route/feature change with headed Playwright e2e (`npm run test:e2e`; specs in `tests/e2e/`), including auth/authorization/validation via `page.request`. **Pest is retained only for pure backend logic with no HTTP/UI surface** (service computations, model methods, enums).

Pest (not raw PHPUnit): everything under `tests/Feature/` gets `RefreshDatabase` automatically via `tests/Pest.php` and runs on in-memory SQLite (`phpunit.xml`). Use factories, `actingAs($user)`, and cover happy path + validation errors + unauthenticated redirect. Do not run Pest and Playwright concurrently — they contend on the shared MySQL dev DB.

## Layout of note
- `app/Enums/`, `app/Traits/HasSystemFields.php`, `app/Support/MigrationHelper.php`, `app/Services/`
- `resources/css/{components,layouts,modules}/`, `resources/views/` (one folder per module)
- `database/migrations/`, `database/factories/`
