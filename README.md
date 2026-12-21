# Online Test Management System

A standalone PHP 8.x, PDO, and MySQL online examination portal for XAMPP. The project is independent from other applications in the `htdocs` directory.

## Requirements

- XAMPP with Apache, PHP 8.0+ (PHP 8.2 recommended), PDO MySQL, and MySQL/MariaDB.
- PHP ZIP and GD support, Composer, and PHPWord for Word `.docx` import. The rest of the portal works without PHPWord.
- MySQL 8.0.16+ or a recent MariaDB version for enforced `CHECK` constraints.
- A modern browser with JavaScript enabled for automatic answer saving and timer submission. Previous/next navigation and manual submission also work as HTML forms without JavaScript.

## Install on XAMPP

1. Copy the project folder to `C:\xampp\htdocs\online_test`.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Visit `http://localhost/phpmyadmin/`.
4. Choose **Import**, select `C:\xampp\htdocs\online_test\database\online_test.sql`, then select **Import**. The initial script creates `online_test_db` and its original five tables. It does not insert a default admin or plaintext password.
5. Back up the database, then import `C:\xampp\htdocs\online_test\database\migrations\20261027_role_review_import.sql` through phpMyAdmin. This additive migration adds result/review settings, answer snapshots, reports, notifications, and audit logs without dropping existing tables or user records. Run it once per existing database.
6. Import `C:\xampp\htdocs\online_test\database\migrations\20261027_audited_score_adjustments.sql` once. It adds score-adjustment audit metadata without deleting existing data.
7. Import `C:\xampp\htdocs\online_test\database\migrations\20261027_admin_registration_invites.sql` once to enable invitation-only admin registration on existing installations. Fresh installs include this table in `database/online_test.sql`.
8. Back up the database, then import `C:\xampp\htdocs\online_test\database\migrations\20261028_duration_precision.sql` once. For example, from PowerShell run `C:\xampp\mysql\bin\mysqldump.exe --single-transaction --routines --triggers --events -u root online_test_db > C:\xampp\mysql\online_test_db_backup.sql`. The migration preserves current durations while allowing up to two decimal places, such as 16.25 minutes (16 minutes 15 seconds), for assessments and attempt snapshots.
9. Open `config/database.php` or set the corresponding `ONLINE_TEST_DB_*` environment variables:
   - `ONLINE_TEST_DB_HOST` (default `127.0.0.1`)
   - `ONLINE_TEST_DB_PORT` (default `3306`)
   - `ONLINE_TEST_DB_NAME` (default `online_test_db`)
   - `ONLINE_TEST_DB_USER` (XAMPP default `root`)
   - `ONLINE_TEST_DB_PASSWORD` (XAMPP default is empty only on a fresh local install)
   - `ONLINE_TEST_TIMEZONE` (optional PHP/IANA timezone for availability dates; defaults to `UTC`)
10. (For Word document import) In `C:\xampp\php\php.ini`, enable ZIP and GD by uncommenting `extension=zip` and `extension=gd`, then restart Apache. Confirm the same PHP CLI also loads both extensions with `C:\xampp\php\php.exe -m`. Install Composer for Windows from [getcomposer.org](https://getcomposer.org/Composer-Setup.exe) if needed, then from PowerShell run:

   ```powershell
   cd C:\xampp\htdocs\online_test
   composer install
   ```

   This installs PHPWord from `composer.json`. The administrator import page shows any missing ZIP/Composer/PHPWord setup steps and disables import until the dependency is available.
11. Create the initial administrator from a terminal:

   ```powershell
   cd C:\xampp\htdocs\online_test
   C:\xampp\php\php.exe bin\create_admin.php
   ```

   Enter the administrator’s name, email, and a password of at least 12 characters. On Windows, the password is requested using a hidden PowerShell prompt. PHP stores only a `password_hash()` result.
12. Sign in at `http://localhost/online_test/admin/login.php`, create an assessment draft, add questions, and configure its result/answer-review settings.
13. Configure exactly the specified number of active questions and make their marks sum to the test’s total marks. Edit the assessment and set its status to **Published**.
14. Students register at `http://localhost/online_test/student/register.php`, sign in at `http://localhost/online_test/student/login.php`, and take available assessments.

## Admin registration

Admin registration is available at `http://localhost/online_test/admin/register.php` and requires an email-bound, single-use invitation. An operator with command-line access can generate an invitation from PowerShell:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\online_test\bin\create_admin_invite.php
```

Enter the intended administrator’s email address. The command displays a random registration code that expires after 24 hours. Send it only to that person through a trusted channel. They must use the matching email and code on the admin registration page. Only the code’s SHA-256 hash is stored; successful registration consumes the invitation in the same database transaction that creates the account. The invite table must be installed with the migration above on existing databases. The first administrator can also be created directly with `bin/create_admin.php`.

## Admin workflow

- The dashboard summarizes assessments, students, questions, and attempts.
- Create assessments with duration (including fractional minutes), total marks, pass percentage, question count, attempt limit, availability window, and draft/published/inactive status.
- Add four-option multiple-choice questions and assign marks/order/correct choice.
- A test must have the configured number of questions, with marks summing to the configured total, before it can be published or started.
- Question changes are blocked after the first attempt so historic scoring and question content remain stable.
- Students can be activated/deactivated. Existing results remain available.
- The results view supports text search, status filtering, pagination, CSV export, and per-attempt response review.
- Assessment settings control result publication, correct-answer visibility, explanation visibility, and question reporting.
- Word import accepts an admin-uploaded DOCX, validates and previews every question, then inserts the whole batch in one transaction. Imported items receive 1 mark each.
- Report review supports Pending, Under Review, and Resolved statuses. An audited answer-key correction applies to future attempts only; submitted answer/score snapshots remain unchanged.
- Admins can correct an official submitted score from its response review page. A reason is required, the before/after score and pass result are audit logged, and the student is notified.
- Tests with attempts cannot be deleted; deactivate them to preserve history. Question text/options stay locked after attempts, while report-based answer-key corrections are audited and retain prior attempt snapshots.

## Student workflow

- Students register with a unique email and a password of at least 12 characters.
- The dashboard lists published tests that are available now or scheduled to open, with future start times and disabled start controls until the availability window opens.
- Starting an assessment begins its server-side timer with second-level duration precision. An unfinished attempt can be resumed; elapsed time continues while the student is away.
- Answers are saved to the database when selected and before navigating; refreshes restore saved answers.
- The timer is checked by the server, and an expired attempt is finalized on the next page request or submission.
- Scores, correct/incorrect/unanswered counts, percentage, and pass status are calculated server-side. Correct answers are never sent to the browser during the test.
- Students can access only their own result pages.
- Students can report a question from their submitted attempt, see report status, and receive a resolution note in their dashboard.
- Answer review is read from per-attempt snapshots and is withheld unless enabled. Correct-answer values are not queried for the student page when review is disabled.
- User activity is checked against the database on every protected page, so deactivated accounts lose access immediately.

## Configuration and security

- The PDO connection uses prepared statements, native prepares, `utf8mb4`, and exception mode.
- Session cookies are HttpOnly and SameSite=Lax; strict session mode and session-ID rotation are enabled.
- All state-changing forms and the answer-save endpoint use CSRF protection.
- Admins and students have role-checked routes. Students cannot access admin pages or other users’ attempts/results.
- Timer, marks, pass threshold, and answer-review permissions are snapshotted at attempt start. Result publication can be toggled on the test settings; question text/options are locked after the first attempt.
- Admin and student authentication have separate routes and reject credentials with the other role:
  - Admin: `admin/login.php`; invitation-only registration: `admin/register.php`
  - Student: `student/login.php`; registration: `student/register.php`
- The older `auth/login.php` and `auth/register.php` routes now redirect to the student routes; they do not provide shared authentication.
- Database timestamps and countdown deadlines use UTC. Availability fields are displayed in `ONLINE_TEST_TIMEZONE` and converted to UTC for storage.
- For any internet-facing deployment, use HTTPS, set a strong MySQL password and least-privilege database account, configure PHP with `display_errors=Off`, and use appropriate Apache/PHP production settings. The default empty MySQL password is suitable only for a fresh isolated XAMPP development installation.
- The current application is mounted at the `/online_test` URL path. If installed under another name, update the URL prefixes in templates and PHP handlers.

## Database tables

- `users`: student/admin identities and password hashes.
- `tests`: assessment settings, availability, and review/publication controls.
- `questions`: question text, four choices, correct option, explanation, active flag, marks, and order.
- `test_attempts`: ownership, timer/review-policy snapshot, official score, result counts, and score-adjustment metadata.
- `attempt_answers`: selected option and immutable finalized answer-key/marks/explanation snapshots.
- `question_reports`: student reports, workflow status, resolver, and resolution note.
- `notifications`: student report-resolution notices and administrator report alerts.
- `audit_logs`: privileged score corrections, answer-key corrections, report actions, and imports.

Foreign keys, uniqueness constraints, and indexes protect ownership and attempt-answer integrity. Import both additive migrations once after the base schema on fresh and existing installations. The migrations backfill answer snapshots for submitted attempts and do not delete existing data.

## DOCX question document format

Create a Word `.docx` document with each question numbered and its four choices labeled A-D. Include exactly one `Correct Answer: A`-style line; an explanation is optional. Tamil/Unicode text is supported. Example:

```text
1. What does PHP stand for?
A. Personal Home Page
B. Private Home Page
C. Programming Home Page
D. Preprocessed Hypertext Page
Correct Answer: A
Explanation: PHP originally stood for Personal Home Page.
```

In the admin panel, open **Import questions**, choose a draft/published assessment with no attempts, upload the document (maximum 5 MB), review the parsed preview, then confirm. All questions must validate; duplicate question text is rejected. Imports are atomic and cannot be performed after an attempt begins. Imported questions are assigned 1 mark each; adjust test maximum marks to match before publishing. PHPWord is installed using `composer install` from the project directory.

## Troubleshooting

- **Database connection error:** Confirm MySQL is running in XAMPP and that the database/user/password/port in `config/database.php` match your installation. Import the SQL file if `online_test_db` does not exist.
- **Missing reports/review columns:** Back up the database, then import `database/migrations/20261027_role_review_import.sql` and `database/migrations/20261027_audited_score_adjustments.sql` once through phpMyAdmin.
- **DOCX import unavailable:** Enable `extension=zip` in `C:\xampp\php\php.ini` and restart Apache; confirm PHP CLI loads `zip`; install Composer; run `composer install` from `C:\xampp\htdocs\online_test`; then refresh the admin import page.
- **PDO driver missing:** Open a terminal and run `C:\xampp\php\php.exe -m`; ensure `PDO` and `pdo_mysql` are enabled in `C:\xampp\php\php.ini`, then restart Apache.
- **404 at the local URL:** Confirm the folder is exactly `C:\xampp\htdocs\online_test` and Apache is listening on port 80. Check XAMPP if another service uses that port.
- **Cannot create the admin:** Run `C:\xampp\php\php.exe bin\create_admin.php` from an interactive PowerShell terminal. Verify that the schema was imported and the DB settings are correct.
- **Admin registration is unavailable:** Back up the database, import `database/migrations/20261027_admin_registration_invites.sql` once, and generate a valid invitation with `C:\xampp\php\php.exe bin\create_admin_invite.php`.
- **CSRF/session errors:** Ensure browser cookies are enabled, use the same `localhost` hostname consistently, and confirm PHP’s session directory is writable.
- **Apache/PHP errors:** Review XAMPP Control Panel logs and `C:\xampp\apache\logs\error.log`. In local development, PHP errors can be checked in Apache’s error log; do not enable error display on a public server.
- **Assessment cannot start:** Check that it is published and in its availability window, has exactly the configured number of questions, has marks matching the test total, and the student has attempts remaining.

## Verification

The project has been syntax checked with XAMPP PHP 8.2 and exercised against its local MariaDB database for role-specific authentication, unauthorized-route denial, assessment/question creation and publishing, answer persistence, server-side scoring, result publication and answer-review privacy, question reports/corrections, CSV export, audited score adjustment, and existing-attempt snapshot preservation. A parser logic test covered a mocked PHPWord document, including Unicode; an actual DOCX import could not be run because local PHP ZIP support is disabled and Composer/PHPWord are not installed. The import page displays the required setup steps. No credentials or production database are included in the project. The setup utility creates administrators only when explicitly run and never seeds a predictable default password.
