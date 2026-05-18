-- ============================================================
--  Job Portal v2 — Feature Update Migration
--  Run AFTER the original database.sql
-- ============================================================

USE job_portal;

-- ── Blind review mode on jobs (Employer Workflow) ─────────────
ALTER TABLE jobs
    ADD COLUMN blind_review   TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN view_count     INT        NOT NULL DEFAULT 0;

-- ── Verified badge on employer profiles ──────────────────────
ALTER TABLE employer_profiles
    ADD COLUMN verified TINYINT(1) NOT NULL DEFAULT 0;

-- ── Default cover letter on seeker profile (Quick Apply) ─────
ALTER TABLE seeker_profiles
    ADD COLUMN default_cover_letter TEXT DEFAULT NULL;

-- ── Interview scheduling ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS interviews (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT      NOT NULL UNIQUE,
    scheduled_at   DATETIME NOT NULL,
    notes          TEXT,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Extend application status to include Interviewed
ALTER TABLE applications
    MODIFY COLUMN status
    ENUM('Submitted','Reviewed','Shortlisted','Interviewed','Rejected')
    NOT NULL DEFAULT 'Submitted';

-- ── Employer ratings by seekers ───────────────────────────────
CREATE TABLE IF NOT EXISTS employer_ratings (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    employer_id INT            NOT NULL,
    seeker_id   INT            NOT NULL,
    rating      TINYINT        NOT NULL CHECK(rating BETWEEN 1 AND 5),
    review      VARCHAR(500)   DEFAULT NULL,
    created_at  DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rating (employer_id, seeker_id),
    FOREIGN KEY (employer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (seeker_id)   REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Saved searches (Job Alert) ────────────────────────────────
CREATE TABLE IF NOT EXISTS saved_searches (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT          NOT NULL,
    label        VARCHAR(100) NOT NULL,
    filters_json TEXT         NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
