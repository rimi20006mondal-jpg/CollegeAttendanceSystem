CREATE DATABASE IF NOT EXISTS college_attendance CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE college_attendance;
-- Safe for an existing installation: existing tables and records are not dropped.

CREATE TABLE IF NOT EXISTS departments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(20) NOT NULL UNIQUE,
 name VARCHAR(180) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cohorts (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 cohort_code VARCHAR(80) NOT NULL UNIQUE,
 academic_session VARCHAR(30) NOT NULL,
 department VARCHAR(20) NOT NULL,
 semester TINYINT UNSIGNED NOT NULL,
 group_name VARCHAR(30) NOT NULL DEFAULT 'G1',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_cohort_department(department),
 CONSTRAINT fk_cohort_department FOREIGN KEY (department) REFERENCES departments(code) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(40) NOT NULL UNIQUE,
 full_name VARCHAR(150) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','teacher','student') NOT NULL DEFAULT 'student',
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 cohort_id INT UNSIGNED NULL,
 roll_no VARCHAR(50) NULL UNIQUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_users_role_status(role,status),
 CONSTRAINT fk_user_cohort FOREIGN KEY (cohort_id) REFERENCES cohorts(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS subjects (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 subject_code VARCHAR(40) NOT NULL UNIQUE,
 subject_name VARCHAR(180) NOT NULL,
 department VARCHAR(20) NOT NULL,
 semester TINYINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_subject_department FOREIGN KEY (department) REFERENCES departments(code) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS subject_cohorts (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 subject_id INT UNSIGNED NOT NULL,
 cohort_id INT UNSIGNED NOT NULL,
 teacher_id INT UNSIGNED NULL,
 UNIQUE KEY uq_subject_cohort(subject_id,cohort_id),
 CONSTRAINT fk_sc_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
 CONSTRAINT fk_sc_cohort FOREIGN KEY (cohort_id) REFERENCES cohorts(id) ON DELETE CASCADE,
 CONSTRAINT fk_sc_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS attendance (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 student_id INT UNSIGNED NOT NULL,
 subject_id INT UNSIGNED NOT NULL,
 attendance_date DATE NOT NULL,
 status ENUM('present','absent','late') NOT NULL DEFAULT 'absent',
 marked_by INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_attendance_student_subject_date(student_id,subject_id,attendance_date),
 INDEX idx_attendance_date(attendance_date),
 INDEX idx_attendance_subject(subject_id),
 CONSTRAINT fk_att_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_att_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
 CONSTRAINT fk_att_marker FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
