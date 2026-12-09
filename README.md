# SkillPath AI — Smart Learning & Career Guidance System

**Tagline:** *Your Skills. Your Future. Your Path.*

SkillPath AI is a beginner-friendly, full-featured **Core PHP & MySQL** web application designed for a **120-hour BCA internship**. It helps students discover their skills, verify their knowledge with server-graded MCQ assessments, analyze strengths and skill gaps via deterministic PHP rule logic, match with suitable tech careers, study curated Learning Hub videos and notes, follow Beginner-to-Advanced step-by-step guidance, and track weekly learning roadmaps.

---

## Technology Stack

- **Backend:** Core PHP 8+ (PDO prepared statements, PHP Sessions, `password_hash()` / `password_verify()`, CSRF tokens, PRG redirects — **no frameworks**)
- **Database:** MySQL / MariaDB (`skillpath_ai`) managed via **phpMyAdmin**
- **Frontend:** Semantic **HTML5** & modern **CSS3** (Off-White `#F7F6F2` & Ivory `#FCFCF9` surfaces with Deep Teal `#0B7A6F`, Cosmic Purple `#5B3FD9`, and Cyber Rose `#C92463` accents) — **no JavaScript, no Bootstrap, no Node.js**
- **Local Server:** XAMPP (Apache + MySQL) or PHP built-in server + local MySQL

---

## Complete Folder Structure

```text
SkillPathAI/
├── README.md
├── index.php                       # Public landing page with live platform stats & workflow
├── login.php                       # Unified Student & Admin login
├── register.php                    # Student account registration
├── logout.php                      # Secure session destroy & logout
├── assets/
│   └── css/
│       └── style.css               # Responsive off-white futuristic CSS design system
├── config/
│   ├── app.php                     # App constants, auto BASE_URL detection, optional AI config
│   └── database.php                # PDO MySQL connection helper
├── database/
│   └── skillpath_ai.sql            # Complete MySQL schema (18 normalized tables) + seed data
├── includes/
│   ├── auth.php                    # Session auth guards, RBAC, CSRF helpers, XSS escaping
│   ├── layout.php                  # Shared semantic HTML5 portal & public layout templates
│   ├── analyzer.php                # Rule-based Student Skill Analyzer engine (Core PHP)
│   ├── career_matcher.php          # Career match % & missing skills calculator (Core PHP)
│   ├── roadmap_generator.php       # Personalized weekly study roadmap builder (Core PHP)
│   └── ai_mentor.php               # Optional AI Career Mentor (offline rules + optional API)
├── student/
│   ├── dashboard.php               # Student overview, KPIs, analysis, careers & progress
│   ├── profile.php                 # Personal, academic, interests & learning goals editor
│   ├── skills.php                  # Select skills & Beginner / Intermediate / Advanced levels
│   ├── assessments.php             # Available MCQ quizzes & past attempt history
│   ├── take_assessment.php         # Take MCQ quiz (answers hidden before server-side grading)
│   ├── assessment_result.php       # Score breakdown & question-by-question answer review
│   ├── analyzer.php                # Full rule-based skill analyzer report & recommendations
│   ├── careers.php                 # Ranked career matching with missing skills & roadmap CTA
│   ├── learning_hub.php            # Filterable videos, notes, tutorials & practical examples
│   ├── lesson_view.php             # Detailed study notes, code snippets & completion tracking
│   ├── guidance.php                # Step-by-step guidance (Beginner -> Advanced) & next step
│   ├── roadmap.php                 # Weekly learning roadmap tasks & progress % tracker
│   ├── ai_mentor.php               # Career Mentor (works offline via rules or optional LLM API)
│   └── internships.php             # Active internship opportunities matched to student skills
└── admin/
    ├── dashboard.php               # Admin overview: student counts, quiz stats & shortcuts
    ├── students.php                # View, search, edit, activate/deactivate & delete students
    ├── skills.php                  # CRUD for skills catalog
    ├── careers.php                 # CRUD for careers & required skill weight mapping
    ├── assessments.php             # CRUD for MCQ assessments & 4-option questions
    ├── reports.php                 # Filterable student assessment performance reports
    ├── learning.php                # CRUD for learning topics, videos, notes & code examples
    ├── guidance.php                # CRUD for step-by-step skill guidance & exercises
    ├── roadmaps.php                # Create student roadmaps & manage weekly tasks
    └── internships.php             # CRUD for internship listings
```

---

## Step-by-Step XAMPP & phpMyAdmin Setup

1. **Install & Start XAMPP**
   - Launch XAMPP Control Panel and start **Apache** and **MySQL**.
2. **Copy Project Files**
   - Copy this entire project folder into your XAMPP `htdocs` directory (for example, `C:\xampp\htdocs\skillpath-ai` on Windows or `/Applications/XAMPP/htdocs/skillpath-ai` on macOS).
   - `config/app.php` automatically detects the folder name (`BASE_URL`), so links and CSS work under any folder name.
3. **Import Database in phpMyAdmin**
   - Open `http://localhost/phpmyadmin`.
   - Click **Import** in the top menu.
   - Select `database/skillpath_ai.sql` and click **Go**.
   - This creates the `skillpath_ai` database, all relational tables with foreign keys, 10 skills, 6 careers, 30 MCQs across 6 assessments, 10 Learning Hub lessons, 16 step-by-step guidance modules, 6 internships, and demo user accounts.
4. **Verify Database Credentials**
   - Default credentials in `config/app.php` match standard XAMPP (`DB_HOST = 127.0.0.1`, `DB_USER = root`, `DB_PASS = ''`). If your MySQL root user has a password, update `DB_PASS` in `config/app.php` or set `SKILLPATH_DB_PASS`.
5. **Open the Website**
   - Visit `http://localhost/skillpath-ai/` in your browser.

---

## Demo Login Accounts

| Role | Email | Password | Notes |
| :--- | :--- | :--- | :--- |
| **Student (Populated)** | `aarav@student.edu` | `Student@123` | Pre-loaded profile, skills, quiz attempts & roadmap |
| **Student (Starter)** | `priya@student.edu` | `Student@123` | Starter student account for testing fresh workflows |
| **Administrator** | `admin@skillpath.ai` | `Admin@123` | Full admin panel access |

---

## Step-by-Step Implementation Plan (120-Hour BCA Internship)

1. **Phase 1 (Hours 1–20): Database & Environment Setup**
   - Design ER diagram and normalized `skillpath_ai` schema (`users`, `student_profiles`, `skills`, `user_skills`, `careers`, `career_skills`, `assessments`, `assessment_questions`, `assessment_attempts`, `learning_topics`, `learning_lessons`, `lesson_progress`, `guidance_steps`, `roadmaps`, `roadmap_tasks`, `internships`).
   - Build `config/app.php` and `config/database.php` using PDO.
2. **Phase 2 (Hours 21–35): Security, Authentication & Design System**
   - Implement `includes/auth.php` (sessions, `password_hash`, CSRF tokens, RBAC) and `includes/layout.php`.
   - Craft `assets/css/style.css` with Off-White surfaces, Deep Teal, Cosmic Purple, and Cyber Rose tokens plus responsive `@container` tables.
   - Build `index.php`, `register.php`, `login.php`, and `logout.php`.
3. **Phase 3 (Hours 36–65): Student Profile, Skills & MCQ Assessments**
   - Build `student/profile.php` and `student/skills.php`.
   - Build `student/assessments.php`, `student/take_assessment.php` (ensuring `correct_option` is never queried before POST), and `student/assessment_result.php`.
4. **Phase 4 (Hours 66–90): Rule Engines, Learning Hub, Guidance & Roadmaps**
   - Implement Core PHP logic in `includes/analyzer.php`, `includes/career_matcher.php`, and `includes/roadmap_generator.php`.
   - Build `student/dashboard.php`, `student/analyzer.php`, `student/careers.php`, `student/learning_hub.php`, `student/lesson_view.php`, `student/guidance.php`, and `student/roadmap.php`.
5. **Phase 5 (Hours 91–110): Admin Panel, Optional AI Mentor & Internships**
   - Build all 10 `admin/*.php` CRUD & reporting modules.
   - Add `includes/ai_mentor.php` + `student/ai_mentor.php` and `student/internships.php`.
6. **Phase 6 (Hours 111–120): Testing & Verification**
   - Test complete student workflow (`Register → Login → Profile → Skills → MCQ → Analyzer → Career Match → Learning Hub → Guidance → Roadmap → Progress`) and admin CRUD operations.

---

## Optional AI Career Mentor Configuration

By default (`AI_API_KEY` empty), `student/ai_mentor.php` runs in **Smart Rule-Based Mentor (Offline Core PHP)** mode so every feature works locally without internet or API keys.

To optionally enable live LLM responses using PHP cURL:
1. Set `SKILLPATH_AI_API_KEY` environment variable (or update `AI_API_KEY` in `config/app.php`).
2. Optionally adjust `AI_API_ENDPOINT` and `AI_MODEL` in `config/app.php`.
