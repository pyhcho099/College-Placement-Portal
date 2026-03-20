-- ============================================================
-- College Placement Portal — Database Schema
-- File    : sql/schema.sql
-- DB Name : placement_portal
-- Tables  : 7 (users, students, companies, drives,
--             applications, rounds, results)
-- Usage   : Run this file in phpMyAdmin OR via:
--             mysql -u root -p < sql/schema.sql
--           OR simply browse to setup.php on localhost
-- ============================================================

CREATE DATABASE IF NOT EXISTS placement_portal
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE placement_portal;

-- ─── Drop in reverse dependency order ───────────────────────
DROP TABLE IF EXISTS results;
DROP TABLE IF EXISTS rounds;
DROP TABLE IF EXISTS applications;
DROP TABLE IF EXISTS drives;
DROP TABLE IF EXISTS companies;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS users;

-- ─── 1. users ───────────────────────────────────────────────
-- Central auth table. All three roles (admin, student, tpo)
-- have a row here. Students also have a row in `students`.
CREATE TABLE users (
    id          INT             NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100)    NOT NULL,
    email       VARCHAR(150)    NOT NULL,
    password    VARCHAR(255)    NOT NULL           COMMENT 'bcrypt hash — never plaintext',
    role        ENUM('admin','student','tpo')
                                NOT NULL
                                DEFAULT 'student'  COMMENT 'Controls dashboard routing',
    department  VARCHAR(60)     NOT NULL           COMMENT 'CS / IT / ECE / ME / EE / CE',
    created_at  TIMESTAMP       NOT NULL
                                DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ─── 2. students ────────────────────────────────────────────
-- Extended profile for role='student' users only.
-- user_id is both PK and FK (1-to-1 relationship).
CREATE TABLE students (
    user_id     INT                 NOT NULL,
    reg_no      VARCHAR(25)         NOT NULL           COMMENT 'College register number',
    cgpa        DECIMAL(4,2)        NOT NULL
                                    CHECK (cgpa BETWEEN 0.00 AND 10.00),
    backlogs    TINYINT UNSIGNED    NOT NULL DEFAULT 0 COMMENT 'Active backlog count',
    tenth_pct   DECIMAL(5,2)        NOT NULL           COMMENT 'Class 10 percentage',
    twelth_pct  DECIMAL(5,2)        NOT NULL           COMMENT 'Class 12 / Diploma percentage',
    skills      TEXT                                   COMMENT 'Comma-separated skill list',
    resume_path VARCHAR(255)                           COMMENT 'e.g. uploads/resumes/1_1234567890.pdf',
    updated_at  TIMESTAMP           NULL
                                    ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id),
    UNIQUE KEY uq_reg_no (reg_no),
    CONSTRAINT fk_students_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ─── 3. companies ───────────────────────────────────────────
-- Companies that participate in placement drives.
-- Eligibility criteria stored here for drive-level filtering.
CREATE TABLE companies (
    id           INT             NOT NULL AUTO_INCREMENT,
    name         VARCHAR(120)    NOT NULL,
    job_role     VARCHAR(100)    NOT NULL           COMMENT 'e.g. Software Engineer',
    package_lpa  DECIMAL(6,2)    NOT NULL           COMMENT 'CTC in Lakhs Per Annum',
    min_cgpa     DECIMAL(4,2)    NOT NULL DEFAULT 0.00,
    max_backlogs TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = zero backlogs allowed',
    description  TEXT                               COMMENT 'About the company',
    logo_path    VARCHAR(255)                       COMMENT 'uploads/logos/company_X.jpg',
    created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ─── 4. drives ──────────────────────────────────────────────
-- A recruitment drive is one company visiting on one date.
-- Status controls what students can do:
--   upcoming → visible, apply button disabled
--   ongoing  → visible, apply button active
--   closed   → visible but greyed out, apply disabled
CREATE TABLE drives (
    id             INT     NOT NULL AUTO_INCREMENT,
    company_id     INT     NOT NULL,
    drive_date     DATE    NOT NULL,
    venue          VARCHAR(200)    NOT NULL,
    last_apply_date DATE   NOT NULL           COMMENT 'Application deadline',
    status         ENUM('upcoming','ongoing','closed')
                           NOT NULL DEFAULT 'upcoming',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    CONSTRAINT fk_drives_company
        FOREIGN KEY (company_id) REFERENCES companies(id)
        ON DELETE RESTRICT   -- prevent deleting company if drives exist
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ─── 5. applications ────────────────────────────────────────
-- One row per student per drive.
-- The UNIQUE KEY prevents duplicate applications at DB level
-- (PHP also checks before inserting — DB is the last defence).
CREATE TABLE applications (
    id          INT     NOT NULL AUTO_INCREMENT,
    student_id  INT     NOT NULL COMMENT 'FK to users.id (role=student)',
    drive_id    INT     NOT NULL,
    status      ENUM('applied','shortlisted','rejected','placed')
                        NOT NULL DEFAULT 'applied',
    applied_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_application (student_id, drive_id),
    CONSTRAINT fk_applications_student
        FOREIGN KEY (student_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_applications_drive
        FOREIGN KEY (drive_id) REFERENCES drives(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ─── 6. rounds ──────────────────────────────────────────────
-- Interview rounds belonging to a drive.
-- Typical rounds: Aptitude → GD → Technical → HR
-- round_order controls display sequence.
CREATE TABLE rounds (
    id           INT             NOT NULL AUTO_INCREMENT,
    drive_id     INT             NOT NULL,
    round_name   VARCHAR(80)     NOT NULL COMMENT 'e.g. Aptitude Test, Technical Round',
    round_order  TINYINT         NOT NULL DEFAULT 1,
    round_date   DATE                     COMMENT 'Scheduled date (optional)',

    PRIMARY KEY (id),
    CONSTRAINT fk_rounds_drive
        FOREIGN KEY (drive_id) REFERENCES drives(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ─── 7. results ─────────────────────────────────────────────
-- Per-student result for each round of each drive they applied to.
-- A row is auto-created (status='pending') when admin adds a round,
-- for every existing applicant of that drive.
-- UNIQUE KEY prevents duplicate results for same application+round.
CREATE TABLE results (
    id             INT     NOT NULL AUTO_INCREMENT,
    application_id INT     NOT NULL,
    round_id       INT     NOT NULL,
    status         ENUM('pending','pass','fail')
                           NOT NULL DEFAULT 'pending',

    PRIMARY KEY (id),
    UNIQUE KEY uq_result (application_id, round_id),
    CONSTRAINT fk_results_application
        FOREIGN KEY (application_id) REFERENCES applications(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_results_round
        FOREIGN KEY (round_id) REFERENCES rounds(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ─── Verify ─────────────────────────────────────────────────
-- After import, run: SHOW TABLES;
-- Expected: 7 rows — applications, companies, drives,
--           results, rounds, students, users
