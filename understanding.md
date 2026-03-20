# College Placement Portal — Codebase Understanding

> **Project Type:** Open Ended Experiment (M4.01)  
> **Stack:** HTML · CSS · JavaScript · PHP · MySQL (LAMP on XAMPP)  
> **Roles:** Admin · Student · TPO (Training & Placement Officer)  
> **PRD Version:** v1.0

---

## 1. What This Project Does

A full-stack web application that **digitizes campus recruitment drives**. It replaces manual placement coordination with a structured workflow:

1. **Admin** creates companies, schedules placement drives, defines eligibility criteria, manages interview rounds, and publishes results.
2. **Students** register, build profiles (CGPA, marks, skills, resume), browse eligible drives, apply, and track their application status round-by-round.
3. **TPO/Teacher** views read-only analytics — department-wise placement stats, charts, and student status breakdowns.

---

## 2. Technology Stack

| Layer      | Technology           | Details                                                         |
|------------|----------------------|-----------------------------------------------------------------|
| Frontend   | HTML5 + CSS3 + JS    | Dark-themed UI, CSS custom properties, glassmorphism, Chart.js  |
| Backend    | PHP 8+ (MySQLi)      | Sessions, prepared statements, bcrypt password hashing          |
| Database   | MySQL                | 7 normalized tables with FK constraints, ENUMs, UNIQUE keys    |
| Server     | XAMPP (Apache)       | Local dev on `localhost/placement-portal`                       |
| Fonts      | Google Fonts         | Syne (headings), DM Sans (body), DM Mono (code/labels)         |

---

## 3. Folder Structure

```
placement-portal/
├── index.php                   → Redirect to login
├── login.php                   → Email + password authentication
├── register.php                → Student self-registration
├── logout.php                  → session_destroy() and redirect
├── db.php                      → MySQLi connection (credentials ONLY here)
├── auth_guard.php              → Session & role-based access control
├── flash.php                   → Session-based flash message helper
├── setup.php                   → One-time DB setup script
├── view_resume.php             → Resume PDF viewer
├── 403.php / 404.php           → Error pages
│
├── admin/                      → Admin module (9 files)
│   ├── _sidebar.php            → Shared admin sidebar navigation
│   ├── dashboard.php           → Global stats, quick actions
│   ├── companies.php           → CRUD for companies + eligibility
│   ├── drives.php              → Create/manage placement drives
│   ├── drive_detail.php        → Per-drive applicant view + bulk actions
│   ├── rounds.php              → Add interview rounds, update results
│   ├── students.php            → Student list with filters
│   ├── report.php              → Placement reports (filterable, printable)
│   └── users.php               → Create TPO accounts, reset passwords
│
├── student/                    → Student module (5 files)
│   ├── _sidebar.php            → Shared student sidebar navigation
│   ├── dashboard.php           → Applied/shortlisted/placed stats
│   ├── profile.php             → Edit CGPA, marks, skills, resume
│   ├── drives.php              → Browse eligible drives, apply
│   └── my_applications.php     → Track all applications + round results
│
├── tpo/                        → TPO module (2 files)
│   ├── _sidebar.php            → Shared TPO sidebar navigation
│   └── dashboard.php           → Department stats + Chart.js charts
│
├── actions/                    → Server-side action handlers (12 files)
│   ├── login_action.php        → Authenticate user, set session
│   ├── register_action.php     → Create user + student records
│   ├── apply_action.php        → Student applies to a drive
│   ├── save_company.php        → Add/edit company (admin)
│   ├── delete_company.php      → Remove company (admin)
│   ├── save_drive.php          → Add/edit drive (admin)
│   ├── save_round.php          → Add round to drive (admin)
│   ├── update_drive_status.php → Toggle drive status via AJAX
│   ├── update_app_status.php   → Change application status (admin)
│   ├── update_result.php       → Pass/fail per round (admin)
│   ├── update_profile.php      → Student profile updates
│   └── upload_resume.php       → PDF upload handler
│
├── assets/
│   ├── css/                    → main.css, admin.css, student.css
│   └── js/                     → main.js
│
├── sql/
│   ├── schema.sql              → 7 CREATE TABLE statements
│   └── seed.sql                → Sample data
│
└── uploads/
    ├── resumes/                → Student PDF uploads
    └── logos/                  → Company logo uploads
```

---

## 4. Database Schema (7 Tables)

### 4.1 `users` — Central authentication
| Column       | Type                            | Notes                          |
|--------------|---------------------------------|--------------------------------|
| `id`         | INT PK AI                       | Primary key                    |
| `name`       | VARCHAR(100)                    | Full name                      |
| `email`      | VARCHAR(150) UNIQUE             | Login identifier               |
| `password`   | VARCHAR(255)                    | bcrypt hash                    |
| `role`       | ENUM('admin','student','tpo')   | Controls dashboard routing     |
| `department` | VARCHAR(50)                     | CS / IT / ECE etc.             |
| `created_at` | TIMESTAMP                       | Auto-set on insert             |

### 4.2 `students` — Extended student profile (1:1 with users)
| Column        | Type              | Notes                       |
|---------------|-------------------|-----------------------------|
| `user_id`     | INT FK → users    | PK and FK (1:1)             |
| `reg_no`      | VARCHAR(25) UNIQUE| College register number     |
| `cgpa`        | DECIMAL(4,2)      | Eligibility filtering       |
| `backlogs`    | INT DEFAULT 0     | Active backlogs count       |
| `tenth_pct`   | DECIMAL(5,2)      | 10th marks percentage       |
| `twelfth_pct` | DECIMAL(5,2)      | 12th marks percentage       |
| `skills`      | TEXT              | Comma-separated or JSON     |
| `resume_path` | VARCHAR(255)      | Path to uploaded PDF        |

### 4.3 `companies` — Participating companies
| Column        | Type              | Notes                       |
|---------------|-------------------|-----------------------------|
| `id`          | INT PK AI         |                             |
| `name`        | VARCHAR(120)      |                             |
| `logo_path`   | VARCHAR(255)      | Optional company logo       |
| `description` | TEXT              | About the company           |
| `job_role`    | VARCHAR(100)      | e.g. Software Engineer      |
| `package_lpa` | DECIMAL(5,2)      | CTC in LPA                  |
| `min_cgpa`    | DECIMAL(4,2)      | Eligibility threshold       |
| `max_backlogs`| INT DEFAULT 0     | 0 = no backlogs allowed     |

### 4.4 `drives` — Scheduled recruitment drives
| Column          | Type                                    | Notes                    |
|-----------------|-----------------------------------------|--------------------------|
| `id`            | INT PK AI                               |                          |
| `company_id`    | INT FK → companies                      |                          |
| `drive_date`    | DATE                                    |                          |
| `venue`         | VARCHAR(200)                            |                          |
| `status`        | ENUM('upcoming','ongoing','closed')     | Controls visibility      |
| `last_apply_date`| DATE                                   | Application deadline     |

### 4.5 `applications` — Student-to-drive applications
| Column       | Type                                              | Notes                    |
|--------------|----------------------------------------------------|--------------------------|
| `id`         | INT PK AI                                          |                          |
| `student_id` | INT FK → users                                     |                          |
| `drive_id`   | INT FK → drives                                    | UNIQUE(student_id, drive_id) |
| `status`     | ENUM('applied','shortlisted','rejected','placed')  | Overall status           |
| `applied_at` | TIMESTAMP                                          |                          |

### 4.6 `rounds` — Interview rounds per drive
| Column       | Type              | Notes                              |
|--------------|-------------------|------------------------------------|
| `id`         | INT PK AI         |                                    |
| `drive_id`   | INT FK → drives   |                                    |
| `round_name` | VARCHAR(80)       | e.g. Aptitude, Technical, HR       |
| `round_order`| INT               | Display sequence                   |

### 4.7 `results` — Per-student result for each round
| Column          | Type                          | Notes                       |
|-----------------|-------------------------------|-----------------------------|
| `id`            | INT PK AI                     |                             |
| `application_id`| INT FK → applications         |                             |
| `round_id`      | INT FK → rounds               | UNIQUE(application_id, round_id) |
| `status`        | ENUM('pending','pass','fail') | Default: 'pending'          |

### Entity Relationships

```
users ──1:1──> students
companies ──1:N──> drives
drives ──1:N──> applications
drives ──1:N──> rounds
users (student) ──1:N──> applications
applications ──1:N──> results
rounds ──1:N──> results
```

---

## 5. User Roles & Permissions

| Capability                   | Admin | Student | TPO  |
|------------------------------|-------|---------|------|
| Manage companies (CRUD)      | ✅    | ❌       | ❌    |
| Create/manage drives         | ✅    | ❌       | ❌    |
| Add interview rounds         | ✅    | ❌       | ❌    |
| Update round results         | ✅    | ❌       | ❌    |
| Change application status    | ✅    | ❌       | ❌    |
| View all students            | ✅    | ❌       | ❌    |
| Generate placement reports   | ✅    | ❌       | ❌    |
| Create TPO/reset passwords   | ✅    | ❌       | ❌    |
| Self-register                | ❌    | ✅       | ❌    |
| Edit own profile/resume      | ❌    | ✅       | ❌    |
| Browse & apply to drives     | ❌    | ✅       | ❌    |
| Track application status     | ❌    | ✅       | ❌    |
| View department analytics    | ❌    | ❌       | ✅    |
| View placement charts        | ❌    | ❌       | ✅    |

---

## 6. Development Phases (from PRD)

### Phase 1 — Project Setup & Database
- Folder structure, `db.php` connection, `schema.sql`, `seed.sql`
- **Skills:** MySQL, PHP

### Phase 2 — Authentication System
- `login.php`, `register.php`, `logout.php`, `auth_guard.php`
- bcrypt password hashing, prepared statements, session management, role routing
- **Skills:** PHP Sessions, MySQL, HTML Forms, CSS, JS Validation, Password Hashing

### Phase 3 — Student Module
- Dashboard, profile editor, drive browser, apply action, application tracker
- Resume upload (PDF only, max 2MB)
- **Skills:** PHP, MySQL JOINs, HTML, CSS, JS/Fetch API, UX

### Phase 4 — Admin Module
- Dashboard, company CRUD, drive management, round management, result updates
- Student viewer, placement reports, user management
- AJAX status toggles, modal overlays
- **Skills:** PHP CRUD, MySQL Aggregates, JS Dynamic UI, HTML Tables, CSS, Role Guard

### Phase 5 — TPO Module, Polish & Testing
- TPO analytics dashboard with Chart.js
- Responsive design, error handling, flash messages
- Security audit (XSS, SQL injection, CSRF)
- README, setup docs, live demo
- **Skills:** MySQL GROUP BY/Aggregates, PHP, JS Chart.js, CSS Responsive, UX Testing, Security Audit

---

## 7. Architecture & Request Flow

```
Browser Request
    │
    ▼
index.php (redirects to login.php)
    │
    ▼
login.php ──POST──> actions/login_action.php
    │                    │
    │                    ▼
    │               Validates credentials (bcrypt verify)
    │               Sets $_SESSION['user_id'], $_SESSION['role']
    │                    │
    ▼                    ▼
Role-based redirect:
  ├── admin   → admin/dashboard.php
  ├── student → student/dashboard.php
  └── tpo     → tpo/dashboard.php

Each protected page:
  1. includes auth_guard.php (checks session + role)
  2. includes ../db.php (database connection)
  3. Renders HTML with embedded PHP
  4. Forms POST to actions/*.php handlers
  5. AJAX calls to actions/*.php for dynamic updates
```

---

## 8. Security Measures

- **Password storage:** `password_hash()` with `PASSWORD_BCRYPT`
- **SQL injection prevention:** Prepared statements (`mysqli_prepare`) everywhere
- **Session security:** `session_regenerate_id(true)` after login
- **Role-based access:** `auth_guard.php` included at top of every protected page
- **XSS prevention:** `htmlspecialchars()` on all output
- **File upload validation:** PDF only, max 2MB, renamed to `student_id_timestamp.pdf`
- **Error pages:** Custom 403 (access denied) and 404 (not found)

---

## 9. Frontend Design System

| Token          | Value                           | Usage                        |
|----------------|---------------------------------|------------------------------|
| `--bg`         | `#0c0f1a`                       | Page background              |
| `--surface`    | `#12172b`                       | Card/panel background        |
| `--surface2`   | `#1a2240`                       | Secondary surface            |
| `--accent`     | `#4f8cff`                       | Primary accent (blue)        |
| `--accent2`    | `#a78bfa`                       | Secondary accent (purple)    |
| `--accent3`    | `#34d399`                       | Success/student (green)      |
| `--warn`       | `#fbbf24`                       | Warning/TPO (amber)          |
| `--danger`     | `#f87171`                       | Error/admin (red)            |

**Design Philosophy:** Professional dark-theme, not "student-project-bland". Glass-morphism cards, staggered animations, responsive layouts.

---

## 10. How to Run

1. Start XAMPP (Apache + MySQL)
2. Create database: `CREATE DATABASE placement_portal;`
3. Import schema: `sql/schema.sql`
4. Import seed data: `sql/seed.sql`
5. Open `http://localhost/placement-portal/`
6. Default admin credentials are in `seed.sql`

---

## 11. Key Files Quick Reference

| File                    | Purpose                                    |
|-------------------------|--------------------------------------------|
| `db.php`                | Single source for DB credentials/connection|
| `auth_guard.php`        | Session validation + role enforcement      |
| `flash.php`             | Flash message helper (success/error)       |
| `setup.php`             | One-time database setup script             |
| `actions/*.php`         | All form/AJAX action handlers (12 total)   |
| `admin/_sidebar.php`    | Shared admin sidebar component             |
| `student/_sidebar.php`  | Shared student sidebar component           |
| `tpo/_sidebar.php`      | Shared TPO sidebar component               |
| `sql/schema.sql`        | Complete database schema (7 tables)        |
| `sql/seed.sql`          | Sample data for testing                    |
