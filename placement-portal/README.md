# 🎓 College Placement Portal

A complete database-driven multi-tiered web application for managing campus recruitment drives, student applications, and placement outcomes.

**Stack:** PHP · MySQL · HTML · CSS · JavaScript  
**Roles:** Admin · Student · TPO/Teacher  
**Lab:** Open Ended Experiment — M4.01 (CO4)

---

## ⚡ Quick Setup (XAMPP)

### Prerequisites
- XAMPP (or WAMP/LAMP) with Apache + MySQL running
- PHP 7.4+ (8.x recommended)

### Steps

**1. Place the project in your web root**
```
C:\xampp\htdocs\placement-portal\     (Windows)
/opt/lampp/htdocs/placement-portal/   (Linux)
```

**2. Import the database schema**

Open **phpMyAdmin** → SQL tab → paste and run the contents of `sql/schema.sql`

This creates the `placement_portal` database and all 7 tables.

**3. Seed the database (two options)**

**Option A — Browser (Recommended):**  
Open: `http://localhost/placement-portal/setup.php`  
Click **"Run Setup & Seed Database"**  
This inserts all sample data with proper bcrypt-hashed passwords.

**Option B — phpMyAdmin:**  
Edit `sql/seed.sql` — replace every `{BCRYPT_HASH_*}` placeholder with  
the output of `php -r "echo password_hash('Admin@123', PASSWORD_BCRYPT);"` etc.  
Then import in phpMyAdmin.

**4. Configure DB credentials (if needed)**

Edit `db.php` and update:
```php
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');       // your MySQL password (blank for default XAMPP)
```

**5. Open the app**

Browse to: `http://localhost/placement-portal/`

---

## 🔐 Default Login Credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@portal.com | Admin@123 |
| TPO | tpo@portal.com | Tpo@1234 |
| Student (CGPA 9.1) | arjun@student.com | Student@1 |
| Student (CGPA 8.5) | priya@student.com | Student@2 |
| Student (CGPA 7.2, 1 backlog) | rahul@student.com | Student@3 |
| Student (CGPA 8.0) | sneha@student.com | Student@4 |
| Student (CGPA 6.5, 2 backlogs) | kiran@student.com | Student@5 |

---

## 📁 Project Structure

```
placement-portal/
├── index.php               → Redirects to login
├── login.php               → Login for all roles
├── register.php            → Student self-registration
├── logout.php              → Destroys session
├── 403.php                 → Access denied page
├── 404.php                 → Not found page
├── db.php                  → DB connection (credentials here)
├── auth_guard.php          → Session + role validation
├── flash.php               → Flash message helpers
├── setup.php               → One-click DB seeder (delete after use!)
│
├── admin/                  → Admin-only pages
├── student/                → Student-only pages
├── tpo/                    → TPO read-only pages
├── actions/                → POST-only action handlers
│
├── assets/
│   ├── css/main.css        → Global styles + design tokens
│   └── js/main.js          → Client-side JS
│
├── uploads/
│   ├── resumes/            → Student PDF uploads
│   └── logos/              → Company logo uploads
│
└── sql/
    ├── schema.sql          → CREATE TABLE statements
    └── seed.sql            → Sample data (use setup.php instead)
```

---

## 🗄️ Database Tables

| Table | Purpose |
|-------|---------|
| `users` | All user accounts (admin, student, tpo) |
| `students` | Extended academic profile for students |
| `companies` | Recruiting companies + eligibility criteria |
| `drives` | Recruitment drives (per company, per date) |
| `applications` | Student → drive application records |
| `rounds` | Interview rounds per drive |
| `results` | Per-student result per round |

---

## 🚧 Development Phases

| Phase | Status | Description |
|-------|--------|-------------|
| **Phase 1** | ✅ Complete | Project setup, DB schema, seed data |
| **Phase 2** | 🔲 Pending | Authentication (login, register, sessions) |
| **Phase 3** | 🔲 Pending | Student module (dashboard, drives, apply) |
| **Phase 4** | 🔲 Pending | Admin module (companies, drives, results) |
| **Phase 5** | 🔲 Pending | TPO module, polish, security audit |

---

## 🔒 Security Notes

- Passwords stored as bcrypt hashes via `password_hash()`
- All DB queries use prepared statements (no SQL injection)
- All output wrapped in `htmlspecialchars()` (no XSS)
- Upload directory protected by `.htaccess`
- Role verified server-side on every protected page
- **Delete `setup.php` after running setup**
