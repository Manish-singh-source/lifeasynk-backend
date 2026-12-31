# LifeSync backend: folder structure

Laravel 13 REST API on PHP 8.3 or later. The layout follows the headquater project: controllers and models sit flat in their folders, shared logic goes in `app/Services`, and small global functions go in `app/Helpers`.

## Folders

| Folder | What goes in it |
| --- | --- |
| `app/Helpers` | Global helper functions. Add each file to `autoload.files` in `composer.json` |
| `app/Http/Controllers` | One controller per module. Staff controllers start with `Admin` |
| `app/Http/Requests` | Validation classes |
| `app/Http/Resources` | JSON shape of API responses |
| `app/Http/Middleware` | Staff role, plan limit and account status checks |
| `app/Models` | Eloquent models |
| `app/Services` | Calculations and rules used by more than one place |
| `app/Jobs` | Queued work |
| `app/Notifications` | Email and push messages |
| `database/migrations` | Table definitions |
| `database/seeders`, `database/data` | Starting data and the files it is read from |
| `lang/en` | All user-facing text (Hindi is added in release 2) |
| `routes/api.php` | All API routes, served under `/api/v1` |
| `tests/Feature`, `tests/Unit` | Endpoint tests and calculation tests |
| `docs` | Project documentation |

`app/Http/Resources`, `app/Jobs` and `app/Notifications` are additions to the headquater layout, needed because this project is an API with background work.

## Planned files for release 1

These are created when each module is built, one module at a time. To-do goes first.

| Module | Controller | Models | Services |
| --- | --- | --- | --- |
| Sign-up and login | `AuthController` | `User`, `Device`, `Consent` | |
| 15 Daily To-Do List | `TaskController` | `Task` | |
| 29 Meeting Management | `MeetingController` | `Meeting`, `MeetingAttendee` | |
| 21 Reminders, 26 Notifications Center | `ReminderController` | `Reminder` | `ReminderService` |
| 02 Medicine Reminder | `MedicineController` | `Medicine`, `MedicineLog` | `MedicineStockService` |
| 12 Monthly Payments | `BillController` | `Bill` | `BillService` |
| 13 EMI and Loans | `LoanController` | `Loan`, `LoanPayment` | `LoanScheduleService` |
| 01 Dashboard | `DashboardController` | | `DashboardService` |
| 17 Calendar | `CalendarController` | | `CalendarService` |
| 27 Profile and Settings | `ProfileController` | `User`, `Device` | |
| 28 Backup and Sync | `SyncController` | | `SyncService` |
| 33 App Lock and Vault | Mostly on the phone | | |
| Plan and limits | `PlanController` | `Plan`, `PlanLimit`, `AccountPlan` | `PlanLimitService` |
| Admin panel | `AdminAuthController`, `AdminUserController`, `AdminStaffController`, `AdminOverviewController`, `AdminSystemController`, `AdminAuditLogController` | `Admin`, `AuditLog` | `AuditLogService` |

## Rules for every user-owned table

From the PRD data model: `id` is a UUID made on the device, plus `user_id`, `version`, `created_at`, `updated_at` and `deleted_at`. Every query is limited to the signed-in user. Money is stored as whole paise, and times in UTC.

## Running locally

XAMPP's PHP is 8.2, so use the PHP 8.4 in `C:\xampp\php84`:

1. Start MySQL in the XAMPP control panel and create a database named `lifesync`.
2. `C:\xampp\php84\php.exe artisan migrate`
3. `C:\xampp\php84\php.exe artisan serve`
