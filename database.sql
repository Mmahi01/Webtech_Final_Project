-- ============================================================
--  Job Portal — Shared Database Schema
--  Run this in phpMyAdmin or: mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS job_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE job_portal;

-- Users (all roles)
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(150)  NOT NULL,
    email         VARCHAR(191)  NOT NULL UNIQUE,
    password_hash VARCHAR(255)  NOT NULL,
    role          ENUM('employer','seeker','admin') NOT NULL DEFAULT 'seeker',
    file_path     VARCHAR(500)  DEFAULT NULL,   -- logo (employer) or resume (seeker)
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Employer extended profile
CREATE TABLE IF NOT EXISTS employer_profiles (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT          NOT NULL UNIQUE,
    company_name VARCHAR(200) NOT NULL,
    industry     VARCHAR(100) NOT NULL,
    description  TEXT,
    website      VARCHAR(300),
    verified     TINYINT(1)   NOT NULL DEFAULT 0,  -- v2: admin-verified badge
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seeker extended profile
CREATE TABLE IF NOT EXISTS seeker_profiles (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    user_id              INT          NOT NULL UNIQUE,
    headline             VARCHAR(200) NOT NULL,
    skills               TEXT,
    years_experience     TINYINT UNSIGNED DEFAULT 0,
    default_cover_letter TEXT DEFAULT NULL,         -- v2: quick-apply cover letter
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Job categories
CREATE TABLE IF NOT EXISTS categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Seed default categories
INSERT IGNORE INTO categories (name) VALUES
    ('Engineering'), ('Design'), ('Marketing'),
    ('Finance'), ('Sales'), ('Human Resources'),
    ('Customer Support'), ('Product Management'), ('Data Science'), ('Other');

-- Job listings
CREATE TABLE IF NOT EXISTS jobs (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    employer_id  INT          NOT NULL,
    category_id  INT          NOT NULL,
    title        VARCHAR(200) NOT NULL,
    description  TEXT         NOT NULL,
    requirements TEXT,
    salary_range VARCHAR(100),
    location     VARCHAR(150),
    job_type     ENUM('Full-time','Part-time','Remote') NOT NULL DEFAULT 'Full-time',
    deadline     DATE         NOT NULL,
    status       ENUM('active','closed') NOT NULL DEFAULT 'active',
    blind_review TINYINT(1)   NOT NULL DEFAULT 0,   -- v2: hide applicant names
    view_count   INT          NOT NULL DEFAULT 0,   -- v2: job view counter
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employer_id) REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Applications
CREATE TABLE IF NOT EXISTS applications (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    job_id       INT  NOT NULL,
    seeker_id    INT  NOT NULL,
    cover_letter TEXT,
    resume_path  VARCHAR(500),
    status       ENUM('Submitted','Reviewed','Shortlisted','Interviewed','Rejected') NOT NULL DEFAULT 'Submitted',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_application (job_id, seeker_id),
    FOREIGN KEY (job_id)    REFERENCES jobs(id)  ON DELETE CASCADE,
    FOREIGN KEY (seeker_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Saved / bookmarked jobs
CREATE TABLE IF NOT EXISTS saved_jobs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT  NOT NULL,
    job_id     INT  NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_saved (user_id, job_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id)  REFERENCES jobs(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- v2: Interview scheduling
CREATE TABLE IF NOT EXISTS interviews (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT      NOT NULL UNIQUE,
    scheduled_at   DATETIME NOT NULL,
    notes          TEXT,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- v2: Employer ratings (seekers rate employers)
CREATE TABLE IF NOT EXISTS employer_ratings (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    employer_id INT          NOT NULL,
    seeker_id   INT          NOT NULL,
    rating      TINYINT      NOT NULL CHECK(rating BETWEEN 1 AND 5),
    review      VARCHAR(500) DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rating (employer_id, seeker_id),
    FOREIGN KEY (employer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (seeker_id)   REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- v2: Saved searches / job alerts
CREATE TABLE IF NOT EXISTS saved_searches (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT          NOT NULL,
    label        VARCHAR(100) NOT NULL,
    filters_json TEXT         NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Default admin account  (password: Admin@1234)
INSERT IGNORE INTO users (name, email, password_hash, role)
VALUES ('Administrator', 'admin@jobportal.com',
        '$2y$12$OPoPYTVPkT4Ek1geCcV7hezEoyjcb1yz/AmZsgufHHr4Avs0rbR02', 'admin');

-- FIX: Correct the admin password hash (was a broken placeholder, now matches Admin@1234)
-- Run this if you already imported the database and the admin can't log in:
UPDATE users
SET password_hash = '$2y$12$OPoPYTVPkT4Ek1geCcV7hezEoyjcb1yz/AmZsgufHHr4Avs0rbR02'
WHERE email = 'admin@jobportal.com' AND role = 'admin';
