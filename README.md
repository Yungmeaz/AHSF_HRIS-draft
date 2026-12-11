# AHSF-HRIS

**Web-Based Human Resource Information System**  
for Employee Records and Personnel Management  
at Albarka Health Spring Foundation, Sokoto State

---

## Project Overview

This is an academic project (M.Sc. Information Technology – Iconic Open University) focused on designing and implementing a web-based HRIS to manage employee records, attendance, leave, contracts, qualifications, and related personnel functions for Albarka Health Spring Foundation.

### Core Modules
- Employee Management
- Attendance Tracking
- Leave Management
- Timesheets
- Contracts
- Qualifications
- System Management / Administration

## Technology Stack
- **Backend**: PHP (plain PHP, no framework)
- **Database**: MySQL / MariaDB
- **Frontend**: HTML, CSS, JavaScript (Bootstrap recommended)
- **Server**: Apache (with mod_rewrite)

## Folder Structure

```
AHSF-HRIS/
├── assets/                 # CSS, JS, images, logos
├── config/                 # Database and application configuration
├── database/               # SQL schema and migration files
├── includes/               # Reusable PHP components (header, footer, auth, etc.)
├── documentation/          # Project documentation, screenshots, diagrams
├── uploads/                # Employee documents (protected)
├── modules/                # Feature modules
│   ├── employees/
│   ├── attendance/
│   ├── leave/
│   ├── timesheets/
│   ├── contracts/
│   ├── qualifications/
│   └── management/
├── index.php
├── login.php
└── logout.php
```

## Setup Instructions

1. Clone or download this repository.
2. Create a MySQL database (e.g., `ahsf_hris`).
3. Import the schema:
   ```sql
   mysql -u root -p ahsf_hris < database/schema.sql
   ```
4. Update database credentials in `config/db.php`.
5. Point your web server document root to this folder (or place it in `htdocs` / `www`).
6. Ensure the `uploads/` folder is writable by the web server but not publicly accessible (`.htaccess` is already included).

## Default Login (after setup)
- Create an admin user manually in the `users` table after importing the schema, or add a registration/seed script later.

## Security Notes
- Never commit real database credentials.
- Keep `uploads/` protected.
- Use prepared statements for all database queries.
- Implement proper session management and role-based access control.

## License

This project is licensed under the MIT License – see the [LICENSE](LICENSE) file for details.

---

**Author**: [Your Name]  
**Institution**: Iconic Open University  
**Year**: 2026
