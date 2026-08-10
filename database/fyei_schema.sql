-- ============================================================
-- FYEI Foundation Schema (additive — InternLink option B)
-- Run after database/schema.sql
-- ============================================================

USE internlink;

-- Extend user roles for FYEI staff (keep existing roles)
ALTER TABLE users
  MODIFY COLUMN role ENUM(
    'student',
    'company',
    'admin',
    'super_admin',
    'project_analyst',
    'credit_analyst'
  ) NOT NULL DEFAULT 'student';

-- ------------------------------------------------------------
-- FYEI settings (SLA, portal gates)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fyei_settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value TEXT DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Credit facility applications (FYEI domain)
-- is_disqualified mirrors PRD status codes; Approved = 4
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fyei_applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference_code VARCHAR(40) NOT NULL UNIQUE,
    applicant_name VARCHAR(200) NOT NULL,
    applicant_email VARCHAR(255) NOT NULL,
    applicant_phone VARCHAR(40) DEFAULT NULL,
    business_name VARCHAR(255) NOT NULL,
    fund ENUM('FYEF','OCIF') NOT NULL,
    -- Status pipeline
    is_disqualified TINYINT NOT NULL DEFAULT 0 COMMENT '0=in progress,1=under review,2=under assessment,3=rejected,4=approved,5=deferred',
    application_status VARCHAR(50) NOT NULL DEFAULT 'started',
    -- Funnel flags
    otp_verified TINYINT(1) NOT NULL DEFAULT 0,
    stage1_passed TINYINT(1) NOT NULL DEFAULT 0,
    stage2_submitted TINYINT(1) NOT NULL DEFAULT 0,
    -- Wizard navigation (continuous Stage1+Stage2 index)
    current_tab_index INT UNSIGNED NOT NULL DEFAULT 1,
    total_tabs INT UNSIGNED NOT NULL DEFAULT 8,
    -- Assignments
    project_analyst_id INT UNSIGNED DEFAULT NULL,
    credit_analyst_id INT UNSIGNED DEFAULT NULL,
    -- Scoring / rejection
    evaluation_score DECIMAL(5,2) DEFAULT NULL,
    rejection_reason ENUM(
        'none',
        'age_fund_gate',
        'stage1_business_criteria',
        'evaluation_score_below_45',
        'credit_decline'
    ) NOT NULL DEFAULT 'none',
    -- Interview / site visit
    interview_at DATETIME DEFAULT NULL,
    interview_status ENUM('none','scheduled','completed','cancelled') NOT NULL DEFAULT 'none',
    -- Disbursement pipeline flags
    in_pre_disbursement TINYINT(1) NOT NULL DEFAULT 0,
    in_post_disbursement TINYINT(1) NOT NULL DEFAULT 0,
    -- Timestamps for aging
    status_changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_fyei_app_pa FOREIGN KEY (project_analyst_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_fyei_app_ca FOREIGN KEY (credit_analyst_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_fyei_fund_status (fund, application_status),
    INDEX idx_fyei_is_disq (is_disqualified),
    INDEX idx_fyei_pa (project_analyst_id),
    INDEX idx_fyei_ca (credit_analyst_id),
    INDEX idx_fyei_applied (applied_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fyei_evaluations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    project_analyst_id INT UNSIGNED NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    notes TEXT DEFAULT NULL,
    evaluated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_fyei_eval_app FOREIGN KEY (application_id) REFERENCES fyei_applications(id) ON DELETE CASCADE,
    CONSTRAINT fk_fyei_eval_pa FOREIGN KEY (project_analyst_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_fyei_eval_pa (project_analyst_id, evaluated_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fyei_issues (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    raised_by_id INT UNSIGNED NOT NULL COMMENT 'Credit Analyst',
    awaiting_user_id INT UNSIGNED NOT NULL COMMENT 'usually Project Analyst',
    title VARCHAR(255) NOT NULL,
    body TEXT DEFAULT NULL,
    status ENUM('open','resolved') NOT NULL DEFAULT 'open',
    raised_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME DEFAULT NULL,
    CONSTRAINT fk_fyei_issue_app FOREIGN KEY (application_id) REFERENCES fyei_applications(id) ON DELETE CASCADE,
    CONSTRAINT fk_fyei_issue_raiser FOREIGN KEY (raised_by_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_fyei_issue_await FOREIGN KEY (awaiting_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_fyei_issues_open (status, awaiting_user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fyei_disbursement_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    stage ENUM('pre','post') NOT NULL,
    item_key VARCHAR(100) NOT NULL,
    item_label VARCHAR(255) NOT NULL,
    is_complete TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_fyei_disb_app FOREIGN KEY (application_id) REFERENCES fyei_applications(id) ON DELETE CASCADE,
    INDEX idx_fyei_disb_stage (application_id, stage)
) ENGINE=InnoDB;

-- Optional aggregate cache for dashboard performance (PRD NFR)
CREATE TABLE IF NOT EXISTS fyei_dashboard_cache (
    cache_key VARCHAR(150) NOT NULL PRIMARY KEY,
    payload_json JSON NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
