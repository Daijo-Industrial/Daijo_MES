# Daijo MES: Quality Inspections & Gates

## 1. First Piece Inspection (`FirstPieceInspection`)
- Quality gate conducted at the start of a production run.
- Acts as a required approval gate before Second Process PQC signoff.
- Tracks initial setup accuracy, dimensions, appearance, and inspector signoffs.

## 2. In-Process Quality Control (`IpqcInspection` & Plastic Injection `InspectionReport`)
- Second Process IPQC (`IpqcInspection`) records defect rates, sample inspection rounds, and judgements for secondary operations.
- Plastic Injection IPQC (`InspectionReport`) captures 4-step shift inspections (`DetailInspectionReport` periods 1–4, `FirstInspection`, `InspectionDimension`, `SecondInspection`, `InspectionSampling`, `InspectionPackaging`, `InspectionJudgement`, `InspectionProblem`, and `InspectionQuantity`) with `draft` and `submitted` states.
- **Production Cycle Time**: Optional `production_cycle_time` (seconds) is recorded on both `InspectionReport` (standard cycle time in `StepHeader`, auto-filled from `DailyItemCode.temporal_cycle_time`, `MasterListItem.cycle_time`, or `sapInventoryFg.cycle_time * 60` when available) and `FirstInspection` (per-period actual cycle time in `StepFirst`, pre-filled from the report header on new periods), displayed in Final Review, Report Detail, and the Daily Report matrix/CSV (`Std Cycle Time (s)` and `Avg Actual Cycle Time (s)`).
- **IPQC Daily Report (`/inspection-reports/daily-report`)**: Single-date-scoped daily cockpit (`InspectionDailyReport` + `InspectionDailyReportService`) featuring a Flatpickr smart date selector restricted to distinct available production dates, `config('mes.shifts')`-driven shift comparisons and windows (rolling Shift 3 overnight `[D 23:30, D+1 07:30)` early-morning entries into production date `D`), previous-available-day deltas, gate health alerts (FPI, dimensions, sampling/packaging, drafts/missing sign-offs), problem loss-time log, print layout, and UTF-8 BOM CSV export.
- **Access Control (`ipqc-daily-report`)**: Dedicated RBAC permission under `Engineering & Quality`, granted by default to `QUALITY` (`QC` alias), `ADMIN`, and `SUPER-ADMIN`, and configurable via Access Management.

