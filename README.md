# College Attendance Management System

A role-based college attendance application built with PHP 8, MySQL, Bootstrap 5 and Chart.js. The interface has a responsive purple-gradient sidebar, dashboard cards, charts, modern forms and tables.

## Requirements
- XAMPP (Apache + MySQL)
- PHP 8.0 or newer with PDO MySQL enabled
- MySQL 5.7+ or MariaDB equivalent
- A modern browser and internet connection for Bootstrap, icons, Google Fonts and Chart.js CDN assets

## Installation
1. Extract `CollegeAttendanceSystem` into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin and import `database/college_attendance.sql`.
4. Check `config.php`; default XAMPP settings are database `college_attendance`, user `root`, blank password.
5. Visit `http://localhost/CollegeAttendanceSystem/setup.php` once to create the administrator.
6. Sign in at `http://localhost/CollegeAttendanceSystem/`.
7. After confirming that the admin account works, remove `setup.php` from the web folder for security.

## Initial administrator
- Username: `admin`
- Password: `Admin@123`

Change this password immediately after the first login. The setup page creates the account only if no admin exists.

## Recommended setup order
Departments → Cohorts → Create teacher accounts → Subjects → Allocate subjects to cohorts and teachers → Import/create students → Mark attendance.

## Roles
- **Admin:** users, departments, cohorts, subjects and teacher allocations, CSV import, attendance, alerts, reports and Moodle exports.
- **Teacher:** assigned classes, attendance marking, alerts and reports for assigned classes.
- **Student:** personal attendance dashboard, subject-wise attendance and profile/password management.

## CSV formats
Cohorts: `cohort_code,academic_session,department,semester,group_name`

Students: `username,full_name,email,roll_no,cohort_code,temp_password` (`cohort_code` and `temp_password` may be omitted if a fallback cohort is selected).

## Important notes
- Import the SQL file only into a fresh database. It creates the schema and drops same-named tables if they already exist.
- The Moodle exports are CSV files formatted for Moodle upload workflows; this is not a live Moodle API connection.
- This is a local development/college project starter. Before public deployment, add HTTPS, production secrets, stronger account provisioning, backups, audit logging, and a security review.
