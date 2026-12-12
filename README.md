# TaskFlow

TaskFlow is a PHP and MySQL student task and deadline management system for Admin, Instructor, and Student accounts. It is intended to run locally with Laragon and can be edited in VS Code.

## Fresh installation in Laragon

1. Extract the project to C:\laragon\www\taskflow.
2. Start Apache and MySQL from Laragon.
3. Import database\taskflow.sql into MySQL with phpMyAdmin, or run it with the MySQL client. The script creates the taskflow_db database.
4. Check config\db.php. The Laragon defaults are root / root; copy config\local.example.php to config\local.php to use different connection details.
5. Open http://localhost/taskflow/migrate.php. It is safe to run again and completes any additive schema updates.
6. Open http://localhost/taskflow/install.php. If no admin exists, it creates one and displays a one-time generated password and instructor registration code. Save both values. Change the admin password after signing in.
7. Students and instructors sign in at http://localhost/taskflow/login.php. Administrators use the separate http://localhost/taskflow/admin/login.php page.

Remove or restrict access to install.php and migrate.php after setup.

## Upgrade an existing database

Back up the existing taskflow_db database first. Do not import database\taskflow.sql over an existing database. It is the fresh-install schema.

Use either the in-project updater:

    http://localhost/taskflow/migrate.php

Or apply the standalone additive migration:

    mysql --host=localhost --user=root --password taskflow_db < database\taskflow_upgrade.sql

The SQL migration checks whether columns and indexes already exist, creates only missing tables and relationships, backfills the latest submission as attempt 1, calculates late flags for existing submissions, and synchronizes instructor-assigned task completion with the current review status. It does not drop existing data.

## Main improvements

- Instructor-owned classes, sections, subjects, enrollments, and class-targeted assignments.
- Student course, year, and section are collected at registration, shown on profiles and instructor student records, and editable by Admin. Class-specific sections remain managed with the instructor's class roster.
- During upgrade, an existing student's section is filled from enrolled classes only when every enrolled class uses the same section; ambiguous or unassigned students are left for Admin to correct.
- Admin-managed instructor/student access grants define which student records an instructor can access. Existing class and assignment relationships are preserved when upgrading; enrollment and assignment targeting require a grant.
- Submission timestamps, late indicators, optional scores from 0 to 100, review feedback, and an append-only attempt history.
- Instructor-assigned tasks stay in progress until an instructor accepts the submission. Personal tasks remain manually editable by students.
- Categorized notifications for assignments, deadlines, feedback, and announcements, with unread indicators, individual and bulk read controls, links to related work, and daily reminder deduplication.
- Notifications loaded in the Student or Instructor notification list are automatically marked as read, and the unread badge updates on that page view.
- Instructor report filters for student, subject, class, and deadline range, plus CSV export and browser print-to-PDF.
- Email-token password reset links expire after 30 minutes and can be used once.
- Active-account checks on authenticated pages, stronger session cookie settings, MIME checks for uploads, and denied direct web access to private assignment and submission files.
- Admin can download a complete SQL backup from Database Backup. Restore through phpMyAdmin Import or the MySQL client after protecting a copy of the current database.
- Role-specific dashboard counts and quick actions, plus responsive mobile calendar and table behavior.
- Student calendar integration with Nager.Date's public holidays REST API for Philippine public holidays, using a six-hour session cache and saved-data fallback when the API is temporarily unreachable.

## Existing features preserved

Admin account management, system settings, activity logs and reports; instructor assignments, submissions, announcements, progress views and reports; student personal tasks, assignments, calendar, progress, notifications and profile settings; avatars, file attachments, and login by username or email remain part of the project.

## Quick user guide

- **Admin:** Use Manage Students and Manage Instructors to create, edit, or deactivate accounts. Permanent deletion is limited to unused accounts; accounts with academic records must be deactivated to preserve history. Use Instructor Access to grant student records to instructors. A grant cannot be revoked while task or submission history exists. Download and store SQL backups from Database Backup. Use Settings, Reports & Analytics, and Activity Logs for system oversight.
- **Instructor:** Create a class and section in Classes & Subjects, create subjects, link subjects to classes, and enroll students. The enrollment list shows course, year, section, and student ID, and only offers students registered in that class section. Submissions start with a folder list; opening a subject shows only its assignments and student submissions. Expand an entry to read the work, open attached files, inspect attempt history, and review it. Only acceptance completes an assigned task.
- **Student:** Enter your course, year, and section when registering. Use My Tasks for personal tasks that you can mark complete yourself. Use Assignments to submit text or files for instructor work and review its status, score, feedback, and attempt history. Calendar, My Progress, and Notifications show due dates and updates.
- **API integration:** The Student Calendar requests Philippine public holidays from the Nager.Date REST API (`GET /api/v4/Holidays/PH/{year}`) and shows them alongside tasks. It caches results for six hours per session and falls back to cached results if the service is unavailable. API holiday data does not change assignment deadlines.
- **Activity Logs:** Admin sees a maximum of the 10 most recent activity records. Older records remain stored for system history.

## Password reset email

Reset links are sent with PHP mail(). Configure mail delivery in the PHP installation used by Laragon and restart Apache. Until mail is configured, the reset page reports that the email could not be sent and does not change the password.

## Verification performed

- PHP syntax checks passed for every PHP file.
- The current database updater completed twice successfully and preserved its six instructor/student access grants.
- Direct HTTP access to an existing submission upload returned 403; the authenticated download route redirected unauthenticated requests to login.
- The database backup dependency ordering was checked against all 16 current tables and their foreign keys.
- Both migrate.php and database/taskflow_upgrade.sql ran successfully against the existing Laragon database. The SQL migration was run twice to confirm its idempotent checks.
- HTTP smoke checks passed for the Admin, Instructor, and Student login flows and their primary pages.
- Temporary test data verified instructor student privacy, personal task completion, assignment submission and file upload, late detection, multiple submission attempts, instructor review and scoring, accepted task completion, categorized notifications, reminder deduplication, and CSV export.
- Temporary QA users, assignments, and uploaded files were removed after testing.

Password-reset email delivery and browser-specific visual behavior depend on the local PHP mail setup and browser and were not fully tested.
