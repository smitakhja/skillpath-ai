-- ============================================================================
-- SkillPath AI — Smart Learning & Career Guidance System
-- Tagline: Your Skills. Your Future. Your Path.
-- Database: skillpath_ai (MySQL / MariaDB / phpMyAdmin compatible)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `skillpath_ai`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `skillpath_ai`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Drop tables cleanly in reverse dependency order for safe re-import
DROP TABLE IF EXISTS `internships`;
DROP TABLE IF EXISTS `roadmap_tasks`;
DROP TABLE IF EXISTS `roadmaps`;
DROP TABLE IF EXISTS `guidance_step_progress`;
DROP TABLE IF EXISTS `guidance_steps`;
DROP TABLE IF EXISTS `lesson_progress`;
DROP TABLE IF EXISTS `learning_lessons`;
DROP TABLE IF EXISTS `learning_topics`;
DROP TABLE IF EXISTS `assessment_attempt_answers`;
DROP TABLE IF EXISTS `assessment_attempts`;
DROP TABLE IF EXISTS `assessment_questions`;
DROP TABLE IF EXISTS `assessments`;
DROP TABLE IF EXISTS `career_skills`;
DROP TABLE IF EXISTS `careers`;
DROP TABLE IF EXISTS `user_skills`;
DROP TABLE IF EXISTS `skills`;
DROP TABLE IF EXISTS `student_profiles`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. users (Students & Administrators)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. student_profiles
-- ----------------------------------------------------------------------------
CREATE TABLE `student_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `location` VARCHAR(120) DEFAULT NULL,
  `education_level` VARCHAR(100) DEFAULT NULL,
  `institution` VARCHAR(160) DEFAULT NULL,
  `field_of_study` VARCHAR(120) DEFAULT NULL,
  `graduation_year` VARCHAR(10) DEFAULT NULL,
  `interests` TEXT DEFAULT NULL,
  `learning_goals` TEXT DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `weekly_hours` TINYINT UNSIGNED NOT NULL DEFAULT 8,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_profile_user` (`user_id`),
  CONSTRAINT `fk_student_profiles_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. skills
-- ----------------------------------------------------------------------------
CREATE TABLE `skills` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `description` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_skills_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. user_skills (Student selected skills & proficiency level)
-- ----------------------------------------------------------------------------
CREATE TABLE `user_skills` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `skill_id` INT UNSIGNED NOT NULL,
  `proficiency_level` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Beginner',
  `target_level` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Intermediate',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_skill` (`user_id`, `skill_id`),
  KEY `idx_user_skills_skill` (`skill_id`),
  CONSTRAINT `fk_user_skills_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_skills_skill`
    FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. careers
-- ----------------------------------------------------------------------------
CREATE TABLE `careers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(140) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `short_summary` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `salary_range` VARCHAR(100) DEFAULT NULL,
  `growth_outlook` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_careers_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. career_skills (Required skills and target level per career)
-- ----------------------------------------------------------------------------
CREATE TABLE `career_skills` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `career_id` INT UNSIGNED NOT NULL,
  `skill_id` INT UNSIGNED NOT NULL,
  `required_level` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Intermediate',
  `importance_weight` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_career_skill` (`career_id`, `skill_id`),
  KEY `idx_career_skills_skill` (`skill_id`),
  CONSTRAINT `fk_career_skills_career`
    FOREIGN KEY (`career_id`) REFERENCES `careers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_career_skills_skill`
    FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. assessments
-- ----------------------------------------------------------------------------
CREATE TABLE `assessments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `skill_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  `passing_percentage` TINYINT UNSIGNED NOT NULL DEFAULT 60,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assessments_skill` (`skill_id`),
  CONSTRAINT `fk_assessments_skill`
    FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. assessment_questions (4 options per MCQ; never expose correct_option pre-submit)
-- ----------------------------------------------------------------------------
CREATE TABLE `assessment_questions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `assessment_id` INT UNSIGNED NOT NULL,
  `question_text` TEXT NOT NULL,
  `option_a` VARCHAR(255) NOT NULL,
  `option_b` VARCHAR(255) NOT NULL,
  `option_c` VARCHAR(255) NOT NULL,
  `option_d` VARCHAR(255) NOT NULL,
  `correct_option` ENUM('A', 'B', 'C', 'D') NOT NULL,
  `explanation` TEXT DEFAULT NULL,
  `difficulty` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Beginner',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_questions_assessment` (`assessment_id`),
  CONSTRAINT `fk_questions_assessment`
    FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. assessment_attempts
-- ----------------------------------------------------------------------------
CREATE TABLE `assessment_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `assessment_id` INT UNSIGNED NOT NULL,
  `score` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_questions` INT UNSIGNED NOT NULL DEFAULT 0,
  `percentage` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `passed` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempts_user` (`user_id`),
  KEY `idx_attempts_assessment` (`assessment_id`),
  CONSTRAINT `fk_attempts_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attempts_assessment`
    FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. assessment_attempt_answers (Question-level review after submission)
-- ----------------------------------------------------------------------------
CREATE TABLE `assessment_attempt_answers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id` INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `selected_option` ENUM('A', 'B', 'C', 'D') DEFAULT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_attempt_answers_attempt` (`attempt_id`),
  KEY `idx_attempt_answers_question` (`question_id`),
  CONSTRAINT `fk_attempt_answers_attempt`
    FOREIGN KEY (`attempt_id`) REFERENCES `assessment_attempts` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attempt_answers_question`
    FOREIGN KEY (`question_id`) REFERENCES `assessment_questions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. learning_topics
-- ----------------------------------------------------------------------------
CREATE TABLE `learning_topics` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `skill_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `description` TEXT NOT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_topics_skill` (`skill_id`),
  CONSTRAINT `fk_topics_skill`
    FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. learning_lessons (Videos, Study Notes, Tutorials, Practical Examples)
-- ----------------------------------------------------------------------------
CREATE TABLE `learning_lessons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `topic_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `lesson_type` ENUM('Video', 'Note', 'Tutorial', 'Example') NOT NULL DEFAULT 'Video',
  `level` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Beginner',
  `video_url` VARCHAR(255) DEFAULT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  `study_notes` TEXT NOT NULL,
  `code_example` TEXT DEFAULT NULL,
  `exercise_task` TEXT DEFAULT NULL,
  `step_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lessons_topic` (`topic_id`),
  CONSTRAINT `fk_lessons_topic`
    FOREIGN KEY (`topic_id`) REFERENCES `learning_topics` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. lesson_progress
-- ----------------------------------------------------------------------------
CREATE TABLE `lesson_progress` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `lesson_id` INT UNSIGNED NOT NULL,
  `status` ENUM('not_started', 'completed') NOT NULL DEFAULT 'completed',
  `completed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lesson_progress` (`user_id`, `lesson_id`),
  KEY `idx_lesson_progress_lesson` (`lesson_id`),
  CONSTRAINT `fk_lesson_progress_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_lesson_progress_lesson`
    FOREIGN KEY (`lesson_id`) REFERENCES `learning_lessons` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. guidance_steps (Step-by-Step Guidance per skill: Beginner -> Advanced)
-- ----------------------------------------------------------------------------
CREATE TABLE `guidance_steps` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `skill_id` INT UNSIGNED NOT NULL,
  `step_number` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `level` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Beginner',
  `title` VARCHAR(180) NOT NULL,
  `instructions` TEXT NOT NULL,
  `practical_exercise` TEXT NOT NULL,
  `expected_outcome` VARCHAR(255) NOT NULL,
  `recommended_lesson_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_guidance_skill` (`skill_id`),
  KEY `idx_guidance_lesson` (`recommended_lesson_id`),
  CONSTRAINT `fk_guidance_skill`
    FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_guidance_lesson`
    FOREIGN KEY (`recommended_lesson_id`) REFERENCES `learning_lessons` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. guidance_step_progress
-- ----------------------------------------------------------------------------
CREATE TABLE `guidance_step_progress` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `step_id` INT UNSIGNED NOT NULL,
  `completed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_guidance_progress` (`user_id`, `step_id`),
  KEY `idx_guidance_progress_step` (`step_id`),
  CONSTRAINT `fk_guidance_progress_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_guidance_progress_step`
    FOREIGN KEY (`step_id`) REFERENCES `guidance_steps` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. roadmaps
-- ----------------------------------------------------------------------------
CREATE TABLE `roadmaps` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `career_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `summary` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_roadmaps_user` (`user_id`),
  KEY `idx_roadmaps_career` (`career_id`),
  CONSTRAINT `fk_roadmaps_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_roadmaps_career`
    FOREIGN KEY (`career_id`) REFERENCES `careers` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. roadmap_tasks
-- ----------------------------------------------------------------------------
CREATE TABLE `roadmap_tasks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `roadmap_id` INT UNSIGNED NOT NULL,
  `skill_id` INT UNSIGNED DEFAULT NULL,
  `lesson_id` INT UNSIGNED DEFAULT NULL,
  `week_number` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `resource_label` VARCHAR(180) DEFAULT NULL,
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `completed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tasks_roadmap` (`roadmap_id`),
  KEY `idx_tasks_skill` (`skill_id`),
  KEY `idx_tasks_lesson` (`lesson_id`),
  CONSTRAINT `fk_tasks_roadmap`
    FOREIGN KEY (`roadmap_id`) REFERENCES `roadmaps` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tasks_skill`
    FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tasks_lesson`
    FOREIGN KEY (`lesson_id`) REFERENCES `learning_lessons` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 18. internships
-- ----------------------------------------------------------------------------
CREATE TABLE `internships` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `company` VARCHAR(140) NOT NULL,
  `role_name` VARCHAR(140) NOT NULL,
  `location` VARCHAR(120) NOT NULL DEFAULT 'Remote',
  `work_mode` ENUM('Remote', 'Hybrid', 'On-site') NOT NULL DEFAULT 'Remote',
  `duration` VARCHAR(60) NOT NULL,
  `stipend` VARCHAR(80) DEFAULT 'Unpaid / Certificate',
  `required_skills_text` VARCHAR(255) NOT NULL,
  `primary_skill_id` INT UNSIGNED DEFAULT NULL,
  `description` TEXT NOT NULL,
  `apply_url` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_internships_skill` (`primary_skill_id`),
  CONSTRAINT `fk_internships_skill`
    FOREIGN KEY (`primary_skill_id`) REFERENCES `skills` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- Demo Passwords:
--   Admin   (admin@skillpath.ai):    Admin@123
--   Student (aarav@student.edu):     Student@123
--   Student (priya@student.edu):     Student@123
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `status`) VALUES
(1, 'Dr. Meera Kulkarni', 'admin@skillpath.ai', '$2y$10$8Or2di7qfHLE8Nz8CJIrNeRsBl5IqP2H8ec8WkrbjURegW3SyvSZe', 'admin', 'active'),
(2, 'Aarav Sharma', 'aarav@student.edu', '$2y$10$D3G0DI9kobkVYKieAPgii.D7UMAywVz78ESZuxtXuL508.D.gRlRu', 'student', 'active'),
(3, 'Priya Nair', 'priya@student.edu', '$2y$10$D3G0DI9kobkVYKieAPgii.D7UMAywVz78ESZuxtXuL508.D.gRlRu', 'student', 'active');

INSERT INTO `student_profiles` (`user_id`, `phone`, `location`, `education_level`, `institution`, `field_of_study`, `graduation_year`, `interests`, `learning_goals`, `bio`, `weekly_hours`) VALUES
(2, '+91 98765 43210', 'Pune, India', 'BCA (Semester 5)', 'Modern College of Computer Studies', 'Bachelor of Computer Applications', '2027', 'Web Development, Backend PHP, Database Design, UI Systems', 'Become a job-ready Full-Stack PHP & MySQL Developer before graduation and land a 6-month software internship.', 'Final-year BCA student passionate about clean backend architecture, semantic HTML/CSS, and relational databases.', 12),
(3, '+91 91234 56789', 'Bengaluru, India', 'BCA (Semester 4)', 'National Institute of IT', 'Bachelor of Computer Applications', '2027', 'UI Design, Frontend, Data Analytics', 'Build strong foundations in HTML, CSS, and Python for frontend and data roles.', 'Curious learner exploring web design and analytics.', 8);

INSERT INTO `skills` (`id`, `name`, `slug`, `category`, `description`) VALUES
(1, 'HTML5', 'html5', 'Frontend', 'Semantic markup, accessible forms, landmarks, tables, and modern HTML5 structure.'),
(2, 'CSS3', 'css3', 'Frontend', 'Responsive Flexbox & CSS Grid layouts, custom properties, modern selectors, and dark UI styling.'),
(3, 'Core PHP', 'core-php', 'Backend', 'Server-side scripting, form handling, sessions, password hashing, PDO, and clean modular architecture.'),
(4, 'MySQL', 'mysql', 'Database', 'Relational database schema design, normalization, joins, indexes, and prepared queries.'),
(5, 'Python', 'python', 'Programming', 'Core syntax, data structures, file I/O, problem solving, and introductory data analysis.'),
(6, 'Git & GitHub', 'git-github', 'Tools', 'Version control workflows, commits, branching, merging, pull requests, and collaboration.'),
(7, 'UI/UX Design', 'ui-ux-design', 'Design', 'User flows, color contrast, hierarchy, wireframing, and accessible interface principles.'),
(8, 'Data Structures', 'data-structures', 'Core CS', 'Arrays, linked lists, stacks, queues, trees, sorting, searching, and complexity basics.'),
(9, 'Cyber Security Basics', 'cyber-security-basics', 'Security', 'OWASP Top 10 fundamentals, SQL injection defense, XSS prevention, CSRF protection, and authentication safety.'),
(10, 'SQL & Data Analytics', 'sql-data-analytics', 'Data', 'Aggregate queries, reporting metrics, KPIs, data cleaning, and insight generation.');

INSERT INTO `user_skills` (`user_id`, `skill_id`, `proficiency_level`, `target_level`) VALUES
(2, 1, 'Advanced', 'Advanced'),
(2, 2, 'Intermediate', 'Advanced'),
(2, 3, 'Intermediate', 'Advanced'),
(2, 4, 'Beginner', 'Intermediate'),
(2, 6, 'Beginner', 'Intermediate'),
(3, 1, 'Intermediate', 'Advanced'),
(3, 2, 'Beginner', 'Intermediate'),
(3, 5, 'Beginner', 'Intermediate');

INSERT INTO `careers` (`id`, `title`, `slug`, `category`, `short_summary`, `description`, `salary_range`, `growth_outlook`) VALUES
(1, 'Full-Stack PHP Developer', 'full-stack-php-developer', 'Web Development', 'Build complete dynamic web applications using HTML, CSS, Core PHP, and MySQL.', 'Full-Stack PHP Developers design database schemas, write secure server-side business logic in PHP, craft responsive frontends, and deploy maintainable web systems for startups and agencies.', 'INR 3.5L - 8.0L / yr', 'High Demand (Web & SME Tech)'),
(2, 'Frontend Web Designer', 'frontend-web-designer', 'Web & UI', 'Craft accessible, futuristic, responsive interfaces with semantic HTML5, CSS3, and UI/UX systems.', 'Frontend Web Designers translate user needs into clean layouts, design systems, accessible forms, and responsive interfaces across mobile and desktop screens.', 'INR 3.0L - 7.0L / yr', 'Strong Growth'),
(3, 'Backend & Database Engineer', 'backend-database-engineer', 'Backend Engineering', 'Architect secure server APIs, relational MySQL databases, and authentication workflows.', 'Backend & Database Engineers focus on data modeling, query performance, authentication, session security, and resilient server-side processing.', 'INR 4.0L - 9.5L / yr', 'Very High Demand'),
(4, 'Junior Data Analyst', 'junior-data-analyst', 'Data & Analytics', 'Turn raw relational datasets into actionable business insights using SQL and Python.', 'Junior Data Analysts write analytical SQL queries, clean data in Python, uncover trends, and communicate insights clearly to product and operations teams.', 'INR 3.5L - 7.5L / yr', 'Rapidly Expanding'),
(5, 'Software Engineer Trainee', 'software-engineer-trainee', 'Software Engineering', 'Entry-level engineering role combining programming logic, data structures, Git workflows, and databases.', 'Software Engineer Trainees collaborate in agile teams using Git, write clean modular code, solve algorithmic problems, and contribute across database and backend tasks.', 'INR 3.5L - 8.5L / yr', 'Steady Campus Hiring'),
(6, 'Junior Application Security Analyst', 'junior-appsec-analyst', 'Security', 'Audit web applications for SQLi, XSS, CSRF, and broken authentication vulnerabilities.', 'Junior Application Security Analysts review backend code and database queries, verify secure session handling, and help teams ship safer web software.', 'INR 4.5L - 9.0L / yr', 'High Priority Role');

INSERT INTO `career_skills` (`career_id`, `skill_id`, `required_level`, `importance_weight`) VALUES
-- Full-Stack PHP Developer
(1, 1, 'Intermediate', 4),
(1, 2, 'Intermediate', 4),
(1, 3, 'Advanced', 5),
(1, 4, 'Intermediate', 5),
(1, 6, 'Beginner', 3),
-- Frontend Web Designer
(2, 1, 'Advanced', 5),
(2, 2, 'Advanced', 5),
(2, 7, 'Intermediate', 4),
(2, 6, 'Beginner', 2),
-- Backend & Database Engineer
(3, 3, 'Advanced', 5),
(3, 4, 'Advanced', 5),
(3, 9, 'Intermediate', 4),
(3, 6, 'Intermediate', 3),
-- Junior Data Analyst
(4, 4, 'Intermediate', 4),
(4, 5, 'Intermediate', 5),
(4, 10, 'Intermediate', 5),
-- Software Engineer Trainee
(5, 5, 'Intermediate', 4),
(5, 8, 'Intermediate', 5),
(5, 4, 'Beginner', 3),
(5, 6, 'Intermediate', 4),
-- Junior Application Security Analyst
(6, 9, 'Advanced', 5),
(6, 3, 'Intermediate', 4),
(6, 4, 'Intermediate', 4),
(6, 1, 'Beginner', 2);

INSERT INTO `assessments` (`id`, `skill_id`, `title`, `description`, `duration_minutes`, `passing_percentage`, `is_active`) VALUES
(1, 1, 'HTML5 Semantics & Accessibility Check', 'Evaluate your understanding of semantic tags, accessible forms, tables, and document structure.', 10, 60, 1),
(2, 2, 'CSS3 Responsive Layout & Styling Test', 'Test your mastery of Flexbox, CSS Grid, specificity, custom properties, and responsive design.', 10, 60, 1),
(3, 3, 'Core PHP, Sessions & Security Assessment', 'Verify your ability to write safe Core PHP using sessions, password hashing, and PDO prepared statements.', 12, 60, 1),
(4, 4, 'MySQL Schema, Joins & Querying Quiz', 'Check your relational database concepts including keys, joins, constraints, and aggregation.', 12, 60, 1),
(5, 5, 'Python Core Logic & Data Structures Quiz', 'Assess your grasp of Python lists, dictionaries, functions, loops, and clean problem solving.', 10, 60, 1),
(6, 6, 'Git & GitHub Version Control Essentials', 'Test practical knowledge of commits, branching, staging, remotes, and pull requests.', 8, 60, 1);

INSERT INTO `assessment_questions` (`assessment_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`, `difficulty`) VALUES
-- HTML5 (Assessment 1)
(1, 'Which HTML5 element should wrap the primary unique content of a page?', '<section>', '<main>', '<div class="content">', '<article>', 'B', 'The <main> landmark identifies the dominant content of the document and aids keyboard and screen reader navigation.', 'Beginner'),
(1, 'How should you programmatically associate a <label> with an <input> element?', 'Give them the same class attribute', 'Set label "for" equal to input "id"', 'Use the input placeholder instead of a label', 'Put the label after the closing form tag', 'B', 'Matching the label "for" attribute to the input "id" creates an explicit accessible association and expands click target size.', 'Beginner'),
(1, 'Which attribute on <th> indicates whether a header cell applies to a column or row?', 'role', 'headers', 'scope', 'axis', 'C', 'Using scope="col" or scope="row" helps assistive technologies associate table headers with data cells.', 'Intermediate'),
(1, 'Which HTTP method should a HTML <form> use when modifying database records or submitting passwords?', 'GET', 'POST', 'HEAD', 'OPTIONS', 'B', 'POST keeps sensitive payloads out of browser history and server URL logs and matches state-changing semantics.', 'Beginner'),
(1, 'Why should you avoid using placeholder text as the only label for an input?', 'Placeholders disappear when typing and are not reliable accessible labels', 'Placeholders break CSS Flexbox', 'Browsers do not submit forms with placeholders', 'Placeholders convert inputs into read-only fields', 'A', 'Placeholders vanish as soon as a user types and lack consistent screen-reader support compared to visible <label> elements.', 'Intermediate'),

-- CSS3 (Assessment 2)
(2, 'Which CSS layout system is best suited for a two-dimensional grid of rows and columns?', 'CSS Flexbox', 'CSS Grid', 'CSS Floats', 'Inline-block', 'B', 'CSS Grid is designed for two-dimensional row-and-column layouts, whereas Flexbox excels at one-dimensional rows or columns.', 'Beginner'),
(2, 'What does "gap: 1rem" do inside a display: flex or display: grid container?', 'Adds outer page margin around body', 'Creates consistent spacing between adjacent flex/grid items without extra margins', 'Doubles font size inside cards', 'Collapses borders between table cells', 'B', 'The gap property inserts space only between items, preventing awkward trailing margins on edges.', 'Beginner'),
(2, 'Which CSS pseudo-class styles form inputs only after the user has interacted and left an invalid value?', ':invalid', ':focus', ':user-invalid', ':empty', 'C', ':user-invalid prevents premature red error borders before the user finishes typing or submits the form.', 'Intermediate'),
(2, 'Why should you define design colors as CSS custom properties inside :root?', 'To enable consistent theming and single-point updates across components', 'To enable MySQL queries in CSS', 'To disable browser caching', 'To automatically compress PNG images', 'A', 'CSS variables in :root establish a shared design token system across all pages and components.', 'Beginner'),
(2, 'Which media feature lets you respect users who request fewer animations?', '@media (prefers-reduced-motion: reduce)', '@media (hover: none)', '@media (orientation: portrait)', '@media (color-gamut: p3)', 'A', 'Checking prefers-reduced-motion: reduce disables or softens transitions for motion-sensitive users.', 'Intermediate'),

-- Core PHP (Assessment 3)
(3, 'Which PHP function securely hashes a user password before storing it in MySQL?', 'md5($password)', 'sha1($password)', 'password_hash($password, PASSWORD_DEFAULT)', 'base64_encode($password)', 'C', 'password_hash() uses strong adaptive salted hashing (bcrypt/Argon2), unlike fast unsalted hashes like MD5 or SHA1.', 'Beginner'),
(3, 'What is the safest way to execute user-supplied inputs in a PDO SQL query?', 'Concatenate $_POST variables into the SQL string', 'Use prepared statements with placeholders and execute([$param])', 'Use addslashes() on every field only', 'Store queries inside HTML hidden inputs', 'B', 'Prepared statements separate SQL structure from bound parameter data, preventing SQL injection.', 'Beginner'),
(3, 'Which PHP function should you call right after verifying login credentials to prevent session fixation?', 'session_regenerate_id(true)', 'session_destroy()', 'unset($_COOKIE)', 'header("Refresh: 0")', 'A', 'Regenerating the session ID on privilege elevation invalidates any pre-existing session identifier.', 'Intermediate'),
(3, 'How do you safely escape dynamic database text before printing it into HTML?', 'strip_tags($text)', 'htmlspecialchars($text, ENT_QUOTES, "UTF-8")', 'urlencode($text)', 'json_encode($text)', 'B', 'htmlspecialchars() neutralizes HTML special characters like <, >, and quotes to prevent Cross-Site Scripting (XSS).', 'Beginner'),
(3, 'Why is the Post/Redirect/Get (PRG) pattern recommended after processing a PHP POST form?', 'It prevents duplicate form submissions when the user refreshes the page', 'It bypasses PHP sessions', 'It encrypts CSS stylesheets', 'It converts PDO into MySQLi', 'A', 'Redirecting after a POST ensures browser reload repeats only a harmless GET request.', 'Intermediate'),

-- MySQL (Assessment 4)
(4, 'Which MySQL constraint ensures every value in a child table column matches an existing primary key in a parent table?', 'UNIQUE KEY', 'CHECK', 'FOREIGN KEY', 'AUTO_INCREMENT', 'C', 'A FOREIGN KEY enforces referential integrity between related parent and child tables.', 'Beginner'),
(4, 'Which JOIN returns all rows from the left table even when there is no matching row in the right table?', 'INNER JOIN', 'LEFT JOIN', 'CROSS JOIN', 'NATURAL JOIN', 'B', 'LEFT JOIN keeps all rows from the left table and fills unmatched right columns with NULL.', 'Beginner'),
(4, 'In MySQL, why should you prefer utf8mb4 over legacy utf8 (utf8mb3)?', 'utf8mb4 supports full 4-byte Unicode characters including international scripts and emojis', 'utf8mb4 disables primary keys', 'utf8mb4 removes the need for indexes', 'utf8mb4 is only for numeric columns', 'A', 'MySQL legacy utf8 only supports up to 3 bytes per character; utf8mb4 provides complete Unicode support.', 'Intermediate'),
(4, 'Which SQL clause groups rows so aggregate functions like COUNT() or AVG() compute per category?', 'ORDER BY', 'GROUP BY', 'DISTINCT', 'LIMIT', 'B', 'GROUP BY aggregates rows sharing the same column values before applying COUNT, SUM, or AVG.', 'Beginner'),
(4, 'Why does First Normal Form (1NF) discourage storing comma-separated skill IDs in one column?', 'It breaks atomic values and prevents clean foreign keys, joins, and indexing', 'Comma characters crash XAMPP', 'MySQL VARCHAR cannot hold commas', '1NF forbids primary keys', 'A', 'Junction tables like user_skills keep columns atomic and support indexed joins and constraints.', 'Intermediate'),

-- Python (Assessment 5)
(5, 'Which Python data structure stores unique unordered items and supports fast membership checks?', 'list', 'tuple', 'set', 'string', 'C', 'A Python set enforces uniqueness and provides O(1) average-time membership lookups.', 'Beginner'),
(5, 'What keyword defines a reusable function in Python?', 'function', 'def', 'func', 'lambda_def', 'B', 'The def keyword begins a named function definition in Python.', 'Beginner'),
(5, 'What does dict.get("role", "student") return if "role" is missing from the dictionary?', 'Raises KeyError', 'None', '"student"', 'False', 'C', 'dict.get(key, default) safely returns the fallback value instead of raising KeyError.', 'Beginner'),
(5, 'Which syntax creates a list of squares for numbers 0 through 4 in Python?', '[x * x for x in range(5)]', '{x * x : range(5)}', '(x ** 2 where x < 5)', 'map[0..4]', 'A', 'List comprehensions provide concise readable transformation over iterables.', 'Intermediate'),
(5, 'Why is "with open(...) as f:" preferred over manually calling f.close()?', 'It guarantees the file handle is closed automatically even if an exception occurs', 'It compiles Python to PHP', 'It skips disk permissions', 'It doubles file size limit', 'A', 'Context managers handle deterministic cleanup cleanly.', 'Intermediate'),

-- Git & GitHub (Assessment 6)
(6, 'Which Git command stages modified files for the next commit?', 'git push', 'git add <file>', 'git clone', 'git branch -d', 'B', 'git add moves changes from the working directory into the staging area.', 'Beginner'),
(6, 'Which command creates a new branch and switches to it immediately?', 'git switch -c feature-auth', 'git commit -m "branch"', 'git status --branch', 'git init feature-auth', 'A', 'git switch -c (or git checkout -b) creates and checks out a new branch in one step.', 'Beginner'),
(6, 'What is the purpose of a .gitignore file in a PHP/MySQL project?', 'Prevent local secrets, logs, or OS files like .DS_Store from being committed', 'Encrypt SQL passwords inside MySQL', 'Start Apache in XAMPP automatically', 'Run PHP unit tests on save', 'A', '.gitignore tells Git which untracked files and config credentials not to track in version control.', 'Beginner'),
(6, 'Which command downloads commits from a remote repository without immediately merging them into your branch?', 'git fetch', 'git commit', 'git reset --hard', 'git tag', 'A', 'git fetch updates remote tracking refs safely so you can inspect changes before merging.', 'Intermediate'),
(6, 'What should a good Git commit message describe?', 'A clear summary of what changed and why', 'Only the current time', 'Your database root password', 'Every line number in CSS', 'A', 'Concise imperative commit messages make project history searchable and team reviews faster.', 'Beginner');

-- Learning Hub Topics & Lessons
INSERT INTO `learning_topics` (`id`, `skill_id`, `title`, `category`, `description`, `sort_order`) VALUES
(1, 1, 'HTML5 Structure & Accessible Forms', 'HTML', 'Build semantic web pages with landmarks, accessible forms, and clean document structure.', 1),
(2, 2, 'Modern CSS3 Layouts & Dark UI Design', 'CSS', 'Master Flexbox, CSS Grid, design tokens, and responsive styling without frameworks.', 2),
(3, 3, 'Core PHP Fundamentals & Secure Auth', 'PHP', 'Learn server-side PHP syntax, forms, sessions, password hashing, and PDO database queries.', 3),
(4, 4, 'MySQL Relational Design & Joins', 'MySQL', 'Design normalized tables, write foreign keys, and query relational datasets with PDO.', 4),
(5, 5, 'Python Logic & Data Basics', 'Python', 'Write clean Python functions, loops, dictionaries, and introductory data scripts.', 5),
(6, 6, 'Git & GitHub Project Workflows', 'Tools', 'Track versions cleanly, work with feature branches, and publish portfolio repositories.', 6);

INSERT INTO `learning_lessons` (`id`, `topic_id`, `title`, `lesson_type`, `level`, `video_url`, `duration_minutes`, `study_notes`, `code_example`, `exercise_task`, `step_order`, `is_published`) VALUES
(1, 1, 'Semantic HTML5 Landmarks Explained', 'Video', 'Beginner', 'https://www.youtube.com/watch?v=kUMe1FH4CHE', 20,
'Semantic HTML replaces generic <div> soup with meaningful elements like <header>, <nav>, <main>, <section>, and <footer>. Screen readers use these landmarks to jump across sections, and search engines better understand page hierarchy.',
'<header>\n  <nav aria-label="Primary">\n    <a href="index.php">SkillPath AI</a>\n  </nav>\n</header>\n<main>\n  <h1>Student Dashboard</h1>\n</main>',
'Refactor an existing page to replace outer layout <div> wrappers with <header>, <nav>, <main>, and <footer>.', 1, 1),

(2, 1, 'Accessible Forms & Input Validation Notes', 'Note', 'Intermediate', 'https://developer.mozilla.org/en-US/docs/Learn_web_development/Extensions/Forms', 15,
'Always pair every <input>, <select>, and <textarea> with a visible <label for="id">. Place helpful hints above the input and link them via aria-describedby. Use HTML constraints like required, minlength, and type="email", and use method="POST" for mutations.',
'<label for="email">Email Address</label>\n<span id="email-hint">Use your college email</span>\n<input type="email" id="email" name="email" required autocomplete="email" aria-describedby="email-hint">',
'Build a student registration form using semantic labels, autocomplete attributes, and POST submission.', 2, 1),

(3, 2, 'CSS Grid & Flexbox Layout Crash Course', 'Video', 'Beginner', 'https://www.youtube.com/watch?v=JJSoEo8JSnc', 25,
'Use Flexbox for 1D rows or columns (navbars, button groups, badges) and CSS Grid for 2D page layouts and responsive card grids. Prefer repeat(auto-fit, minmax(260px, 1fr)) with gap instead of rigid fixed pixel widths.',
'.card-grid {\n  display: grid;\n  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));\n  gap: 1.25rem;\n}',
'Create a 3-column dashboard KPI grid that wraps cleanly to 1 column on narrow mobile screens.', 1, 1),

(4, 2, 'Futuristic Dark Navy Design Tokens Tutorial', 'Tutorial', 'Intermediate', 'https://developer.mozilla.org/en-US/docs/Web/CSS/Using_CSS_custom_properties', 18,
'Centralize palette tokens inside :root so your dark navy background (#070B19), Neon Teal (#00F0D1), Cosmic Purple (#7B61FF), and Cyber Pink (#FF4F91) stay consistent across student and admin pages. Always ensure text contrast meets >= 4.5:1.',
':root {\n  color-scheme: dark;\n  --bg-navy: #070B19;\n  --teal: #00F0D1;\n  --purple: #7B61FF;\n  --pink: #FF4F91;\n}',
'Define a shared tokens block in style.css and apply color-scheme: dark on :root.', 2, 1),

(5, 3, 'Core PHP Sessions & Secure Login Guide', 'Video', 'Beginner', 'https://www.youtube.com/watch?v=OK_JCtrrv-c', 30,
'Never store plain-text passwords. Hash passwords on registration with password_hash($password, PASSWORD_DEFAULT) and check them on login with password_verify(). After authenticating, call session_regenerate_id(true) and store only essential session keys like user_id and role.',
'$hash = password_hash($password, PASSWORD_DEFAULT);\nif (password_verify($inputPassword, $user["password_hash"])) {\n    session_regenerate_id(true);\n    $_SESSION["user_id"] = $user["id"];\n    $_SESSION["role"] = $user["role"];\n}',
'Write a login handler that checks password_verify(), regenerates the session ID, and redirects by role.', 1, 1),

(6, 3, 'PDO Prepared Statements & PRG Pattern Example', 'Example', 'Intermediate', 'https://www.php.net/manual/en/pdo.prepared-statements.php', 20,
'PDO prepared statements protect every SQL query from SQL injection by binding user input separately from SQL syntax. Combine PDO with the Post/Redirect/Get (PRG) pattern and CSRF tokens for rock-solid Core PHP forms.',
'$stmt = $pdo->prepare("INSERT INTO user_skills (user_id, skill_id, proficiency_level) VALUES (?, ?, ?)");\n$stmt->execute([$userId, $skillId, $level]);\nheader("Location: skills.php");\nexit;',
'Convert any raw SQL query into a prepared statement using ? or named parameters.', 2, 1),

(7, 4, 'MySQL Normalization, Foreign Keys & Joins', 'Video', 'Beginner', 'https://www.youtube.com/watch?v=7S_tz1z_5bA', 28,
'Break repeating groups into junction tables like user_skills and career_skills instead of comma-separated strings. Use PRIMARY KEY on every table and FOREIGN KEY constraints with ON DELETE CASCADE where child records belong to a parent.',
'SELECT s.name, us.proficiency_level\nFROM user_skills us\nINNER JOIN skills s ON s.id = us.skill_id\nWHERE us.user_id = ?;',
'Write a JOIN query listing a student''s selected skills alongside their career match requirements.', 1, 1),

(8, 4, 'PHP + MySQL Aggregate Reporting Queries', 'Note', 'Intermediate', 'https://dev.mysql.com/doc/refman/8.0/en/group-by-functions.html', 15,
'Aggregate functions such as COUNT(), AVG(), MAX(), and SUM(CASE WHEN ... END) power dashboards and skill analyzers directly in SQL. Always check for NULL values when computing averages over left-joined tables.',
'SELECT a.title, COUNT(at.id) AS attempts, ROUND(AVG(at.percentage), 1) AS avg_score\nFROM assessments a\nLEFT JOIN assessment_attempts at ON at.assessment_id = a.id\nGROUP BY a.id;',
'Write an admin report query summarizing total attempts and average percentage per skill assessment.', 2, 1),

(9, 5, 'Python Dictionaries & Functions Practical Guide', 'Tutorial', 'Beginner', 'https://www.youtube.com/watch?v=_uQrJ0TkZlc', 25,
'Dictionaries map keys to structured values cleanly, making them ideal for grouping records, counting frequencies, and building lightweight rule engines. Combine dictionaries with small functions for readable code.',
'scores = {"HTML5": 85, "PHP": 72, "MySQL": 55}\nweak = [skill for skill, pct in scores.items() if pct < 60]\nprint("Focus next on:", weak)',
'Write a Python function that accepts a dict of skill scores and returns strengths vs improvement areas.', 1, 1),

(10, 6, 'Git Branching & Portfolio Setup', 'Tutorial', 'Beginner', 'https://www.youtube.com/watch?v=RGOj5yH7evk', 22,
'Initialize Git early in your project, ignore environment credentials and temporary OS files with .gitignore, commit logical milestones cleanly, and push feature branches before merging to main.',
'git init\ngit add .\ngit commit -m "feat: initial SkillPath AI schema and auth"\ngit switch -c feature-learning-hub',
'Create a clean README.md, initialize a local Git repository, and make your first structured commit.', 1, 1);

-- Step-by-Step Guidance Steps
INSERT INTO `guidance_steps` (`id`, `skill_id`, `step_number`, `level`, `title`, `instructions`, `practical_exercise`, `expected_outcome`, `recommended_lesson_id`) VALUES
-- HTML5
(1, 1, 1, 'Beginner', 'Master Document Skeleton & Semantic Landmarks', 'Learn the HTML5 boilerplate (<meta charset>, viewport, title), heading hierarchy (one <h1> per page), and landmarks (<header>, <nav>, <main>, <footer>).', 'Create a personal portfolio bio page using only semantic landmarks and zero layout <div> tags.', 'Clean W3C-valid semantic HTML page outline.', 1),
(2, 1, 2, 'Intermediate', 'Build Accessible Forms, Tables & Labels', 'Connect every form control using <label for="...">, use proper input types (email, password, select), and mark up tabular data with <thead>, <tbody>, and <th scope="col">.', 'Build a student registration and skills survey form with required constraints and accessible hints.', 'Keyboard-navigable form ready for Core PHP POST handling.', 2),
(3, 1, 3, 'Advanced', 'Audit Markup for Accessibility & Autofill', 'Apply autocomplete attributes (name, email, new-password), skip links, aria-current="page" on active nav links, and descriptive link text.', 'Audit your multi-page HTML forms with keyboard-only Tab navigation from top to bottom.', 'Zero unlabeled inputs and clear focus flow.', 2),

-- CSS3
(4, 2, 1, 'Beginner', 'Design System Tokens & Box Model Foundations', 'Define :root color tokens, typography scale, border-radius, and box-sizing: border-box across elements.', 'Create a CSS variable palette with Dark Navy, Neon Teal, and Cosmic Purple tokens.', 'Reusable consistent theme across all pages.', 4),
(5, 2, 2, 'Intermediate', 'Responsive Page Shells with CSS Grid & Flexbox', 'Combine a fixed/sticky sidebar + main grid layout with responsive card grids using repeat(auto-fit, minmax(250px, 1fr)).', 'Build a responsive dashboard shell that converts cleanly on screens narrower than 900px.', 'Zero horizontal overflow on desktop and mobile.', 3),
(6, 2, 3, 'Advanced', 'Modern Pseudo-Classes, Focus Rings & Stacked Tables', 'Style :user-invalid / :user-valid states, crisp :focus-visible outlines, @container responsive tables, and prefers-reduced-motion rules.', 'Make all dashboard data tables transform into stacked mobile cards under 600px.', 'Production-grade pure CSS UI with zero JS.', 3),

-- Core PHP
(7, 3, 1, 'Beginner', 'PHP Syntax, Superglobals & Output Escaping', 'Understand PHP arrays, loops, functions, $_POST/$_GET sanitization, and escaping output with htmlspecialchars().', 'Create a PHP script that processes a profile form and safely displays submitted values.', 'XSS-safe dynamic server-rendered HTML pages.', 5),
(8, 3, 2, 'Intermediate', 'Authentication, Sessions & CSRF Protection', 'Implement registration with password_hash(), login with password_verify(), role checks, and CSRF tokens on all POST forms.', 'Build a protected dashboard page that redirects unauthenticated visitors back to login.php.', 'Secure role-based session flow.', 5),
(9, 3, 3, 'Advanced', 'Modular PDO Architecture & Rule-Based Logic', 'Separate database config, business logic includes (analyzer, career matcher), and views using PDO prepared statements and PRG redirects.', 'Refactor repeated DB logic into reusable helper functions under includes/.', 'Maintainable, SQLi-proof Core PHP application.', 6),

-- MySQL
(10, 4, 1, 'Beginner', 'Tables, Primary Keys & Data Types', 'Create well-typed tables using INT UNSIGNED AUTO_INCREMENT, VARCHAR, TEXT, ENUM, and TIMESTAMP defaults.', 'Design and import a 3-table schema in phpMyAdmin using utf8mb4_unicode_ci.', 'Structured MySQL database ready for queries.', 7),
(11, 4, 2, 'Intermediate', 'Foreign Keys, Normalization & Multi-Table JOINs', 'Connect users, skills, careers, and assessments via normalized foreign-key junction tables and write INNER/LEFT JOIN queries.', 'Write a query displaying all missing skills for a selected career path.', 'Normalized schema with zero redundant data.', 7),
(12, 4, 3, 'Advanced', 'Aggregation Reports & Transaction Safety', 'Use GROUP BY, conditional SUM(), and PDO transactions (beginTransaction / commit) when saving multi-row quiz attempts.', 'Wrap an MCQ submission insert into assessment_attempts + assessment_attempt_answers in a transaction.', 'Atomic, consistent reporting metrics.', 8),

-- Python
(13, 5, 1, 'Beginner', 'Variables, Loops, Lists & Dictionaries', 'Practice core Python control flow and built-in collections for solving everyday automation and logic tasks.', 'Write a script to read student marks and print pass/fail summary statistics.', 'Solid Python syntax fluency.', 9),
(14, 5, 2, 'Intermediate', 'Modular Functions, File I/O & Data Cleaning', 'Organize Python code into clean functions, handle exceptions safely, and parse CSV/JSON datasets.', 'Clean a CSV of internship applications and output summary counts by skill.', 'Reliable reusable Python scripts.', 9),

-- Git & GitHub
(15, 6, 1, 'Beginner', 'Initialize Repo, Stage & Commit Cleanly', 'Track project changes with git init, .gitignore, git status, git add, and clear commit messages.', 'Initialize Git in your SkillPath AI folder and commit the database schema.', 'Clean project history from day one.', 10),
(16, 6, 2, 'Intermediate', 'Feature Branches & Pull Request Reviews', 'Create isolated feature branches per module, test locally in XAMPP, and merge cleanly back to main.', 'Develop a new module on feature/learning-hub branch and merge it cleanly.', 'Safe collaborative workflow.', 10);

-- Demo Student Progress & Attempts (Aarav Sharma = user_id 2)
INSERT INTO `assessment_attempts` (`id`, `user_id`, `assessment_id`, `score`, `total_questions`, `percentage`, `passed`, `attempted_at`) VALUES
(1, 2, 1, 5, 5, 100.00, 1, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(2, 2, 2, 4, 5, 80.00, 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(3, 2, 3, 3, 5, 60.00, 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 2, 4, 2, 5, 40.00, 0, DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO `assessment_attempt_answers` (`attempt_id`, `question_id`, `selected_option`, `is_correct`) VALUES
-- Attempt 1 (HTML5: 5/5)
(1, 1, 'B', 1), (1, 2, 'B', 1), (1, 3, 'C', 1), (1, 4, 'B', 1), (1, 5, 'A', 1),
-- Attempt 2 (CSS3: 4/5)
(2, 6, 'B', 1), (2, 7, 'B', 1), (2, 8, 'C', 1), (2, 9, 'A', 1), (2, 10, 'B', 0),
-- Attempt 3 (PHP: 3/5)
(3, 11, 'C', 1), (3, 12, 'B', 1), (3, 13, 'A', 1), (3, 14, 'A', 0), (3, 15, 'B', 0),
-- Attempt 4 (MySQL: 2/5)
(4, 16, 'C', 1), (4, 17, 'B', 1), (4, 18, 'B', 0), (4, 19, 'A', 0), (4, 20, 'B', 0);

INSERT INTO `lesson_progress` (`user_id`, `lesson_id`, `status`) VALUES
(2, 1, 'completed'),
(2, 2, 'completed'),
(2, 3, 'completed'),
(2, 5, 'completed');

INSERT INTO `guidance_step_progress` (`user_id`, `step_id`) VALUES
(2, 1), (2, 2), (2, 4), (2, 7);

INSERT INTO `roadmaps` (`id`, `user_id`, `career_id`, `title`, `summary`) VALUES
(1, 2, 1, 'Full-Stack PHP Developer 4-Week Path', 'Personalized weekly study plan targeting your MySQL gap, Core PHP mastery, and Git portfolio workflow.');

INSERT INTO `roadmap_tasks` (`roadmap_id`, `skill_id`, `lesson_id`, `week_number`, `title`, `description`, `resource_label`, `is_completed`, `completed_at`) VALUES
(1, 3, 5, 1, 'Solidify PHP Sessions & Password Hashing', 'Review password_hash(), password_verify(), and session_regenerate_id(true) in Core PHP.', 'Video: Core PHP Sessions & Secure Login Guide', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 3, 6, 1, 'Master PDO Prepared Statements & XSS Escaping', 'Practice parameterized INSERT/SELECT queries and htmlspecialchars() output escaping.', 'Example: PDO Prepared Statements & PRG Pattern', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 4, 7, 2, 'Close MySQL Gap: Foreign Keys & JOINs', 'Your MySQL quiz was 40%. Study normalization, 1NF, foreign keys, and INNER/LEFT JOIN syntax.', 'Video: MySQL Normalization, Foreign Keys & Joins', 0, NULL),
(1, 4, 8, 2, 'Practice SQL GROUP BY & Reporting Queries', 'Build 3 aggregate analytics queries using COUNT(), AVG(), and GROUP BY.', 'Note: PHP + MySQL Aggregate Reporting Queries', 0, NULL),
(1, 2, 4, 3, 'Advance CSS3 to Responsive Dark Design Tokens', 'Apply CSS Grid, Flexbox, and accessible focus outlines to a full dashboard interface.', 'Tutorial: Futuristic Dark Navy Design Tokens', 0, NULL),
(1, 6, 10, 4, 'Publish Capstone Project on GitHub', 'Initialize Git, write a clean README.md, and push feature branches for your portfolio.', 'Tutorial: Git Branching & Portfolio Setup', 0, NULL);

-- Internships
INSERT INTO `internships` (`id`, `title`, `company`, `role_name`, `location`, `work_mode`, `duration`, `stipend`, `required_skills_text`, `primary_skill_id`, `description`, `apply_url`, `is_active`) VALUES
(1, 'Core PHP & MySQL Web Intern', 'CloudNova Web Solutions', 'Junior PHP Web Intern', 'Pune / Remote', 'Hybrid', '3 Months (120 Hours)', 'INR 8,000 / month', 'HTML5, CSS3, Core PHP, MySQL', 3, 'Assist our product engineering team in building internal CRM modules using Core PHP, PDO prepared statements, and normalized MySQL schemas.', NULL, 1),
(2, 'Frontend UI/UX Developer Intern', 'PixelOrbit Studio', 'Frontend UI Intern', 'Bengaluru', 'Remote', '4 Months', 'INR 10,000 / month', 'HTML5, CSS3, UI/UX Design, Git & GitHub', 2, 'Design accessible dark-theme dashboards, responsive CSS Grid layouts, and clean semantic HTML interfaces.', NULL, 1),
(3, 'Database & Backend Engineering Intern', 'FinLedger Systems', 'Backend Database Intern', 'Hyderabad', 'On-site', '6 Months', 'INR 12,000 / month', 'MySQL, Core PHP, Cyber Security Basics', 4, 'Optimize relational queries, write safe database migrations, and audit session and SQL security across web modules.', NULL, 1),
(4, 'Junior Data & Python Analytics Intern', 'MetricPulse Analytics', 'Data Analytics Intern', 'Remote', 'Remote', '3 Months', 'INR 9,000 / month', 'Python, MySQL, SQL & Data Analytics', 5, 'Clean student and business datasets with Python scripts and write SQL aggregation reports for weekly leadership reviews.', NULL, 1),
(5, 'Software Engineering Trainee Intern', 'DevBridge Technologies', 'Software Engineer Intern', 'Mumbai', 'Hybrid', '6 Months', 'INR 15,000 / month', 'Python, Data Structures, Git & GitHub, MySQL', 8, 'Work alongside senior engineers on algorithmic modules, code reviews, Git branching workflows, and automated QA scripts.', NULL, 1),
(6, 'Application Security Testing Intern', 'ShieldStack Security', 'AppSec QA Intern', 'Remote', 'Remote', '3 Months', 'INR 11,000 / month', 'Cyber Security Basics, Core PHP, MySQL, HTML5', 9, 'Conduct OWASP Top 10 checks on sample PHP/MySQL apps including CSRF, XSS, and SQL injection verification.', NULL, 1);
