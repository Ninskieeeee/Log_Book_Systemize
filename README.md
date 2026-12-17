# Digital Logbook

Digital Logbook tracks daily attendance, absences and required working hours in Asia/Manila. It uses Laravel 11, Breeze Blade, Alpine.js and Tailwind CSS.

Use PHP 8.2+, Composer, Node.js and npm. Enable PDO SQLite for the default development setup and tests, PDO MySQL for MySQL, and the PHP extensions required by Composer, including GD, ZIP, XML and mbstring.

**Deployment warning** — Composer reported 35 advisories for the locked Laravel framework during final verification. Keep this build local until you upgrade to a patched framework release, review compatibility, rerun the tests and check `composer audit --locked`.

## Update an existing installation

Keep your existing `.env`, application key and database. Back up the database before migrating. From the project directory run

```sh
composer install
npm install
php artisan migrate --seed
npm run build
php artisan serve
```

If the app is already migrated and built, start only the development server. If it is running, reload the page. The seeder checks for an administrator by role and leaves existing credentials and records untouched, even after an email or password change.

## Fresh local checkout

Use the following commands only in a new checkout with a **new, disposable database**. Check the database connection and set the private administrator credentials in `.env` before migrating. **`migrate:fresh` drops every table on the configured connection.**

```sh
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
npm run build
php artisan test
node --test tests/js/*.test.js
php artisan serve
```

Open [Logbook Log In](http://127.0.0.1:8000/logbook/login). The browser tab reads **Logbook Log In | Digital Logbook**. The root address opens the login screen for guests or the dashboard for signed-in accounts. Old bookmarks for `/login` and `/register` permanently redirect to their new addresses.

For MySQL create an empty digital_logbook database and set DB_CONNECTION=mysql in .env. Uncomment DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD and supply your connection details before migrating. For example, set these values in .env before running the migration step on a fresh MySQL database.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=digital_logbook
DB_USERNAME=your_local_user
DB_PASSWORD=
```

Run `php artisan config:clear` if you previously cached configuration. Automated feature tests require an isolated SQLite database in memory. Clear cached configuration before testing. Factories are used only by tests.

## First sign-in and account recovery

The database starts empty except for one active, verified administrator. Set `ADMIN_NAME`, `ADMIN_EMAIL` and `ADMIN_PASSWORD` in .env before the first seed. Keep the password quoted to preserve leading zeros. The example file contains the requested bootstrap defaults. Use a private password before exposing the app to others and keep .env out of version control.

## Pages and account labels

| Page | Address |
| --- | --- |
| Log in and sign up | `/logbook/login` and `/logbook/signup` |
| Password recovery | `/logbook/forgot-password` and `/logbook/reset-password/{token}` |
| Dashboard | `/logbook/dashboard` |
| Logbook | `/logbook/records` |
| My hours | `/logbook/my-hours` |
| Account Settings | `/logbook/account-settings` |
| Users | `/logbook/admin/users` |
| Calendar Adjustments | `/logbook/admin/calendar-adjustments` |
| Work Period Settings | `/logbook/admin/work-period` |
| Audit log | `/logbook/admin/audit-log` |

Sign-up creates an ordinary user. The first user receives **User 1**, followed by **User 2** and so on. The migration numbers existing users in database ID order. A locked counter prevents concurrent allocations from colliding. Numbers are never reassigned after deactivation or deletion. The administrator displays as **Admin**. Roles and record ownership control access. The dashboard title includes the account label. Name and email searches stay out of the address bar.

Open **Account Settings** to update your name, email and password. A new email requires the current password. For a new password, enter the current password and confirm a different password of at least eight characters. Confirm the dialog to save. Changing a password signs other sessions out. The initial password reminder remains on the dashboard until the first password change. Hold the eye button or hold Space or Enter on it for 300 ms to reveal a password. Release to hide it.

Select **Forgot your password?** on the login form to request a reset. Enter the email address again on the reset form. Local `MAIL_MAILER=log` writes the recovery link to storage/logs. Treat these links as private. For email delivery set `MAIL_MAILER=smtp`, configure the mail host, port, credentials and sender in .env, set APP_URL to the public address and clear cached configuration.

## Work period setup

After the first admin sign-in, open **Work Period Settings** at `/logbook/admin/work-period`. Pick a global start and an optional end, then confirm. Seeding supplies no period. Without an effective start, attendance is locked. When upgrading an existing installation, set the period to cover the historical records you want included.

Open **Users → Work period** to set either date for one person. Clearing a date restores inheritance for that date. Both endpoints are inclusive. Conflicting inherited dates must be corrected before saving. Date groups follow the viewer’s period. Other users remain on the roster with muted dashes before their start or after their end.

Changing a period previews affected entries and never deletes them. The default excludes those hours. The second option counts eligible worked minutes while keeping the entries read-only. Calendar restrictions still apply. Outside dates never add to attendance or absence counts. The daily dashboard retains the muted historical rows. Moving a date back into range restores normal calculations. The audit log records the administrator, time, dates, affected count and decision.

Required hours equal the smaller of the profile goal and available working hours. Set `LOGBOOK_DAILY_HOURS` in .env to change the default eight-hour day. Each open half contributes half that amount. A bounded period uses all scheduled working days through the end date. An open period accumulates required time through today in Manila. Remaining days are calendar days after today through the end date, with zero after the period closes.

## Logbook

Sign in and choose Logbook at `/logbook/records`. The default view starts at the effective start date and ends today or at the earlier end date, newest first. Use the filters for future dates within the period. Each page includes up to seven dates. Scroll horizontally on smaller screens.

Each non-admin account has a row for every displayed date. Owners enter one or two complete pairs using the same native time picker for morning and afternoon. Select AM or PM in the picker as needed. Saved entries keep their selected times. The ledger shows 12-hour times. Pairs must be strictly ordered within one calendar day. Use Delete to clear the entire entry. Changes and audit snapshots are saved together. Accounts with attendance history cannot be deleted from Account Settings.

## Leave, excuse and absence

Choose Present or Leave / Excuse / Absent separately for morning and afternoon. Each non-present half needs a type and a 15–500 word reason. The counter recognizes Unicode letters and numbers, ignores standalone punctuation and treats contractions and hyphenated words as single words.

All signed-in accounts can read reasons by selecting either dash. Only the row owner can edit. To remove one absence, select Present for that half and save the remaining time or absence. To clear the entire day, use Delete. Both operations require confirmation. Prior reasons remain in audit history.

## Hours and dashboards

Visit `/logbook/dashboard` after signing in. Users can edit their required hours in Account Settings and confirm the change. Admins can open individual summaries from the overview at `/logbook/dashboard` and download a report from a user’s summary.

The calculator sums eligible complete present pairs in whole minutes. A blank or excused half contributes zero. Rendered hours include overtime. Remaining hours stop at zero and progress stops at 100%. Percentages are truncated to two decimal places so incomplete goals stay below 100%.

A date with worked time and leave counts toward both present and away. Two absent halves count as one day away. Each reason type is counted once per date, so a date with two different types contributes to both types. Pagination limits the rows displayed, not the totals.

## Downloads

Open Logbook → Download logbook. Dates are inclusive and default to the viewer’s effective start through today or the earlier end date. Selecting an individual account uses that account’s period. Word, PDF and Excel show the work period above the logbook. Outside a person’s period, only existing records can appear. Select **Also include all records marked Outside work period** to include retained records beyond the export range. The hours summary uses the admin’s counting choice. Choose the whole roster, your own rows or (for admins) a selected account. Reports include reasons by default. Clear the reasons checkbox to omit sensitive information. Hours totals reflect the exported dates only.

Word and PDF use A4 portrait pages. Excel uses separate sheets for hours, holidays and, by default, reasons (Excel disallows slashes in tab names). All formats generate synchronously. LOGBOOK_EXPORT_ROWS defaults to 5000 user-date pairs per request to limit memory use. For large reports, split the range or tune this setting for the server's memory and execution time.

## Administration

Sign in as the seeded administrator. Open **Users** at `/logbook/admin/users` to search by name or email. Click a name to review its hours. Deactivation preserves records, blocks login and keeps the user on the historical roster. Reactivation restores sign-in access. Admins cannot change attendance or manage other administrators.

Use **Edit email** to change a user’s address. To reset a password, enter the new password twice and confirm. Deliver it privately to the account owner. The app does not send the new password by email. With the default database session driver, resetting a password or deactivating an account removes its active sessions. Both actions invalidate remembered logins and existing password reset links. Keep `SESSION_DRIVER=database` to retain session revocation.

Open **Audit log** at `/logbook/admin/audit-log` and expand a row to compare before and after values. The log covers attendance creation, updates and deletion, profile changes, admin password resets and account status changes. Passwords, hashes and tokens are excluded. Restrict database and backup access because history can contain prior absence reasons.

## Verification

```sh
composer check-platform-reqs
npm run build
php artisan test
node --test tests/js/*.test.js
vendor/bin/pint --test app routes tests database
composer audit --locked
```

The audit command reports known dependency advisories separately from application tests. Use `npm run dev` in a second terminal for frontend development. The default local mailer logs Breeze recovery messages to storage/logs instead of emailing them.

## Calendar adjustments

The database seeder adds Philippine national regular and special non-working holidays for 2026 and 2027 as full-day closures, blocking attendance entry on those dates. The listed 2027 Eid dates are tentative; confirm them against the official announcement and adjust the calendar if needed. Other holidays and local dates can be added in Calendar. Weekend defaults apply even before an adjustment exists.

Users can open **Workday requests** to ask to close one working date and open a currently closed make-up date in the same Monday–Sunday week. The request remains pending until an administrator approves or rejects it. Approval changes the shared calendar for everyone. Existing attendance is preserved; when the date being closed has records, the administrator chooses whether those hours count. Entries on the newly opened date count normally.

### Managing the calendar

Open **Calendar** at `/logbook/admin/calendar-adjustments` as an admin. Filter by month, type or title and description. Each date in an inclusive range is stored separately and can be edited or deleted independently. Editing with an end date updates the selected entry to the first date and adds the remaining dates. Whole-day closures cannot overlap half-day entries. Separate AM and PM entries are allowed.

Saturday and Sunday are initially closed. Save weekdays to change the default for all dates, including historical ones. Only a **Special event** with **Allow voluntary work** opens a default closed weekday. On other dates voluntary work can be enabled for any type. Red date-picker markings indicate full closures and amber indicates partial closures. Select a banner or a closed dash for details.

Review the confirmation before saving, deleting or changing weekdays. The preview counts distinct affected records, including recorded absences. The server rechecks the affected set on confirmation. The choice to exclude or count hours applies only to the affected halves and preserves the original entries. Closed halves cannot be changed through attendance forms or direct requests. Clearing the open half preserves locked history. Calendar changes and the hours decision appear in the admin audit log.

### Hours and exports

Closed halves add no required time and normally render zero hours. Closed halves reduce the available working time. Retained hours explicitly approved by an admin and voluntary work count normally. Closed halves never count as absence, leave or excuse. The dashboard counts each date with at least one closed half once, within the effective period through its end or today if open. It includes closed dates without attendance. Initial weekend closures apply to pre-existing entries and exclude their hours by default.

Word, PDF and Excel show calendar banners, closed dashes and totals for the selected period. Every report includes a Holidays / Non-working days section listing adjustments and default closures. Excel uses a hyphen in the sheet name. Reasons from closed halves are omitted.


## Operating assumptions

- All signed-in accounts may read the roster, times and absence reasons. Only the owner can change a time entry. Access to administrative pages is restricted to admins.
- Dates and times use Asia/Manila. The work period includes both endpoints. A personal date overrides only its matching global date. New installations have no start date and no holidays.
- A working day provides eight hours by default, split evenly between AM and PM. Required time is capped at the profile goal. An open period accumulates through today. Blank halves do not generate automatic absences.
- Saturday and Sunday start closed. Administrators add holidays manually. Historical hours affected by a new closure or period change stay excluded unless the administrator chooses to count them.
- Exports run in the web request and default to at most 5,000 user-date pairs. Reports can include sensitive personal information. Store them privately.

## Preview a report

Open **Logbook → Download logbook**. Choose dates, scope and whether to include absence reasons. Choose **Preview** beside Word, PDF or Excel. A new tab displays your selected data, with a download button for that format. The preview uses the current records. Downloading runs the report again, so intervening changes can appear.

Word and PDF previews approximate the printed pages. Excel shows expandable worksheets. All three use black text and ruled tables on white. Preview links are private POST requests. Go back to the original tab to change the selection.

## Render deployment

Before public use, resolve the dependency advisories above. Push the Dockerfile, .dockerignore, docker/start.sh and application changes to the connected branch. Create a **Web Service** with the **Docker** runtime and the repository root as the build context. Leave Docker Command empty. The image builds assets with Node, installs PHP dependencies, and starts Apache on the assigned port. Use `/up` for the health check. See [Render Docker instructions](https://render.com/docs/docker).

Set these environment variables in Render. Keep credentials out of Git.

| Variable | Value |
| --- | --- |
| APP_URL | Full HTTPS service address |
| APP_KEY | A persistent key generated once with `php artisan key:generate --show`. Keep the existing key when moving an existing installation. |
| DB_CONNECTION | `mysql` for a MySQL service or `pgsql` for Render Postgres |
| DB_URL | The matching persistent database connection URI, including credentials and database name. For Render Postgres use the internal URL. |
| ADMIN_EMAIL, ADMIN_PASSWORD | Private administrator credentials for a fresh database |
| SEED_ON_DEPLOY | `true` for first initialization of a new database only. Remove it after successful setup. |
| MAIL_MAILER | Configure SMTP and sender settings for password recovery before accepting users. |

Startup runs pending migrations. Back up existing databases first. Enabling seeding also runs the repository's Philippine holiday seeder. Local SQLite data does not transfer to Render. A separate database transfer is needed to retain local records. The container filesystem is disposable. Use a single service instance with this startup migration strategy.

### UI components

Shared Blade components live in `resources/views/components`. Use `x-page-header` in the layout, `x-card` and `x-stat-card` for content, and `x-button`, `x-input`, `x-badge`, `x-empty-state`, `x-table-wrapper`, `x-nav-item` and `x-modal` for controls and feedback. Tailwind tokens live in `tailwind.config.js` and responsive styles in `resources/css/app.css`.

Below 640px, navigation uses bottom tabs and dialogs open as sheets. Tablets use an expandable rail and desktops use a sidebar from 1024px. The sidebar edge button switches between full labels and icons. Desktop remembers this preference. The profile menu sits at the bottom of the sidebar and moves to the top right on phones. Select Light, Dark or System in the header or in the mobile profile menu. The user Calendar tab opens the existing workday request page. Select a date to prefill the request. Admins can start an adjustment from their calendar.

Build the interface from the project root with the following commands. No database migration or seeding is needed for the redesign.

```sh
npm install
npm run build
```
