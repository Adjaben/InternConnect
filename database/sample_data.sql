-- ============================================================
-- InternLink Sample Data
-- ============================================================

USE internlink;

-- Education levels
INSERT INTO education_levels (name, sort_order) VALUES
('High School', 1),
('Diploma', 2),
('Associate Degree', 3),
('Bachelor''s Degree', 4),
('Master''s Degree', 5),
('PhD', 6);

-- Application statuses
INSERT INTO application_statuses (name, label, color, sort_order) VALUES
('pending', 'Pending Review', '#ffc107', 1),
('under_review', 'Under Review', '#0dcaf0', 2),
('shortlisted', 'Shortlisted', '#0d6efd', 3),
('accepted', 'Accepted', '#198754', 4),
('rejected', 'Rejected', '#dc3545', 5),
('withdrawn', 'Withdrawn', '#6c757d', 6);

-- Industries
INSERT INTO industries (name) VALUES
('Technology'),
('Finance'),
('Healthcare'),
('Education'),
('Marketing'),
('Engineering'),
('Design'),
('Telecommunications'),
('Agriculture'),
('Architecture'),
('Law'),
('Economics'),
('Social work'),
('Energy');

-- Skills
INSERT INTO skills (name, category) VALUES
('PHP', 'programming'),
('JavaScript', 'programming'),
('Python', 'programming'),
('Java', 'programming'),
('SQL', 'technical'),
('MySQL', 'technical'),
('HTML', 'technical'),
('CSS', 'technical'),
('React', 'programming'),
('Node.js', 'programming'),
('Git', 'technical'),
('UI/UX Design', 'technical'),
('Data Analysis', 'technical'),
('Machine Learning', 'technical'),
('Communication', 'soft'),
('Teamwork', 'soft'),
('Problem Solving', 'soft'),
('Leadership', 'soft'),
('Time Management', 'soft'),
('Critical Thinking', 'soft');

-- Interests
INSERT INTO interests (name) VALUES
('Web Development'),
('Mobile Development'),
('Artificial Intelligence'),
('Cybersecurity'),
('Cloud Computing'),
('Product Management'),
('Digital Marketing'),
('Data Science'),
('Software Engineering'),
('FinTech');

-- Admin user (password: Admin@123)
INSERT INTO users (email, password_hash, role, first_name, last_name, email_verified, is_active)
VALUES (
    'admin@internlink.com',
    '$2y$10$NshXkvv/OhT0F3i4.Dh2NOInMQMu.6oOdMiewPTcTS3ZY7Q6nPxbi',
    'admin',
    'System',
    'Admin',
    1,
    1
);

-- Sample students (password: Student@123 for all)
INSERT INTO users (
    email, password_hash, role, first_name, last_name, phone, location, nationality,
    university, degree, education_level_id, expected_graduation_year, gpa,
    experience_years, experience_summary, bio, portfolio_url, linkedin_url, github_url,
    preferred_locations, preferred_job_types, availability, email_verified, is_active
) VALUES
(
    'ama.mensah@example.com',
    '$2y$10$5VV2lViksyAIGQoaDcNyX.yYZUPfTv3PUJ.ODvrAhVm2adwi1Qkvi',
    'student', 'Ama', 'Mensah', '+233241111111', 'Accra', 'Ghanaian',
    'University of Ghana', 'Computer Science', 4, 2026, 3.65,
    1.0, 'Built campus web apps and freelance PHP projects.',
    'Aspiring full-stack developer passionate about education tech.',
    'https://ama.dev', 'https://linkedin.com/in/amamensah', 'https://github.com/amamensah',
    'Accra,Remote', 'internship,remote,hybrid', 'flexible', 1, 1
),
(
    'kwame.boateng@example.com',
    '$2y$10$5VV2lViksyAIGQoaDcNyX.yYZUPfTv3PUJ.ODvrAhVm2adwi1Qkvi',
    'student', 'Kwame', 'Boateng', '+233242222222', 'Kumasi', 'Ghanaian',
    'KNUST', 'Information Technology', 4, 2027, 3.40,
    0.5, 'Interned at a local ISP helpdesk.',
    'Interested in networking and cybersecurity.',
    NULL, 'https://linkedin.com/in/kwameboateng', 'https://github.com/kwameb',
    'Kumasi,Accra', 'internship,full_time', '1_month', 1, 1
),
(
    'efua.asante@example.com',
    '$2y$10$5VV2lViksyAIGQoaDcNyX.yYZUPfTv3PUJ.ODvrAhVm2adwi1Qkvi',
    'student', 'Efua', 'Asante', '+233243333333', 'Tema', 'Ghanaian',
    'Ashesi University', 'Business Administration', 4, 2026, 3.80,
    1.5, 'Marketing assistant for a retail brand.',
    'Looking for product and digital marketing internships.',
    'https://efua.portfolio', 'https://linkedin.com/in/efuaasante', NULL,
    'Tema,Accra,Remote', 'internship,hybrid,part_time', 'immediate', 1, 1
);

-- Student skills & interests
INSERT INTO user_skills (user_id, skill_id, proficiency) VALUES
(2, 1, 'advanced'), (2, 2, 'intermediate'), (2, 5, 'advanced'),
(2, 7, 'expert'), (2, 8, 'advanced'), (2, 15, 'advanced'),
(3, 3, 'intermediate'), (3, 5, 'intermediate'), (3, 11, 'intermediate'),
(3, 17, 'advanced'),
(4, 15, 'expert'), (4, 16, 'advanced'), (4, 18, 'intermediate'), (4, 12, 'intermediate');

INSERT INTO user_interests (user_id, interest_id) VALUES
(2, 1), (2, 9), (2, 5),
(3, 4), (3, 9),
(4, 7), (4, 6);

INSERT INTO user_preferred_industries (user_id, industry_id) VALUES
(2, 1), (2, 8),
(3, 1), (3, 8),
(4, 5), (4, 2);

-- Company users (password: Company@123)
INSERT INTO users (email, password_hash, role, first_name, last_name, phone, location, email_verified, is_active)
VALUES
('hr@techghana.com', '$2y$10$NhVa5gYd7r9qS3KspkQI9.Ld16xfVJj2fVwszGBvMwBgaMigdab/O', 'company', 'Akosua', 'Owusu', '+233301111111', 'Accra', 1, 1),
('careers@finhub.gh', '$2y$10$NhVa5gYd7r9qS3KspkQI9.Ld16xfVJj2fVwszGBvMwBgaMigdab/O', 'company', 'Yaw', 'Addo', '+233302222222', 'Accra', 1, 1),
('jobs@designlab.io', '$2y$10$NhVa5gYd7r9qS3KspkQI9.Ld16xfVJj2fVwszGBvMwBgaMigdab/O', 'company', 'Abena', 'Serwaa', '+233303333333', 'Remote', 1, 1);

INSERT INTO companies (
    user_id, company_name, slug, industry_id, description, website, email, phone,
    location, size_range, founded_year, is_verified, is_active, hiring_rate, total_hires, total_applications_received
) VALUES
(5, 'TechGhana Solutions', 'techghana-solutions', 1,
 'Leading software company building digital products across West Africa.',
 'https://techghana.com', 'hr@techghana.com', '+233301111111',
 'Accra', '51-200', 2015, 1, 1, 18.50, 42, 227),
(6, 'FinHub Ghana', 'finhub-ghana', 2,
 'Fintech startup focused on inclusive payments and lending.',
 'https://finhub.gh', 'careers@finhub.gh', '+233302222222',
 'Accra', '11-50', 2019, 1, 1, 22.00, 18, 82),
(7, 'DesignLab IO', 'designlab-io', 7,
 'Remote-first product design studio serving global clients.',
 'https://designlab.io', 'jobs@designlab.io', '+233303333333',
 'Remote', '1-10', 2021, 1, 1, 30.00, 9, 30);

-- Opportunities
INSERT INTO opportunities (
    company_id, title, slug, description, responsibilities, requirements, benefits,
    location, is_remote, is_hybrid, job_type, salary_min, salary_max, salary_currency,
    duration_months, application_deadline, positions_available, required_gpa,
    required_degree, required_education_level_id, required_experience_years,
    industry_id, views_count, applications_count, status, is_featured
) VALUES
(
    1, 'Junior PHP Developer Intern', 'junior-php-developer-intern',
    'Join our engineering team to build and maintain web applications for clients across Ghana.',
    'Write clean PHP code, fix bugs, assist with MySQL queries, collaborate with senior developers.',
    'Basic knowledge of PHP, HTML, CSS, SQL. Strong willingness to learn.',
    'Mentorship, lunch stipend, certificate of completion.',
    'Accra', 0, 1, 'internship', 800, 1200, 'GHS',
    6, DATE_ADD(CURDATE(), INTERVAL 45 DAY), 3, 3.00,
    'Computer Science', 4, 0.0, 1, 120, 8, 'published', 1
),
(
    1, 'Frontend Engineering Intern', 'frontend-engineering-intern',
    'Work on responsive interfaces using HTML, CSS, JavaScript and modern frameworks.',
    'Implement UI components, ensure accessibility, collaborate with designers.',
    'JavaScript fundamentals, CSS, Git. React is a plus.',
    'Remote work days, learning budget.',
    'Accra', 0, 1, 'internship', 900, 1400, 'GHS',
    4, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 2, 3.20,
    'Computer Science', 4, 0.5, 1, 95, 5, 'published', 1
),
(
    2, 'FinTech Product Intern', 'fintech-product-intern',
    'Support product managers analyzing user feedback and defining feature specs.',
    'Document requirements, analyze metrics, research competitors.',
    'Strong communication, interest in finance/tech, Excel or data basics.',
    'Competitive stipend, networking events.',
    'Accra', 0, 0, 'internship', 1000, 1500, 'GHS',
    3, DATE_ADD(CURDATE(), INTERVAL 20 DAY), 1, 3.50,
    'Business', 4, 1.0, 2, 70, 4, 'published', 0
),
(
    3, 'UI/UX Design Intern', 'ui-ux-design-intern',
    'Remote internship designing user flows and visual systems for SaaS products.',
    'Create wireframes, run usability tests, prepare design handoff.',
    'Figma experience preferred, portfolio required, attention to detail.',
    'Fully remote, flexible hours, portfolio projects.',
    'Remote', 1, 0, 'internship', 700, 1100, 'USD',
    4, DATE_ADD(CURDATE(), INTERVAL 60 DAY), 2, 3.00,
    'Design', 4, 0.0, 7, 55, 2, 'published', 1
),
(
    2, 'Data Analyst Intern', 'data-analyst-intern',
    'Help the analytics team turn transaction data into insights.',
    'Clean datasets, build dashboards, present weekly findings.',
    'SQL, Excel/Sheets, Python preferred. GPA 3.2+.',
    'Mentorship from senior analysts.',
    'Accra', 0, 1, 'internship', 850, 1300, 'GHS',
    6, DATE_ADD(CURDATE(), INTERVAL 35 DAY), 2, 3.20,
    'Information Technology', 4, 0.5, 2, 40, 1, 'published', 0
);

INSERT INTO opportunity_skills (opportunity_id, skill_id, is_required) VALUES
(1, 1, 1), (1, 5, 1), (1, 7, 1), (1, 8, 1), (1, 2, 0),
(2, 2, 1), (2, 7, 1), (2, 8, 1), (2, 9, 0), (2, 11, 1),
(3, 15, 1), (3, 13, 0), (3, 17, 1),
(4, 12, 1), (4, 15, 1), (4, 16, 0),
(5, 5, 1), (5, 3, 0), (5, 13, 1);

INSERT INTO opportunity_interests (opportunity_id, interest_id) VALUES
(1, 1), (1, 9),
(2, 1), (2, 9),
(3, 6), (3, 10),
(4, 1),
(5, 8), (5, 10);

-- Sample applications
INSERT INTO applications (
    opportunity_id, user_id, status_id, cover_letter_text,
    match_score, skill_match, education_match, experience_match, location_match, interest_match,
    acceptance_probability
) VALUES
(1, 2, 1, 'I am excited to apply for the PHP internship at TechGhana.',
 82.5, 90, 85, 70, 100, 95, 45),
(2, 2, 3, 'Frontend work aligns with my portfolio projects.',
 78.0, 75, 85, 80, 100, 90, 38),
(3, 4, 2, 'My marketing background fits this FinTech product role.',
 74.0, 70, 80, 85, 100, 80, 40);

-- Saved opportunities
INSERT INTO saved_opportunities (user_id, opportunity_id) VALUES
(2, 4), (2, 5), (3, 1), (4, 3);

-- Notifications
INSERT INTO notifications (user_id, title, message, type, link, is_read) VALUES
(2, 'Application Received', 'Your application for Junior PHP Developer Intern was submitted.', 'application', 'my_applications.php', 0),
(2, 'Shortlisted!', 'You were shortlisted for Frontend Engineering Intern.', 'success', 'my_applications.php', 0),
(4, 'New Recommendation', 'We found internships matching your marketing interests.', 'recommendation', 'recommendations.php', 0);

-- Site settings
INSERT INTO site_settings (setting_key, setting_value) VALUES
('site_name', 'InternLink'),
('site_tagline', 'Connect students to meaningful internships'),
('support_email', 'support@internlink.com'),
('allow_registration', '1'),
('maintenance_mode', '0');
