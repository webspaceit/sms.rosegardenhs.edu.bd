# WSIT School Management System

A shared-hosting friendly school management system built with object-oriented PHP, MySQL, Tailwind CSS, and a lightweight flash-toast interface.

## Requirements

- PHP 8.1 or newer with PDO MySQL
- MySQL 5.7+ or MariaDB 10.4+
- Apache with `mod_rewrite` (or direct access to `public/index.php`)
- No Node.js, Composer, or build step

## Setup

1. Upload the project to your hosting account. Set the site document root to `public/` when possible.
2. Create a MySQL database and import `database/schema.sql`.
3. Copy `.env.example` to `.env` and enter your database/app credentials. (Legacy `config/database.php` and `config/app.php` files are still supported.)
4. Visit `/setup` once to create the first administrator. Remove or disable setup access after initial installation.

For a local demonstration, run `php scripts/seed-demo.php` from the project folder after configuring MySQL. It creates a demo administrator, a current academic year, five classes, and ten students. The script prints a randomly generated temporary password once; save it before closing the terminal. Do not run the demo seeder on a production database.

Tailwind is loaded from its browser CDN for zero-build deployment. For production, keep the generated class names in the markup (avoid dynamic class concatenation).

For the PHP development server, run `php -S 127.0.0.1:8000 -t public public/router.php`. The router file is required because PHP's built-in server does not read Apache `.htaccess` rules.

With WAMP, start Apache and MySQL from the WAMP tray menu and open `http://localhost/wsit-school-management-system/public/`. The app detects this subdirectory install path automatically. If your project folder has a different name, set `APP_BASE_URL` in `.env` (or `base_url` in `config/app.php`) to `/your-folder/public`.

## Implemented modules

- **Dashboard** — current academic year, active student/class/section counts, and recent student records.
- **Student register** — search by name, student ID, or roll; filter by class and status; admit, edit, and archive student records. Registration captures date of birth, birth registration number, admission date, previous school, address, student photo and a linked guardian. New admissions include a final review step. Student IDs use `STU-YEAR-NNN` format.
- **Enrollment history and promotion** — promote one active class cohort into a new academic year, assign destination rolls automatically, and retain the previous year/class/section/roll on each student detail page.
- **Student data export** — download filtered student records as spreadsheet-safe UTF-8 CSV.
- **Guardian links** — manage multiple linked guardians per student, with a primary contact, from each student's details.
- **Audit log** — administrators with settings access can review recent sign-ins and record changes at `/audit-logs`.
- **Uploads** — student photos, study materials, and exam suggestion attachments are stored under private `storage/uploads/` and served through authenticated routes. Ensure PHP can write to `storage/` on the host.
- **Automatic fees and payroll** — fee invoices can be generated from class fee structures; salary payments calculate gross, deductions and net from the teacher's effective salary structure.
- **Exam-linked report cards** — report records use an `exam_id` foreign key while preserving existing exam/year labels for compatibility.
- **Academic setup** — create academic years, switch the current year, define Classes 1–10 with shifts, and add named sections and optional room numbers.
- **Authentication foundation** — first-admin setup, sign-in/out, PDO-backed users, CSRF tokens, session regeneration, secure cookie flags, database-backed sign-in throttling, and the existing flash-toast system.
- **Security and audit trail** — sign-in attempts are limited per account and IP; protected uploads check the user's module permission or linked student/guardian/teacher record; record changes and sign-ins are logged for administrators.
- **AJAX navigation layer** — same-origin links and GET/POST forms are fetched in the background and update the page without a full reload. Browser back/forward works, server redirects and flash toasts are retained, and normal form behavior remains available if JavaScript is disabled. This is wired globally in the shared layout, so new modules inherit it automatically.
- **Grouped navigation rail** — the sidebar mirrors the structure of the full system build: eleven top level sections (Overview, Student Information, Academic, Exams & Results, Attendance, Finance, Accounts, Teacher Assignments, Facilities, Communication, Settings), each collapsible. The group containing the current page opens automatically, and the collapsed/expanded state is remembered per browser. The whole tree lives in `app/Core/Nav.php`, so adding a module means editing that one file.

### Record modules

Most modules are flat records — a table, a few fields, a list to browse — so they share one reusable engine rather than a controller and a view each:

- `app/Core/Crud.php` — the list/create/edit/delete controller: search, pagination, per-field validation, and persistence.
- `app/Models/*.php` — one file per module describing its table, columns, fields and permissions.
- `resources/views/crud/` — the shared list and form templates.

Adding a module means writing a model definition, registering six routes in `app/Core/Application.php`, and flipping the navigation entry from planned to working.

### The module set

Every entry in the navigation now leads to a working screen.

| Section | Modules |
|---------|---------|
| Overview | Dashboard, public website |
| Student Information | Student details, admission, CSV import, student houses, guardians |
| Academic | Academic setup, teachers, designations, subjects, study materials, lesson plans, class routines, weekly timetable |
| Exams & Results | Exams, schedules, report cards, tabulation sheets, merit lists, section results, fail lists, admit cards, exam attendance, exam suggestions, ID cards, certificates, online examinations, mark entry, seating chart |
| Attendance | Student attendance, batch attendance, attendance register, teacher attendance, staff attendance, leave requests |
| Finance | Fee heads, fee structures, fee collections, salary structures, salary payments |
| Accounts | Account dashboard, transactions, fee discounts, fee carry forwards, bank reconciliations |
| Teacher Assignments | Allocation matrix, class teachers, teacher subjects, class routines |
| Facilities | Library books, book issues, transport routes and stops, student transport, hostel rooms and allocations, inventory |
| Communication | Notice board, holidays, calendar, complaints |
| Settings | School settings, permissions and roles, user accounts, SMS integration, payment gateways, branches |

### Hikvision attendance terminal

The Hikvision DS-K1T642EFW can send attendance events to this app through its ISAPI interface. The app polls the terminal from a scheduled CLI job and writes present marks to the student, teacher, or staff attendance register. A terminal employee number must exactly match the student's `student_id` or the teacher/staff `employee_id`. Duplicate/ambiguous IDs are skipped; the sync command reports counts without printing device credentials. Biometric templates and face images stay on the terminal.

For a VPS deployment, keep the terminal on the school's private LAN and connect the VPS to that LAN with a site-to-site VPN such as WireGuard (router-to-VPS, or an always-on school gateway-to-VPS). Do not expose the terminal's web interface directly to the public internet. Set the terminal's IP static/reserved and allow the ISAPI port only across the VPN. PHP cURL must be enabled on the VPS.

Set these values in the server `.env`:

```env
HIKVISION_ISAPI_BASE_URL=http://10.20.0.15
HIKVISION_ISAPI_USERNAME=app-reader
HIKVISION_ISAPI_PASSWORD=replace-with-device-account-password
HIKVISION_BRANCH_ID=1
HIKVISION_ISAPI_VERIFY_TLS=true
```

Create a dedicated read-only device account if the terminal firmware allows it. On the terminal, enable Time and Attendance and choose an attendance mode that writes attendance status to access events. Run `php scripts/migrate.php` once to create the sync cursor table, then run `php scripts/sync-hikvision-attendance.php` once to confirm connectivity and mappings. Schedule that CLI command every one or two minutes in the VPS cron panel; it remembers its last poll and rechecks a two-minute overlap to avoid missing events at the boundary. The first run backfills three days. Set `HIKVISION_BRANCH_ID` to the active campus served by this terminal.

**Linking terminal numbers to people.** The terminal stores short numeric user numbers (`1`, `42`), while school records use formatted IDs (`STU-2026-078`, `TCH-111`, `STF-001`), so a swipe does not match by itself. The terminal's own `admin` account is what ISAPI Digest auth uses — create a dedicated read-only user on the device if the firmware allows it. Two ways to close the gap:

- Enrol the person on the terminal using their **exact school ID** as the employee number, when the terminal accepts alphanumeric IDs.
- Otherwise map the number in the database:

```bash
php scripts/hikvision-link.php list
php scripts/hikvision-link.php add 1 teacher TCH-111
php scripts/hikvision-link.php remove 1
```

The sync first tries an exact ID match, then falls back to a link row for that campus.

**Backfilling a day the cron missed.** `php scripts/sync-hikvision-attendance.php --since="2026-12-28 00:00:00"` reads terminal events from that moment instead of the last poll. It is safe to repeat: events already recorded are skipped by their unique key, and the poll watermark never moves backwards. Use it when the cron or the terminal relay was down and a check-in from earlier in the day is missing from the register.

**Reading the sync output.** `php scripts/sync-hikvision-attendance.php` prints counts: `events`, `matched`, `inserted`, `updated`, `unmatched`, `ambiguous`, and `unknown person`. `unknown person` counts events the terminal reported with **no** employee number at all — those are people who are not enrolled on the device, so their swipes can never be matched. On firmware V3.7.20 the terminal reports `attendanceStatus: checkIn` for a recognised user, and reports nothing for an unknown card or face.

**Attendance Terminal screen.** *Settings → Attendance Terminal* shows whether the terminal is reachable, when the app last polled it, how many people it has marked, and the device model and firmware it reports. It also lists the people the school knows about but the terminal has never reported — those are the ones whose swipes are being dropped, and the screen prints the exact employee ID to enrol on the device.

**Setting up the terminal from the dashboard.** Open *Settings → Attendance Terminal* and use the **Terminal connection** form: terminal address (for example `http://192.168.10.101`), account, password, and the campus the terminal serves. **Test connection** checks the address without saving, and **Save connection** stores the values in the `hikvision_settings` table. Saved values override the matching `HIKVISION_*` values in `.env`, so a server can be switched to another terminal or another PC without editing files. The password is never shown again — leave the field blank to keep the saved one. **Terminal number links** on the same screen maps a terminal user number (for example `42`) to a teacher, staff member or student, so people who were enrolled with short numbers are still matched.

**Syncing from a school PC (no VPN).** When the server cannot reach the school LAN, a PC inside the school network runs the agent instead: it reads the terminal directly and POSTs the events to `POST /api/hikvision/events` on the server, which writes them to the registers exactly as the direct sync does. Set a long random `HIKVISION_AGENT_KEY` in the server `.env`; the Attendance Terminal screen then shows the exact command to run on the school PC. On the school PC:

```env
AGENT_SERVER_URL=https://sms.rosegardenhs.edu.bd
AGENT_KEY=<same value as HIKVISION_AGENT_KEY on the server>
HIKVISION_ISAPI_BASE_URL=http://192.168.10.101
HIKVISION_ISAPI_USERNAME=admin
HIKVISION_ISAPI_PASSWORD=...
HIKVISION_BRANCH_ID=1
```

Run `php scripts\sync-agent.php` (or pass `--server=URL --key=KEY`) once to confirm, then schedule it every minute in Windows Task Scheduler. Use the **same** terminal address in the agent and on the server dashboard: events are de-duplicated by device and time, so both paths can overlap safely, but when the agent is the only path, disable the server's cron job for `sync-hikvision-attendance.php` (or leave the server URL unreachable) so the two do not poll the same terminal twice. `--since="Y-m-d H:i:s"` backfills from a moment, like the direct sync.

**Testing without the device.** `php scripts/fake-hikvision-terminal.php 127.0.0.1:8765` starts a stand-in terminal that speaks the same ISAPI surface (Digest auth, `AcsEvent`, `deviceInfo`). Point `HIKVISION_ISAPI_BASE_URL` at it to exercise the sync end to end. `POST /ISAPI/Demo/swipe` with `{"employeeNo":"..."}` simulates a new swipe, which is how you test the polling loop without hardware.

**Branch limitation:** the Branches screen is currently a campus directory only. Student, attendance, finance, and staff records are not partitioned by branch, so do not use it as multi-campus access isolation.

### The portals

A teacher, a student or a parent gets their own portal instead of the administration screens. An account carries a link type and a link id, so it points at the teacher, student or guardian record it belongs to. The link is managed from the **User accounts** screen, and it is what gives a person their portal.

| Portal | What it shows |
|--------|---------------|
| **Student** | Attendance and its percentage, report cards, fees, the online examinations they may sit, the day's classes and the notice board |
| **Teacher** | The classes and subjects they take, their students, the day's timetable, the leave requests waiting for a decision |
| **Parent** | Every child on the account, with their attendance, results and fees |

Parent and teacher accounts can also open **Voice calls** from their portal to place one-to-one internet audio calls with linked school contacts. The call page must remain open to receive a ring, and the browser needs microphone permission. Calls use WebRTC. For reliable connections across restrictive networks, configure a managed TURN provider or self-host coturn. Metered credentials (`METERED_TURN_APP_NAME` and `METERED_TURN_CREDENTIAL_API_KEY`) and Cloudflare Realtime credentials (`CLOUDFLARE_TURN_KEY_ID` and `CLOUDFLARE_TURN_KEY_SECRET`) are fetched over HTTPS by the app, so they work from shared hosting with outbound HTTPS and PHP cURL. A self-hosted coturn VPS uses `COTURN_URLS` and `COTURN_SHARED_SECRET`. The app passes short-lived credentials to the browser. See the [Metered credential guide](https://www.metered.ca/docs/turn-server-service/creating-turn-credentials/), [Cloudflare TURN credential guide](https://developers.cloudflare.com/realtime/turn/generate-credentials/), or [coturn TURN REST authentication options](https://github.com/coturn/coturn/blob/master/examples/etc/turnserver.conf). The default public STUN server is suitable for development but does not relay media.

An online examination is marked as it is handed in: the multiple choice answers are scored against the correct answer, the written answers are left for a teacher.

The administration navigation is filtered by permission, so a teacher never sees the fee screens in the menu. The server refuses them either way.

### The result engine

`app/Models/ResultSet.php` is the shared engine behind the result screens. It loads the marks once and works out the total, the grade point and the class position using the grading scale of the National Education Policy — 80 and above is A+ (5.0), down to 33 for a D, and anything below 33 is a fail. A student who fails one subject has a grade point of zero and an overall grade of F, and is left out of the merit list but shown on the fail list with the subjects they failed.

Marks can be entered one student at a time, or a whole class at once on the **mark entry** screen. The printable mark sheet totals itself.

### Permissions are enforced

The full build only hides menu entries from people who lack a permission. Here the check happens on the server: a module asks `Guard::requirePermission()` for its slug before it serves the page, so a teacher cannot open the fee screens by typing the address. The catalogue and the role grants are managed from the Permissions screen.

## Setup scripts

| Script | Purpose |
|--------|---------|
| `php scripts/migrate.php` | Applies `database/schema.sql`, adds missing columns and exam-card indexes/foreign keys, creates the main campus when needed, and assigns existing school records to it. Run this after importing the schema on both existing and fresh installations. It also links legacy report cards to matching exams where possible and preserves reports with no match. |
| `php scripts/seed-permissions.php` | Creates the permission catalogue and the default role grants. |
| `php scripts/seed-modules.php` | Fills the people, academic and communication modules with sample school data: subjects, teachers, guardians, notices, holidays and so on. |
| `php scripts/seed-records.php` | Fills the finance, attendance, facilities, exam and result modules: fees, salaries, attendance, books, transport, hostel, timetables, exams and report cards. |
| `php scripts/seed-accounts.php` | Creates the accounts that make the portals reachable: an administrator, a teacher, a student and a parent, each linked to its person record. |
| `php scripts/seed-demo.php` | Creates the demo administrator, an academic year, five classes and ten students. |
| `php scripts/backup.php` | Writes a streamed SQL backup to the private `storage/backups/` folder; restore it with a MySQL client or the hosting control panel. |

The project uses server-rendered PHP templates and native browser JavaScript only. It works without a Node build step or Composer packages.

For shared hosting that cannot set `public/` as the document root, the root `.htaccess` routes web requests to `public/` and denies direct requests to source, configuration, database, script, and storage folders. Apache with rewrite support is required for this fallback. Keep `storage/backups/` private and download backups through the host file manager or SSH.
