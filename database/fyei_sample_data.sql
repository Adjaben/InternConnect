-- ============================================================
-- FYEI Sample / Seed Data
-- Run after fyei_schema.sql
-- Demo password for all FYEI staff: Fyei@123
-- ============================================================

USE internlink;

INSERT INTO fyei_settings (setting_key, setting_value) VALUES
('sla_aging_days', '10'),
('fyef_intake_open', '1'),
('ocif_intake_open', '1'),
('dashboard_cache_ttl_seconds', '180')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- FYEI staff users
INSERT INTO users (email, password_hash, role, first_name, last_name, email_verified, is_active)
VALUES
('superadmin@fyei.local', '$2y$10$5aH48IKQVedafJCQsPAAF.MQD2Wkgtoolyu3P1LU45ol48bkPN4nG', 'super_admin', 'Ama', 'Super', 1, 1),
('pa1@fyei.local', '$2y$10$5aH48IKQVedafJCQsPAAF.MQD2Wkgtoolyu3P1LU45ol48bkPN4nG', 'project_analyst', 'Kwesi', 'Mensah', 1, 1),
('pa2@fyei.local', '$2y$10$5aH48IKQVedafJCQsPAAF.MQD2Wkgtoolyu3P1LU45ol48bkPN4nG', 'project_analyst', 'Akua', 'Boateng', 1, 1),
('ca1@fyei.local', '$2y$10$5aH48IKQVedafJCQsPAAF.MQD2Wkgtoolyu3P1LU45ol48bkPN4nG', 'credit_analyst', 'Yaw', 'Asante', 1, 1),
('ca2@fyei.local', '$2y$10$5aH48IKQVedafJCQsPAAF.MQD2Wkgtoolyu3P1LU45ol48bkPN4nG', 'credit_analyst', 'Efua', 'Owusu', 1, 1);

-- Resolve staff IDs
SET @sa  := (SELECT id FROM users WHERE email = 'superadmin@fyei.local' LIMIT 1);
SET @pa1 := (SELECT id FROM users WHERE email = 'pa1@fyei.local' LIMIT 1);
SET @pa2 := (SELECT id FROM users WHERE email = 'pa2@fyei.local' LIMIT 1);
SET @ca1 := (SELECT id FROM users WHERE email = 'ca1@fyei.local' LIMIT 1);
SET @ca2 := (SELECT id FROM users WHERE email = 'ca2@fyei.local' LIMIT 1);

-- Sample applications across funnel / funds / analysts
INSERT INTO fyei_applications (
    reference_code, applicant_name, applicant_email, applicant_phone, business_name, fund,
    is_disqualified, application_status, otp_verified, stage1_passed, stage2_submitted,
    current_tab_index, total_tabs, project_analyst_id, credit_analyst_id,
    evaluation_score, rejection_reason, interview_at, interview_status,
    in_pre_disbursement, in_post_disbursement, status_changed_at, applied_at
) VALUES
-- Started / early funnel
('FYEI-2026-001', 'Kofi Darko', 'kofi.darko@example.com', '0241110001', 'Darko Agro Ltd', 'FYEF',
 0, 'started', 0, 0, 0, 1, 8, NULL, NULL, NULL, 'none', NULL, 'none', 0, 0,
 DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
('FYEI-2026-002', 'Abena Sarpong', 'abena.s@example.com', '0241110002', 'Sarpong Crafts', 'OCIF',
 0, 'started', 1, 0, 0, 3, 8, NULL, NULL, NULL, 'none', NULL, 'none', 0, 0,
 DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
-- Stage 1 passed
('FYEI-2026-003', 'Kojo Appiah', 'kojo.a@example.com', '0241110003', 'Appiah Logistics', 'FYEF',
 0, 'stage1_passed', 1, 1, 0, 7, 8, @pa1, NULL, NULL, 'none', NULL, 'none', 0, 0,
 DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY)),
-- Stage 2 submitted / under review
('FYEI-2026-004', 'Mena Tetteh', 'mena.t@example.com', '0241110004', 'Tetteh Foods', 'FYEF',
 1, 'under_review', 1, 1, 1, 8, 8, @pa1, NULL, NULL, 'none', NULL, 'none', 0, 0,
 DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY)),
('FYEI-2026-005', 'Nana Yeboah', 'nana.y@example.com', '0241110005', 'Yeboah Tech', 'OCIF',
 1, 'under_review', 1, 1, 1, 8, 8, @pa2, NULL, NULL, 'none', NULL, 'none', 0, 0,
 DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 15 DAY)),
-- Evaluated / under assessment
('FYEI-2026-006', 'Serwaa Antwi', 'serwaa.a@example.com', '0241110006', 'Antwi Fashion', 'FYEF',
 2, 'under_assessment', 1, 1, 1, 8, 8, @pa1, @ca1, 62.00, 'none',
 DATE_ADD(NOW(), INTERVAL 3 DAY), 'scheduled', 0, 0,
 DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 25 DAY)),
('FYEI-2026-007', 'Fiifi Mensah', 'fiifi.m@example.com', '0241110007', 'Mensah Motors', 'OCIF',
 2, 'under_assessment', 1, 1, 1, 8, 8, @pa2, @ca2, 55.00, 'none',
 DATE_SUB(NOW(), INTERVAL 1 DAY), 'completed', 0, 0,
 DATE_SUB(NOW(), INTERVAL 14 DAY), DATE_SUB(NOW(), INTERVAL 30 DAY)),
-- Approved + disbursement
('FYEI-2026-008', 'Adwoa Frimpong', 'adwoa.f@example.com', '0241110008', 'Frimpong Retail', 'FYEF',
 4, 'approved', 1, 1, 1, 8, 8, @pa1, @ca1, 78.00, 'none',
 DATE_SUB(NOW(), INTERVAL 10 DAY), 'completed', 1, 0,
 DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 40 DAY)),
('FYEI-2026-009', 'Kwabena Osei', 'kwabena.o@example.com', '0241110009', 'Osei Energy', 'OCIF',
 4, 'approved', 1, 1, 1, 8, 8, @pa2, @ca1, 71.00, 'none',
 DATE_SUB(NOW(), INTERVAL 20 DAY), 'completed', 0, 1,
 DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 50 DAY)),
-- Rejected variants
('FYEI-2026-010', 'Esi Lamptey', 'esi.l@example.com', '0241110010', 'Lamptey Farms', 'FYEF',
 3, 'rejected', 1, 0, 0, 2, 8, NULL, NULL, NULL, 'age_fund_gate', NULL, 'none', 0, 0,
 DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY)),
('FYEI-2026-011', 'Papa Addo', 'papa.a@example.com', '0241110011', 'Addo Services', 'OCIF',
 3, 'rejected', 1, 1, 0, 6, 8, NULL, NULL, NULL, 'stage1_business_criteria', NULL, 'none', 0, 0,
 DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 11 DAY)),
('FYEI-2026-012', 'Afia Nyarko', 'afia.n@example.com', '0241110012', 'Nyarko Design', 'FYEF',
 3, 'rejected', 1, 1, 1, 8, 8, @pa1, NULL, 38.00, 'evaluation_score_below_45', NULL, 'none', 0, 0,
 DATE_SUB(NOW(), INTERVAL 11 DAY), DATE_SUB(NOW(), INTERVAL 22 DAY)),
('FYEI-2026-013', 'Kojo Blankson', 'kojo.b@example.com', '0241110013', 'Blankson Trade', 'OCIF',
 3, 'rejected', 1, 1, 1, 8, 8, @pa2, @ca2, 60.00, 'credit_decline', NULL, 'none', 0, 0,
 DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 28 DAY)),
-- Deferred
('FYEI-2026-014', 'Maame Dufie', 'maame.d@example.com', '0241110014', 'Dufie Health', 'FYEF',
 5, 'deferred', 1, 1, 1, 8, 8, @pa1, @ca1, 58.00, 'none', NULL, 'none', 0, 0,
 DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY));

-- Evaluations
INSERT INTO fyei_evaluations (application_id, project_analyst_id, score, notes, evaluated_at)
SELECT id, project_analyst_id, evaluation_score, 'Seed evaluation', status_changed_at
FROM fyei_applications
WHERE evaluation_score IS NOT NULL AND project_analyst_id IS NOT NULL;

-- Open issues (Credit → Project)
INSERT INTO fyei_issues (application_id, raised_by_id, awaiting_user_id, title, body, status, raised_at)
SELECT a.id, a.credit_analyst_id, a.project_analyst_id,
       'Clarify revenue projections', 'Please upload updated 12-month cashflow.', 'open',
       DATE_SUB(NOW(), INTERVAL 4 DAY)
FROM fyei_applications a
WHERE a.reference_code = 'FYEI-2026-006';

INSERT INTO fyei_issues (application_id, raised_by_id, awaiting_user_id, title, body, status, raised_at)
SELECT a.id, a.credit_analyst_id, a.project_analyst_id,
       'Site visit photos missing', 'Awaiting storefront photos from PA follow-up.', 'open',
       DATE_SUB(NOW(), INTERVAL 12 DAY)
FROM fyei_applications a
WHERE a.reference_code = 'FYEI-2026-007';

-- Disbursement checklist items for approved apps
INSERT INTO fyei_disbursement_items (application_id, stage, item_key, item_label, is_complete)
SELECT id, 'pre', 'offer_letter', 'Offer letter', 1 FROM fyei_applications WHERE reference_code = 'FYEI-2026-008'
UNION ALL
SELECT id, 'pre', 'esrm', 'ESRM clearance', 0 FROM fyei_applications WHERE reference_code = 'FYEI-2026-008'
UNION ALL
SELECT id, 'post', 'quarterly_stock', 'Quarterly stock report', 1 FROM fyei_applications WHERE reference_code = 'FYEI-2026-009'
UNION ALL
SELECT id, 'post', 'mgmt_accounts', 'Semi-annual management accounts', 0 FROM fyei_applications WHERE reference_code = 'FYEI-2026-009';
