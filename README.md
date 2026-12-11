 <div align="center">

# 🎓 College Attendance Management System

**A role-based attendance platform for colleges: mark, track, manage course materials and report attendance in one place.**

![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-Charts-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)
![XAMPP](https://img.shields.io/badge/XAMPP-Local%20Server-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)

</div>

---

## ✨ Overview

A role-based college attendance application built with **PHP 8, MySQL, Bootstrap 5 and Chart.js**. The system provides separate dashboards for administrators, teachers and students.

It includes attendance management, academic structure management, course material sharing, student attendance tracking and Excel-compatible attendance exports. The interface features a responsive purple-gradient sidebar, dashboard cards, charts, modern forms and tables.

## 🚀 Key Features

| Feature | Description |
|---|---|
| 🔐 **Role-based login** | Admin, Teacher and Student access with CSRF protection and hashed passwords |
| 📊 **Admin dashboard** | Attendance trend chart, department chart and low-attendance list |
| 🏫 **Academic structure** | Departments, Cohorts, Subjects and Subject → Cohort → Teacher allocation |
| ✅ **Daily attendance** | Present / Absent / Late with live counters; teachers mark only their assigned classes |
| 🎯 **Student dashboard** | Overall attendance ring, subject-wise percentages and classes that can still be missed |
| 📋 **Excel-style attendance sheet** | Student attendance records displayed in a spreadsheet-style table |
| 🔎 **Subject-wise attendance filter** | Filter the attendance sheet by subject or view all subjects |
| 📥 **Excel-compatible export** | Export filtered attendance records as CSV files that can be opened in Microsoft Excel |
| 📚 **Course Materials** | Course material management and access through the Course Materials section |
| 📂 **Protected file downloads** | Permission-controlled access to uploaded course materials through `download.php` |
| 🔒 **Upload directory protection** | `.htaccess` protection for the uploaded materials directory |
| ⚠️ **Smart alerts** | Low-attendance alerts with an adjustable threshold (default 75%) |
| 📥 **Bulk CSV import** | Cohorts and students, with error report and downloadable templates |
| 📤 **Reports & exports** | Date-range reports, standard CSV export and Moodle-ready CSV exports |
| 👤 **Profile** | Profile and password management |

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
    E --> E5[Manage academic course materials]

    F --> F1[View assigned classes]
    F1 --> F2[Mark Present / Absent / Late]
    F --> F3[Access course materials]
    F --> F4[View alerts and reports for assigned classes]
    F --> F5[Upload and manage course materials]

    G --> G1[Overall attendance percentage]
    G --> G2[Subject-wise attendance percentages]
    G --> G3[Excel-style attendance sheet]
    G3 --> G4[Filter records by subject]
    G3 --> G5[Export attendance as CSV]
    G --> G6[Access course materials]

    F2 --> H[(🗄️ MySQL Database)]
    E1 --> H
    E2 --> H
    E3 --> H
    E4 --> H
    E5 --> I[(📁 Protected Materials Storage)]
    F5 --> I
    F3 --> I
    G6 --> I

    H --> G1
    H --> G2
    H --> G3
    I --> J[🔐 Permission-controlled download]
    J --> F3
    J --> G6

    classDef start fill:#7c3aed,stroke:#4c1d95,color:#fff
    classDef admin fill:#ede9fe,stroke:#7c3aed,color:#3b0764
    classDef teacher fill:#dbeafe,stroke:#2563eb,color:#1e3a8a
    classDef student fill:#dcfce7,stroke:#16a34a,color:#14532d
    classDef db fill:#fef3c7,stroke:#d97706,color:#78350f
    class A,B start
    class E,E1,E2,E3,E4,E5 admin
    class F,F1,F2,F3,F4,F5 teacher
    class G,G1,G2,G3,G4,G5,G6 student
    class H,I,J db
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
    S6 --> S7[📂 Add Course Materials]
    S7 --> S8([✅ Mark Attendance])

    classDef step fill:#ede9fe,stroke:#7c3aed,color:#3b0764
    classDef done fill:#7c3aed,stroke:#4c1d95,color:#fff
    class S1,S2,S3,S4,S5,S6,S7 step
    class S8 done
```

---

## 🔄 Attendance Lifecycle

```mermaid
flowchart TD
    T1[Teacher selects class and date] --> T2[Marks Present / Absent / Late]
    T2 --> T3[(Saved to database)]
    T3 --> T4[Attendance percentage recalculated]
    T4 --> T5{Below threshold?}
    T5 -- Yes --> T6[⚠️ Low-attendance alert]
    T5 -- No --> T7[👍 Student stays on track]

    T3 --> T8[Student dashboard updated]
    T8 --> T9[Subject-wise attendance sheet]
    T9 --> T10[Filter attendance by subject]
    T10 --> T11[Export selected records as CSV]

    T6 --> T12[📤 Reports and Moodle export]
    T7 --> T12

    classDef warn fill:#fee2e2,stroke:#dc2626,color:#7f1d1d
    classDef ok fill:#dcfce7,stroke:#16a34a,color:#14532d
    class T6 warn
    class T7 ok
```

---

## 📚 Course Materials Workflow

```mermaid
flowchart TD
    A[Teacher or Admin manages course materials] --> B[Upload material]
    B --> C[(Protected uploads/materials directory)]
    C --> D[Material linked to subject and class]
    E[Student or Teacher opens Course Materials] --> F[Select material]
    F --> G[download.php checks access permissions]
    G --> H{Authorized user?}
    H -- No --> I[Access denied]
    H -- Yes --> J[Open or download file]
    C --> G

    classDef safe fill:#dcfce7,stroke:#16a34a,color:#14532d
    classDef denied fill:#fee2e2,stroke:#dc2626,color:#7f1d1d
    class J safe
    class I denied
```

---

## 📊 Student Attendance Sheet

The student dashboard includes an Excel-style attendance sheet designed to make attendance records easier to view and analyze.

Features include:

- Displays attendance dates, subject codes, subject names and attendance statuses.
- Provides a subject dropdown to filter records by a selected subject.
- Supports viewing attendance records across all subjects.
- Automatically updates the total class count and attendance percentage.
- Displays separate counts for Present, Late and Absent.
- Provides an **Export to Excel (CSV)** option for downloading the currently displayed records.
- The exported CSV file can be opened in Microsoft Excel.

**Attendance calculation:** Present and Late are counted as attended classes, while Absent is counted separately.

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
| 🛠️ **Admin** | Users, departments, cohorts, subjects, teacher allocations, CSV import, attendance, course material management, alerts, reports and Moodle exports |
| 👩‍🏫 **Teacher** | View assigned classes, mark attendance, access and manage course materials, alerts and reports for assigned classes |
| 🎓 **Student** | Personal attendance dashboard, subject-wise attendance, spreadsheet-style attendance records, subject filtering, CSV export, course material access and profile/password management |

---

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

---

## 📁 Project Structure

```text
CollegeAttendanceSystem/
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── app.js
│
├── database/
│   └── college_attendance.sql
│
├── includes/
│   ├── bootstrap.php
│   ├── header.php
│   └── footer.php
│
├── samples/
│   └── CSV templates
│
├── uploads/
│   └── materials/
│       └── .htaccess
│
├── config.php
├── setup.php
├── index.php
├── login.php
├── dashboard.php
├── attendance.php
├── materials.php
├── download.php
├── alerts.php
├── reports.php
├── export.php
├── users.php
├── departments.php
├── cohorts.php
├── subjects.php
├── csv_import.php
└── profile.php
```

---

## 🔐 Security and File Access

- Passwords are stored using password hashing.
- CSRF protection is used for supported form submissions.
- Role-based access restricts administrative, teacher and student functions.
- Course material downloads are handled through `download.php`, which checks whether the logged-in user is allowed to access the requested material.
- The `uploads/materials/` directory includes an `.htaccess` protection file.
- Uploaded files are served through the application's permission-checking download mechanism rather than relying on unrestricted direct file access.

---

## ⚠️ Important Notes

- Import the SQL file only into a **fresh database**. It creates the schema and drops same-named tables if they already exist.
- Student attendance export is an Excel-compatible CSV export, not a native `.xlsx` workbook.
- The Moodle exports are CSV files formatted for Moodle upload workflows. This is **not** a live Moodle API connection.
- This is a local development/college project starter. Before public deployment, add HTTPS, production secrets, stronger account provisioning, backups, audit logging and a security review.

---

<div align="center">

**🎓 College Attendance Management System**

*Making campus attendance management smarter, simpler and more organized.*

</div>