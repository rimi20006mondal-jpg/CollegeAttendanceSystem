<div align="center">

# 🎓 College Attendance Management System

**A role-based attendance platform for colleges: mark, track and report attendance in one place.**

![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-Charts-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)
![XAMPP](https://img.shields.io/badge/XAMPP-Local%20Server-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)

</div>

---

## ✨ Overview

A role-based college attendance application built with **PHP 8, MySQL, Bootstrap 5 and Chart.js**. The interface has a responsive purple-gradient sidebar, dashboard cards, charts, modern forms and tables.

## 🚀 Key Features

| Feature | Description |
|---|---|
| 🔐 **Role-based login** | Admin, Teacher and Student access with CSRF protection and hashed passwords |
| 📊 **Admin dashboard** | Attendance trend chart, department chart and low-attendance list |
| 🏫 **Academic structure** | Departments, Cohorts, Subjects and Subject → Cohort → Teacher allocation |
| ✅ **Daily attendance** | Present / Absent / Late with live counters; teachers mark only their own classes |
| 🎯 **Student dashboard** | Overall ring, subject-wise percentages and "how many classes you can still miss" |
| ⚠️ **Smart alerts** | Low-attendance alerts with an adjustable threshold (default 75%) |
| 📥 **Bulk CSV import** | Cohorts and students, with error report and downloadable templates |
| 📤 **Reports & exports** | Date-range reports, standard CSV export and Moodle-ready CSV exports |
| 👤 **Profile** | Change-password and profile management |

---

## 🗺️ System Flow

```mermaid
flowchart TD
    A([🌐 User opens the website]) --> B[🔐 Login page]
    B --> C{Valid credentials?}
    C -- No --> B
    C -- Yes --> D{Which role?}

    D -- Admin --> E[🛠️ Admin Dashboard]
    D -- Teacher --> F[👩‍🏫 Teacher Dashboard]
    D -- Student --> G[🎓 Student Dashboard]

    E --> E1[Manage users, departments and cohorts]
    E --> E2[Create subjects and allocate teachers]
    E --> E3[Import CSV and export reports]
    E --> E4[View alerts and attendance trends]

    F --> F1[View assigned classes]
    F1 --> F2[Mark Present / Absent / Late]
    F --> F3[Alerts and reports for own classes]

    G --> G1[Overall attendance ring]
    G --> G2[Subject-wise percentages]
    G --> G3[Classes you can still miss]

    F2 --> H[(🗄️ MySQL Database)]
    E1 --> H
    E2 --> H
    E3 --> H
    H --> G1
    H --> G2
    H --> E4

    classDef start fill:#7c3aed,stroke:#4c1d95,color:#fff
    classDef admin fill:#ede9fe,stroke:#7c3aed,color:#3b0764
    classDef teacher fill:#dbeafe,stroke:#2563eb,color:#1e3a8a
    classDef student fill:#dcfce7,stroke:#16a34a,color:#14532d
    classDef db fill:#fef3c7,stroke:#d97706,color:#78350f
    class A,B start
    class E,E1,E2,E3,E4 admin
    class F,F1,F2,F3 teacher
    class G,G1,G2,G3 student
    class H db
```

---

## 🧭 Recommended Setup Order

```mermaid
flowchart LR
    S1[🏢 Departments] --> S2[👥 Cohorts]
    S2 --> S3[👩‍🏫 Create Teacher Accounts]
    S3 --> S4[📚 Subjects]
    S4 --> S5[🔗 Allocate Subjects to Cohorts and Teachers]
    S5 --> S6[🎓 Import or Create Students]
    S6 --> S7([✅ Mark Attendance])

    classDef step fill:#ede9fe,stroke:#7c3aed,color:#3b0764
    classDef done fill:#7c3aed,stroke:#4c1d95,color:#fff
    class S1,S2,S3,S4,S5,S6 step
    class S7 done
```

---

## 🔄 Attendance Lifecycle

```mermaid
flowchart LR
    T1[Teacher selects class and date] --> T2[Marks Present / Absent / Late]
    T2 --> T3[(Saved to database)]
    T3 --> T4[Percentage recalculated]
    T4 --> T5{Below threshold?}
    T5 -- Yes --> T6[⚠️ Low-attendance alert]
    T5 -- No --> T7[👍 Student stays on track]
    T6 --> T8[📤 Reports and Moodle export]
    T7 --> T8

    classDef warn fill:#fee2e2,stroke:#dc2626,color:#7f1d1d
    classDef ok fill:#dcfce7,stroke:#16a34a,color:#14532d
    class T6 warn
    class T7 ok
```

---

## 🛠️ Requirements

- XAMPP (Apache + MySQL)
- PHP 8.0 or newer with PDO MySQL enabled
- MySQL 5.7+ or MariaDB equivalent
- A modern browser and an internet connection for Bootstrap, icons, Google Fonts and Chart.js CDN assets

## 📦 Installation

1. Extract `CollegeAttendanceSystem` into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in XAMPP.
3. Open phpMyAdmin and import `database/college_attendance.sql`.
4. Check `config.php`. Default XAMPP settings are database `college_attendance`, user `root`, blank password.
5. Visit `http://localhost/CollegeAttendanceSystem/setup.php` once to create the administrator.
6. Sign in at `http://localhost/CollegeAttendanceSystem/`.
7. After confirming that the admin account works, **remove `setup.php`** from the web folder for security.

## 🔑 Initial Administrator

| Username | Password |
|---|---|
| `admin` | `Admin@123` |

> ⚠️ Change this password immediately after the first login. The setup page creates the account only if no admin exists.

## 👥 Roles

| Role | Can do |
|---|---|
| 🛠️ **Admin** | Users, departments, cohorts, subjects and teacher allocations, CSV import, attendance, alerts, reports and Moodle exports |
| 👩‍🏫 **Teacher** | Assigned classes, attendance marking, alerts and reports for assigned classes |
| 🎓 **Student** | Personal attendance dashboard, subject-wise attendance and profile/password management |

## 📄 CSV Formats

**Cohorts**
```csv
cohort_code,academic_session,department,semester,group_name
```

**Students**
```csv
username,full_name,email,roll_no,cohort_code,temp_password
```
`cohort_code` and `temp_password` may be omitted if a fallback cohort is selected. Ready-made templates are in the `samples/` folder.

## 📁 Project Structure

```text
CollegeAttendanceSystem/
├── assets/          # CSS and JavaScript
├── database/        # college_attendance.sql
├── includes/        # header, footer, bootstrap
├── samples/         # CSV templates
├── config.php       # Database settings
├── setup.php        # One-time admin creation
├── login.php  index.php  dashboard.php
├── attendance.php  alerts.php  reports.php  export.php
└── users.php  departments.php  cohorts.php  subjects.php  csv_import.php  profile.php
```

## ⚠️ Important Notes

- Import the SQL file only into a **fresh database**. It creates the schema and drops same-named tables if they already exist.
- The Moodle exports are CSV files formatted for Moodle upload workflows. This is **not** a live Moodle API connection.
- This is a local development/college project starter. Before public deployment, add HTTPS, production secrets, stronger account provisioning, backups, audit logging and a security review.

---

<div align="center">

Made with ❤️ for college attendance management

</div>