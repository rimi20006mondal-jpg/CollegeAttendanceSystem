-- Course materials (Moodle-style). Safe to run on an existing database:
-- it only CREATES a new table and never drops anything.
CREATE TABLE IF NOT EXISTS course_materials (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  subject_cohort_id INT NOT NULL,              -- the class (subject + cohort) this material belongs to
  teacher_id        INT NOT NULL,              -- teacher who posted it
  title             VARCHAR(150) NOT NULL,
  description       TEXT NULL,
  file_name         VARCHAR(255) NULL,         -- original file name shown to users
  stored_name       VARCHAR(100) NULL,         -- random name on disk
  file_size         INT UNSIGNED NULL,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cm_class (subject_cohort_id),
  KEY idx_cm_teacher (teacher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
