# Assembly Daily Report (Mobile-First Digital Form)

## Overview
Digital replacement for the 5-sheet Google Sheets / Excel Assembly Daily Production Report (`DI-F-P/PR/07/ASSY-018` and `ASSY-013`). Designed for mobile phones (single-column cards) and tablets (2-column split view).

## Configuration & Master Data
- **Lines & Shifts (`config/assembly.php`)**:
  - 14 configured lines (`A`–`L`, `BUFF`, `PCK_BUFF`).
  - 3 shifts per day (`Shift 1`: 07:30–15:30, `Shift 2`: 15:30–23:30, `Shift 3`: 23:30–07:30).
  - 5M downtime categories, 4 manpower stations, and 23 Job Setup checklist items.
- **Part Master**: Reuses `App\Models\MasterListItem`.
- **BOM / Ten-by-Ten**: Reuses `App\Models\MasterBom::getFlattenedSummary()`.
- **Defect Catalog**: Reuses `App\Models\SecondProcessDefectCatalog`.
- **Operators**: Dedicated `assembly_line_operators` table (`App\Models\AssemblyLineOperator`) seeded cleanly from `AssemblyLineOperatorSeeder` (76 unique operators).

## Database Tables
1. `assembly_production_plans` — Daily production plan header (`DRAFT` / `RELEASED`), 1 per calendar date.
2. `assembly_production_plan_items` — Line/shift planned items (`pic_operator_id`, `part_no`, `plan_qty`, `target_per_hour`, `mp_plan`).
3. `assembly_line_operators` — Dedicated operator / editor / QC roster.
2. `assembly_daily_reports` — Unique per `(report_date, line_code, shift)` with `draft` → `submitted` → `approved` lifecycle.
3. `assembly_report_jobs` — Replaces `Laporan 1` rows and `Laporan 2` headers.
4. `assembly_job_hourly_outputs` — Per-hour output (`hour_no` 1–14) with computed cumulative `acc_qty`.
5. `assembly_job_manpower` — Operator assignments by station (`input`, `melting_screw`, `packing`, `other`).
6. `assembly_job_downtimes` — 5M downtime entries in minutes.
7. `assembly_job_ng_details` — NG defect logs against FG or sub-component `part_no`.
8. `assembly_job_materials` — Ten-by-Ten material traceability (`lot_number` stored strictly as `VARCHAR(120)` to prevent scientific-notation corruption).
9. `assembly_job_setup_checks` — 23-item Job Setup checklist (`ok` / `ng` / `na`).

## Routes
- `GET /assembly/production-plans` (`assembly.plans.index`) — Livewire 3 `ProductionPlanManager` (Floor 1 & Floor 2, non-destructive `Generate ke Line`).
- `GET /assembly/daily-reports` (`assembly.reports.index`) — Daily 14-line overview & KPI strip.
- `GET /assembly/daily-reports/open` (`assembly.reports.launcher`) — Mobile launcher (Date, Shift 1–3, Line).
- `POST /assembly/daily-reports/open` (`assembly.reports.open`) — Idempotent `firstOrCreate` for Date+Line+Shift.
- `GET /assembly/daily-reports/{report}` (`assembly.reports.edit`) — Livewire 3 `DailyReportForm`.
- `GET /assembly/daily-reports/{report}/print` (`assembly.reports.print`) — ISO print view.
- `GET /assembly/operators` (`assembly.operators.index`) — Livewire 3 `OperatorManager`.

## Permissions
- `assembly.plans.manage`
- `assembly.reports.view`
- `assembly.reports.create`
- `assembly.reports.submit`
- `assembly.reports.approve`
- `assembly.operators.manage`

## Services
- `App\Services\AssemblyReportCalculator` — Overnight-safe run minutes, hourly accumulation, job totals/NG %, material balance, BOM-to-Ten-by-Ten mapping.
- `App\Services\AssemblyReportValidator` — Hard blocks (`editor_id`, `qc_id`, min 1 job, `ng <= output`) and soft warnings (`plan_qty`, `materials`, `setupChecks`).
