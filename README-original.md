# College Attendance System
A web-based attendance management system for colleges. PHP 8 + MySQL + Bootstrap 5 + Chart.js.
Roles: **Admin**, **Teacher**, **Student**.

## Features
- Role-based login (admin / teacher / student) with CSRF protection and hashed passwords
- Admin dashboard with attendance trend chart, department chart and low-attendance list
- Users, Departments, Cohorts (academic groups), Subjects, and Subject-to-Cohort-to-Teacher allocation
- Mark daily attendance (Present / Absent / Late) with live counters; teachers can only mark their own classes
- Student dashboard: overall ring, subject-wise percentages and "how many classes you can still miss"
- Low-attendance alerts with an adjustable threshold (default 75%)
- Bulk CSV import (cohorts and students) with error report and downloadable templates
- Reports by date range, Standard CSV export, Moodle exports (users + cohort, cohorts, attendance)
- Profile page with change-password

## Setup (XAMPP, Windows)
1. Copy the `CollegeAttendanceSystem` folder to `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in XAMPP.
3. Open http://localhost/phpmyadmin, click **Import**, choose `database/college_attendance.sql`.
4. Open http://localhost/CollegeAttendanceSystem/setup.php (creates the admin). Click **Load demo data** for a ready-to-show demo.
5. Delete `setup.php`, then log in at http://localhost/CollegeAttendanceSystem/

| Role | Username | Password |
|---|---|---|
| Admin | admin | Admin@123 |
| Teacher (demo) | teacher1 / teacher2 | Teacher@123 |
| Student (demo) | s101 ... s112 | Student@123 |

DB settings and the 75% threshold are in `config.php`.

## Recommended first-use order (without demo data)
Departments -> Cohorts -> Users (teachers) -> Subjects -> Allocate subject to cohort and teacher -> Import students -> Mark attendance.

## CSV formats
Cohorts: `cohort_code,academic_session,department,semester,group_name`
Students: `username,full_name,email,roll_no,cohort_code,temp_password` (`cohort_code` and `temp_password` optional)

## Folder structure
```
config.php               settings
setup.php                one-time admin + demo data
includes/                bootstrap (db, helpers, auth), header (sidebar), footer
assets/css, assets/js    styling and small scripts
database/                MySQL schema
samples/                 CSV templates
*.php                    pages (login, dashboard, users, departments, cohorts, subjects,
                         csv_import, attendance, alerts, reports, export, profile)
```

## Suggested work split for the 7-member team
| # | Member (write name) | Module | Files |
|---|---|---|---|
| 1 | | Database design and SQL, demo data | database/, setup.php |
| 2 | | Authentication, roles, security | includes/bootstrap.php, login.php, logout.php, profile.php |
| 3 | | UI design and layout | includes/header.php, footer.php, assets/ |
| 4 | | Users, Departments and Cohorts | users.php, departments.php, cohorts.php |
| 5 | | Subjects and teacher allocation | subjects.php |
| 6 | | Attendance marking and dashboards | attendance.php, dashboard.php, alerts.php |
| 7 | | CSV import, reports, Moodle export, documentation | csv_import.php, reports.php, export.php, README |

## Moodle note
The exports follow Moodle's standard Upload users / Upload cohorts CSV columns. This is not a live Moodle API integration; test with a small file on your Moodle first.

## Ideas for the next version
Email notifications to low-attendance students, QR-code attendance, timetable module, charts per subject, PDF reports, Cognito/SSO login.
