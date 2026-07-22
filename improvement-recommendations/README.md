# HRIS Improvement Recommendations

A prioritized, actionable checklist of improvements for the FortiTech HRIS,
based on a full scan of the codebase (modules/controllers, UI/UX/views, and
business-logic/services layers).

**Legend:** 🔴 Critical · 🟠 High · 🟡 Medium · Priority is worst-first.

---

## 🔴 Critical — fix before real payroll / multi-user rollout

### 1. Role-Based Access Control (RBAC)
Currently every authenticated user can process payroll, approve leave, edit loans,
allocate balances, and delete employees. Only one `auth` middleware exists.

- [ ] Add a role concept to `User` (e.g. `role` enum: Admin / HR / Employee, or a roles/permissions package)
- [ ] Create policies/gates in `app/Policies/` for Payroll, Leave, Employee, Loan, Holiday, LeaveBalance
- [ ] Gate admin/HR routes in `routes/web.php` (`can:` middleware or route groups)
- [ ] Block self-approval on leave requests (an employee approving their own request)
- [ ] Make the sidebar role-aware — hide admin items (Manage Balances, Leave Types, Payroll Periods, Settings) from non-admins
- [ ] Restrict public self-registration or auto-provision employee records appropriately

### 2. Payroll computation correctness (DOLE compliance)
`app/Services/PayrollComputationService.php` — confirm intended rates before changing.

- [ ] Fix overtime pay — currently `× 0.25`; DOLE regular OT is **125% (1.25×)**; base OT hour is effectively unpaid
- [ ] Fix regular-holiday-worked pay (should be 200% of daily rate, not +100% premium only)
- [ ] Fix special-non-working-day-worked pay (should be 130%, not +30% premium only)
- [ ] Grant **unworked regular-holiday pay** (100% of daily rate, owed even when not worked)
- [ ] Add rest-day, OT-on-holiday, holiday-on-rest-day premium combinations (DOLE ~8 multipliers)
- [ ] Validate statutory bracket tables (SSS/PhilHealth/Pag-IBIG/BIR) are current

### 3. 13th-month pay
- [ ] Implement 13th-month pay computation (mandatory in PH; currently absent)

### 4. Safe / idempotent payroll processing
`app/Http/Controllers/PayrollPeriodController.php`

- [ ] Guard against double-processing a payroll period (loan balances currently decrement each run)
- [ ] Reverse loan balance changes when a period is deleted/rolled back
- [ ] Make loan deduction tied to `endDate` and non-corrupting when re-run

---

## 🟠 High — core features that are weak or half-built

### 5. Real dashboard
`resources/views/dashboard.blade.php` is static (hardcoded zeros, dead `href="#"` links, no controller).

- [ ] Create `DashboardController` with real queries
- [ ] KPI cards: total/active employees, on-leave today, pending leave approvals, upcoming payroll
- [ ] Wire up Quick Action links (Add Employee, Record Attendance, Process Payroll, Reports)
- [ ] Add a real "Recent Activity" feed
- [ ] Role-specific dashboard content (HR vs employee)
- [ ] Optional: charts (headcount by dept, attendance trend, leave utilization)

### 6. Exports & reports (currently none exist)
- [ ] PDF payslip download (currently browser-view only) — add a PDF package (e.g. dompdf)
- [ ] Payroll register export (Excel/CSV)
- [ ] BIR alphalist / 2316 support
- [ ] SSS / PhilHealth / Pag-IBIG remittance report exports
- [ ] Attendance summary & tardiness reports
- [ ] Leave utilization report
- [ ] Employee master list export

### 7. Leave management depth
`LeaveRequestController.php`, `LeaveBalanceController.php`, `LeaveType`

- [ ] Leave accrual engine (monthly/periodic accrual, pro-rating for new hires) via scheduled command
- [ ] Carry-over / forfeiture logic between years (+ PH SIL cash conversion)
- [ ] Approval hierarchy (manager → HR chain, `approverID` routing)
- [ ] Enforce `requiresDocument` — file upload for medical certificates
- [ ] Allow cancellation/reversal of approved future leave (and clean up auto-created attendance rows)
- [ ] Fix auto-created leave attendance to respect the employee's `workingDays` schedule and holidays (not hardcoded Mon–Fri)

### 8. Attendance correction & import
`AttendanceRecordController.php`

- [ ] HR manual entry/edit endpoint for missed or wrong punches
- [ ] Biometric / CSV / Excel import of attendance
- [ ] Grace period, tardiness/absence thresholds, half-day auto-detection
- [ ] Support multiple remark states (e.g. late + undertime on the same record)

### 9. Loan amortization engine
`EmployeeLoan.php`, `EmployeeLoanController.php`

- [ ] Derive amortization from principal + interest rate + term
- [ ] Per-installment amortization schedule with due dates
- [ ] Prevent `remainingBalance` corruption when `loanAmount` is edited mid-repayment
- [ ] Overpayment / adjustment / skip-a-cutoff / restructuring handling

---

## 🟡 Medium — usability & experience polish

### 10. Navigation & UI consistency
- [ ] Fix dead nav links (Overtime, Reports, Settings all `href="#"`)
- [ ] Replace native `confirm()` on destructive actions with the existing `<x-modal>` component (~11 files)
- [ ] Wire up the orphaned `resources/css/modules/responsive-table.css` for mobile-friendly tables
- [ ] Normalize header on `employees/index.blade.php` to the shared `header-title` class

### 11. Forms & feedback
- [ ] Add loading/disabled states on submit buttons (prevent double-submit — critical for "Process Payroll")
- [ ] Client-side validation feedback (inline, as-you-type; password match)
- [ ] `min`/`max` date constraints on leave date pickers
- [ ] Consider a step/wizard for the long employee create form

### 12. Accessibility
- [ ] Add `aria-label` to icon-only buttons (notifications bell, header "+", sidebar pin)
- [ ] Broaden ARIA roles/states across interactive components

### 13. Notifications (currently only Breeze auth mail)
- [ ] Leave approval/rejection notifications to employees
- [ ] Payslip-ready notification
- [ ] Reminders (contract expiry, birthdays, pending approvals)

### 14. Data safety
- [ ] Consider soft deletes for employees/users, loans, holidays (currently hard deletes)

---

## Recommended sequence

1. RBAC (#1) — unblocks safe multi-user use
2. Payroll math + 13th-month + idempotent processing (#2, #3, #4) — correctness/compliance
3. Real dashboard (#5) — biggest visible UX jump for least effort
4. PDF payslips + core reports (#6) — most-requested HRIS capability
5. Leave accrual + approval hierarchy (#7) and attendance correction/import (#8)
6. Polish pass (#10–#14)

---

*Generated from a full codebase scan. See individual controller/service file references
inline above. Confirm intended DOLE pay multipliers before changing payroll math.*
