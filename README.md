# D-GRAM — Digital Gram Panchayat Management System (DGPMS)

**D-GRAM (DGPMS)** is a web-based PHP and MySQL application built to digitize Gram Panchayat services and rural local governance workflows. It provides dedicated portals for **Citizens**, **Employees**, and **Admins** to manage service applications, taxes, complaints, welfare schemes, feedback, and reporting from a single platform.

- **Live Homepage Preview (Vercel):** https://digital-gram.vercel.app/ *(serves the exact D-GRAM homepage from `public/`; login/database require PHP + MySQL)*
- **Full Interactive Backend (Free):** Runs on **PHP + MySQL** on **InfinityFree** (free hosting) or locally via **XAMPP**. (A `Dockerfile` is also included for Railway/Render.)

---

## Key Features

### Public Portal
- Landing page with hero carousel and service overview (`index.php`)
- Public catalog of government welfare schemes with detail modal (`view_schemes.php`)
- Panchayat contact page and inquiry form (`contact.php`)

### Citizen Portal
- Role-based dashboard showing applications, complaints, pending tax dues, personal summary, and recent activity (`citizen_dashboard.php`)
- Online service applications with document uploads and validation:
  - Building Permit (`apply_building.php`)
  - Trade License (`apply_trade.php`)
  - Water Connection (`apply_water.php`)
  - Welfare Scheme Applications (`apply.php`)
- Application & complaint status tracker (`track_status.php`)
- Online tax bills, **Razorpay** checkout with server-side verification, **UPI QR** self-assessment calculator & payment (`citizen_tax.php`), and printable payment receipts (`tax_receipt.php`)
- Grievance submission with optional GPS/evidence photo upload (`complaint.php`)
- Service ratings and feedback (`feedback.php`)
- Profile management with district, panchayat, ward, Aadhaar, and profile photo upload (`profile.php`)

### Employee Portal
- Work hub dashboard with pending queue, verified count, and quick actions (`employee_dashboard.php`)
- Application review workflow with remarks (`manage_applications.php`)
- Tax billing and offline payment recording (`manage_tax.php`)
- Complaint handling and responses (`manage_complaints.php`, `view_complaint.php`)
- Citizen feedback viewer (`view_feedback.php`), operational guidelines (`guidelines.php`), and CSV report exports (`reports.php`)

### Admin Portal
- Master control dashboard with live counts, tax collection stats, and **Chart.js** visualizations for users by role and complaint status (`admin_dashboard.php`)
- Final approval/rejection of service applications with automatic tax bill creation and HTML email notifications (`manage_applications.php`, `includes/email_functions.php`)
- Tax rate configuration and overdue 10% late-fine automation (`manage_tax.php`, `includes/tax_functions.php`)
- User management (`manage_users.php`), welfare scheme management (`manage_schemes.php`), complaint assignment (`view_complaint.php`), and CSV exports for users, taxes, and applications (`reports.php`)

---

## Tech Stack

| Layer | Technologies |
| --- | --- |
| Backend | PHP (procedural `mysqli`, sessions, cURL, GD for CAPTCHA) |
| Database | MySQL / MariaDB (`dgpms_db`) |
| Frontend | HTML5, CSS3, vanilla JavaScript |
| UI & Charts | Google Fonts, Font Awesome 6.4, Chart.js |
| Payments | Razorpay Checkout & API verification, UPI QR generation |
| Email | PHP `mail()` with HTML templates & local logging (`logs/`); bundled `includes/PHPMailer/` |
| Local Server | XAMPP (Apache + MySQL) |

---

## Local Setup (XAMPP)

1. **Clone the repository** into your XAMPP `htdocs` directory:
   ```bash
   git clone https://github.com/Vinayak9964/DIGITAL-GRAM.git
   ```
   (Or place it in `C:\xampp\htdocs\project`.)

2. **Start Apache and MySQL** in the XAMPP Control Panel.

3. **Create and import the database**:
   - Open phpMyAdmin (`http://localhost/phpmyadmin`).
   - Import `dgpms.sql` to create `dgpms_db` and load sample data.
   - Check DB credentials in `db.php` (defaults: `localhost`, `root`, empty password, `dgpms_db`).

4. **Run schema migrations** (visit once in your browser if using an older DB snapshot):
   - `migrate_db.php`
   - `migrate_otp.php`
   - `migrate_tax_v2.php`
   - `migrate_tax_v3.php`
   - `setup_security_columns.php`

5. **Configure database & Razorpay keys**:
   - Copy `config.example.php` to `config.php`.
   - Update `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME` (defaults match local XAMPP) and your `RAZORPAY_KEY_ID` / `RAZORPAY_KEY_SECRET`.
   - `config.php` is gitignored so credentials are never committed.

6. **Open the app**:
   - Visit `http://localhost/DIGITAL-GRAM/` (or `http://localhost/project/` depending on your folder name).

### Cloud Deployment (Full PHP + MySQL via Docker)

This repo includes a `Dockerfile` (PHP 8.2 + Apache with `mysqli` and `gd`) for **Railway** or **Render**:

1. Connect the GitHub repository (`Vinayak9964/DIGITAL-GRAM`) to your Railway or Render project (it will detect `Dockerfile` automatically).
2. Provision a **MySQL** database service and import `dgpms.sql`.
3. Set these environment variables on the PHP service:
   - `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME`
   - `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET` *(optional, for Razorpay payments)*
4. Run the migration scripts once in the browser if needed, then remove them from production.

> **Why isn't the full PHP app running on Vercel?** Vercel does not execute PHP or host MySQL databases natively. `vercel.json` serves only the static project showcase inside `public/` so visitors get a live preview without downloading raw `.php` files.

---

## Project Structure

```text
DIGITAL-GRAM/
├── index.php                  # Public landing page
├── db.php                     # Database connection
├── dgpms.sql                  # Database schema & sample seed data
├── config.example.php         # Template for local Razorpay credentials
├── admin_dashboard.php        # Admin analytics & control panel
├── employee_dashboard.php     # Employee work queue dashboard
├── citizen_dashboard.php      # Citizen dashboard
├── apply_*.php / services.php # Building, trade & water application modules
├── manage_*.php               # Admin/employee management pages
├── citizen_tax.php            # Citizen tax bills, Razorpay & UPI QR payments
├── tax_receipt.php            # Printable tax payment receipt
├── complaint.php / view_complaint.php # Grievance submission & handling
├── view_schemes.php           # Welfare schemes catalog
├── reports.php                # Reports & CSV export
├── css/                       # Stylesheets (style.css, dashboard.css)
├── img/                       # Logos, backgrounds & illustrations
├── includes/                  # Shared header/footer, tax/email helpers, PHPMailer
├── uploads/                   # Static welfare scheme banners (user uploads gitignored)
├── logs/                      # Local email/OTP logs (gitignored)
└── PROJECT_DOCUMENTATION.md   # Detailed technical documentation
```

---

## Detailed Documentation & Notes

For full database schema details, migration history, development timeline, and known issues/security hardening items, see [PROJECT_DOCUMENTATION.md](PROJECT_DOCUMENTATION.md).

> **Note for local testing:** This project is an academic/local XAMPP build. Before deploying to production, review the security items in [PROJECT_DOCUMENTATION.md](PROJECT_DOCUMENTATION.md#8-known-issues--recommended-improvements) (standardizing password hashing to `password_hash()`, restricting self-registration roles, switching queries to prepared statements, and removing utility/migration scripts from the web root).
