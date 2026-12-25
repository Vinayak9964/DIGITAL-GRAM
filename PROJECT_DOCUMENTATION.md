# D-GRAM / DGPMS — Project Documentation

## 1. Project Overview

**D-GRAM (Digital Gram Panchayat Management System / DGPMS)** is a web-based PHP and MySQL application built for digitizing rural local governance workflows on a local **XAMPP** stack. It provides a unified portal for three user roles:

- **Citizen** — apply for panchayat services (building plans, trade licenses, water connections), view welfare schemes, file complaints with photo evidence, pay taxes online, submit feedback, track statuses, and manage their profile.
- **Employee** — review pending citizen applications, manage tax billing/collections, handle assigned grievances, view citizen feedback, check operational guidelines, and export reports.
- **Admin** — oversee the entire system with analytics dashboards, user management, final application approvals, tax rate configuration, scheme management, complaint assignment, feedback monitoring, and CSV report exports.

### Technology Stack

| Layer | Technology |
| --- | --- |
| Backend | PHP (procedural `mysqli`, sessions, cURL, GD for CAPTCHA) |
| Database | MySQL / MariaDB (`dgpms_db`) |
| Frontend | HTML5, CSS3 (`css/style.css`, `css/dashboard.css`), vanilla JavaScript |
| UI Libraries (CDN) | Google Fonts (`DM Sans`, `Outfit`, `Inter`), Font Awesome 6.4.0, Chart.js |
| Payments | Razorpay Checkout & REST API verification (`citizen_tax.php`) + UPI QR code generation (`api.qrserver.com`) |
| Email | Native PHP `mail()` with HTML templates (`includes/email_functions.php`, `includes/mail_helper.php`) and local file logging; bundled `includes/PHPMailer/` library |
| Server Environment | XAMPP (Apache + MySQL) at `c:\xampp\htdocs\project` |

---

## 2. Project Structure

```text
project/
├── index.php                  # Public landing page with hero carousel & portal overview
├── welcome.html               # Standalone welcome screen linking into the portal
├── db.php                     # MySQL connection configuration (dgpms_db)
├── dgpms.sql                  # Base database schema & sample seed data (v2.0)
├── css/
│   ├── style.css              # Global public & form styling
│   └── dashboard.css          # Role dashboard sidebar/topbar/card layout
├── img/                       # Logos, backgrounds, and illustrations
├── includes/
│   ├── header.php             # Shared top navigation bar & stylesheet imports
│   ├── footer.php             # Shared footer
│   ├── tax_functions.php      # Tax calculation, overdue fine updates, and stats helpers
│   ├── email_functions.php    # HTML email notification helper + email log writer
│   ├── mail_helper.php        # Password-reset OTP email sender + log writer
│   └── PHPMailer/             # Bundled PHPMailer library
├── logs/                      # Local email/OTP logs
├── uploads/                   # Uploaded application docs, scheme images & complaint photos
│   └── complaints/            # GPS/evidence photos attached to citizen complaints
├── scratch/                   # One-off dev/debug/seed helper scripts
└── [feature, migration, and utility PHP files listed below]
```

---

## 3. Database Schema (`dgpms_db`)

### Core Tables (from [dgpms.sql](file:///c:/xampp/htdocs/project/dgpms.sql))

| Table | Purpose | Key Columns |
| --- | --- | --- |
| `users` | Stores Admin, Employee, and Citizen accounts | `user_id`, `name`, `email` (unique), `password`, `role` (`admin`/`employee`/`citizen`), `phone`, `address`, `district`, `panchayat`, `ward`, `aadhar_number` (unique), `profile_photo`, `is_active`, `reset_token`, `reset_token_expiry` |
| `applications` | Service requests for building, trade, and water | `application_id`, `user_id` (FK), `type` (`building`/`trade`/`water`), `details` (JSON/text), `document_path`, `status`, `reviewed_by` (FK), `approved_by` (FK), `remarks` |
| `complaints` | Citizen grievances and resolution tracking | `complaint_id`, `user_id` (FK), `subject`, `message`, `gps_image`, `category` (`road`/`water`/`electricity`/`sanitation`/`other`), `status` (`pending`/`in_progress`/`resolved`), `handled_by` (FK), `response` |
| `tax_settings` | Admin-configurable tax rates | `id`, `tax_type`, `category`, `rate`, `updated_at` |
| `tax_records` | Generated and self-assessed tax bills & payments | `id`, `citizen_id` (FK), `tax_type`, `calculation_details`, `amount`, `due_date`, `status` (`pending`/`paid`/`overdue`), `fine_amount`, `total_amount`, `payment_date`, `receipt_number` |
| `schemes` | Government welfare schemes | `scheme_id`, `scheme_name`, `description`, `eligibility`, `benefits`, `last_date`, `is_active`, `created_by` (FK) |
| `scheme_applications` | Citizen applications for welfare schemes | `id`, `user_id` (FK), `scheme_id` (FK), `reason`, `document_path`, `status` (`pending`/`approved`/`rejected`), `reviewed_by` (FK), `remarks` |
| `feedback` | Citizen service ratings & comments | `feedback_id`, `user_id` (FK), `subject`, `message`, `rating` (1–5) |
| `notices` | Public panchayat notices | `notice_id`, `title`, `content`, `posted_by` (FK), `is_active` |

### Default Seed Data in `dgpms.sql`

- **Tax Rates**: Building (`rate_per_sqft`: 5.00), Trade (`small_shop`: 1000.00, `medium_business`: 3000.00, `large_business`: 5000.00), Water (`rate_per_unit`: 10.00).
- **Sample Schemes**: PM Awas Yojana, Old Age Pension, Free Water Connection, Skill Development.
- **Sample Notices**: Monthly Panchayat Meeting, Tax Payment Reminder.
- **Sample Accounts**: Admin (`admin@dgpms.com`), Employee (`emp@dgpms.com`), Citizen (`citizen@dgpms.com`) — see Section 8 regarding password hashing mismatch.

### Runtime / Migration Schema Additions

Additional columns and enum updates added via migration scripts or lazy `ALTER TABLE` checks:

- `applications.status` expanded to `pending`, `under_review`, `verified`, `approved`, `rejected`, `completed` (`migrate_db.php`).
- `users.otp` added for OTP verification (`migrate_otp.php`).
- `users.security_question` & `users.security_answer` added (`setup_security_columns.php`).
- `users.district`, `users.panchayat`, `users.ward` auto-checked/added in `profile.php`.
- `complaints.gps_image` auto-checked/added in `complaint.php`.
- `tax_settings.tax_type` & `tax_records.tax_type` expanded to include `garbage` and `vehicle`, plus `tax_percentage` (10.00), `sanitation_fee` (500.00), and `vehicle_tax` (1000.00) (`migrate_tax_v3.php`).
- `tax_records.upi_id` auto-checked/added in `citizen_tax.php` to store Razorpay payment IDs or UPI transaction IDs.

---

## 4. Features & Modules Built

### A. Public Portal
- **`index.php`**: Landing page with a hero carousel, navigation, and overview of D-GRAM services.
- **`welcome.html`**: Simple entry splash screen linking to `index.php`.
- **`view_schemes.php`**: Public catalog of welfare schemes with card layout and detail modal.
- **`contact.php`**: Contact information and inquiry submission form.

### B. Authentication & Security Utilities
- **`login.php`**: Email/password login using `password_verify()` and role-based session setup (`user_id`, `role`, `name`).
- **`register.php`**: Account registration with email uniqueness check, `password_hash()`, and role selector.
- **`logout.php`**: Session termination and redirect.
- **`dashboard.php`**: Role router redirecting logged-in users to `admin_dashboard.php`, `employee_dashboard.php`, or `citizen_dashboard.php`.
- **`captcha.php`**: GD-generated 5-character PNG CAPTCHA (excluding ambiguous characters like `0`, `O`, `1`, `I`, `l`) stored in `$_SESSION['captcha']`.
- **`forgot_password.php`**: Multi-step email verification and password reset flow updating passwords with `password_hash()`.
- **`verify_otp.php` / `reset_password.php`**: OTP verification and reset workflow tied to `users.otp` and `reset_token_expiry` (with legacy `forgot_password_old.php` also retained).

### C. Role-Based Dashboards
- **`admin_dashboard.php`**: Master control portal showing user/complaint/scheme/pending-application counts, tax collection metrics (total collected, monthly, overdue badge), quick links to approval queues, and two interactive **Chart.js** visualizations (Users by Role bar chart, Complaint Status doughnut chart).
- **`employee_dashboard.php`**: Work hub displaying pending tasks, verified-by-me count, success rate indicator, pending applications work queue table, and internal communications panel.
- **`citizen_dashboard.php`**: Overview displaying total applications, approved count, complaints, payable tax dues (clicking navigates to `citizen_tax.php`), personal profile summary (district, panchayat, ward, masked Aadhaar), and combined recent activity feed (applications + complaints).

### D. Service Applications & Approval Workflow
- **`services.php`**: Citizen service directory linking to application forms.
- **`apply.php`**: General document-upload application form supporting both service applications and `scheme_applications`.
- **`apply_building.php`**: Building permit application with 10-digit mobile and 12-digit Aadhaar regex validation, JSON metadata storage (dimensions, floors, area sq.ft, construction type, purpose), and property/plan document uploads.
- **`apply_trade.php`**: Trade license application capturing business name, nature, type, scale, location, duration, employee count, and document uploads (`aadhar_card`, `shop_photo`, `rental_doc`).
- **`apply_water.php`**: Water connection application capturing property/ownership details, connection type, pipe size, usage units, and supporting document uploads.
- **`manage_applications.php`**: Staff review queue for employees (`pending`, `under_review`) and admins (`verified`, `approved`, `rejected`). Supports remarks, tracks `reviewed_by` / `approved_by`, automatically generates a pending tax bill when an application is approved, and sends HTML email notifications via `includes/email_functions.php`.
- **`track_status.php`**: Citizen tracker displaying both submitted service applications and complaints with color-coded status badges.

### E. Tax Management & Online Payments
- **`includes/tax_functions.php`**:
  - `calculateTax()` — computes building tax (`area × rate_per_sqft × tax_percentage / 100`), trade tax (fixed rate by business category), and water tax (`units × rate_per_unit`).
  - `updateOverdueTax()` — automatically marks past-due `pending` bills as `overdue` and applies a **10% late fine**.
  - `getTaxStats()` — aggregates collected, pending, total fines, and overdue counts.
- **`manage_tax.php`**: Admin/employee interface with tabs for dashboard stats, generating citizen tax bills, recording manual/offline payments, and updating `tax_settings` rates.
- **`citizen_tax.php`**: Citizen billing portal supporting:
  - Category filtering and overdue summary.
  - **Razorpay Checkout** payment modal with server-side cURL verification against the Razorpay Payments API.
  - **Self-Assessment Tax Calculator & UPI QR** generator with instant payment recording.
  - Generation of receipt numbers (`ONL-...`, `ONL-SELF-...`).
- **`tax_receipt.php`**: Printable payment receipt with a `PAID` watermark, citizen/payment details, and authorization check so citizens can only view their own receipts.

### F. Grievance / Complaint Management
- **`complaint.php`**: Citizen complaint submission with category selection (`road`, `water`, `electricity`, `sanitation`, `other`), optional GPS/evidence photo upload (JPEG/PNG/GIF, max 5 MB saved to `uploads/complaints/`), and ticket ID generation.
- **`manage_complaints.php`**: Staff inbox with status filters (`pending`, `in_progress`, `resolved`), photo thumbnail preview, and assigned handler visibility.
- **`view_complaint.php`**: Detailed complaint view allowing staff to update status, post an official response, and (for admins) assign complaints to active employees.

### G. Welfare Schemes, Feedback, Users, Reports & Profile
- **`manage_schemes.php`**: Admin page to add and delete welfare schemes.
- **`feedback.php`**: Citizen 1–5 star service rating form and personal feedback history.
- **`view_feedback.php`**: Admin/employee table displaying citizen ratings and comments.
- **`manage_users.php`**: Admin directory to list, add, and delete user accounts (with self-delete protection).
- **`profile.php`**: Shared profile editor allowing users to update contact info, Aadhaar, district/panchayat/ward, and upload a profile photo.
- **`reports.php`**: Admin/employee analytics page with **CSV exports** for `users`, `tax`, and `apps` (`?export=users|tax|apps`).
- **`guidelines.php`**: Employee resource and FAQ page.

---

## 5. Development Timeline (from file modification timestamps)

| Period | Work Completed |
| --- | --- |
| **Late March 2026** | Core foundation: `db.php`, `logout.php`, `dashboard.php` router, `contact.php`, initial `apply.php`. |
| **Early – Mid April 2026** | Dashboard styling (`css/dashboard.css`), `services.php`, `manage_users.php`, DB migration (`migrate_db.php`, `migrate_otp.php`), `mail_helper.php`, password reset (`reset_password.php`, `forgot_password_old.php`), diagnostic checks (`check_schema.php`, `db_check*.php`), and initial tax v2 schema (`migrate_tax_v2.php`). |
| **Early May 2026** | Major tax & portal expansion: `css/style.css`, `migrate_tax_v3.php`, `includes/tax_functions.php`, `manage_tax.php`, `reports.php`, `guidelines.php`, `captcha.php`, specialized forms (`apply_building.php`, `apply_trade.php`, `apply_water.php`). |
| **Mid May 2026** | UI & module refinement: `index.php`, `includes/header.php`, `includes/footer.php`, `login.php`, `verify_otp.php`, `tax_receipt.php`, `view_schemes.php`, `manage_schemes.php`, `profile.php`, `complaint.php`, `manage_complaints.php`, `clean_dummy_tax_data.php`, updated `dgpms.sql`. |
| **Late May – Early June 2026** | Security columns & dashboard/workflow updates: `check_security_columns.php`, `setup_security_columns.php`, updated `forgot_password.php`, `register.php`, `feedback.php`, `view_feedback.php`, `admin_dashboard.php`, `employee_dashboard.php`, `citizen_dashboard.php`, `view_complaint.php`, `track_status.php`. |
| **Early July 2026** | Email notification & payment integration updates: `includes/email_functions.php`, `manage_applications.php`, `citizen_tax.php`. |

---

## 6. Migrations & Utility Scripts

| Script | Purpose |
| --- | --- |
| `migrate_db.php` | Updates `applications.status` and `complaints.status` ENUM definitions |
| `migrate_otp.php` | Adds `otp` column to `users` |
| `migrate_tax_v2.php` | Creates `tax_settings` and `tax_records` tables and migrates data from legacy `tax` table if present |
| `migrate_tax_v3.php` | Adds `garbage` & `vehicle` tax types and `tax_percentage` / flat-fee settings |
| `setup_security_columns.php` | Adds `security_question` and `security_answer` columns to `users` |
| `check_security_columns.php` | Verifies whether security question/answer columns exist |
| `clean_dummy_tax_data.php` | Removes known sample/dummy pending tax records and test-user bills |
| `check_schema.php`, `db_check.php`, `db_check_complaints.php` | Quick database verification utilities |
| `scratch/*.php` | Temporary development, debugging, seeding, and verification scripts |

---

## 7. Local Setup Instructions (XAMPP)

1. Copy/place the project folder at `c:\xampp\htdocs\project`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) and import [dgpms.sql](file:///c:/xampp/htdocs/project/dgpms.sql) to create `dgpms_db`.
4. Verify database credentials in [db.php](file:///c:/xampp/htdocs/project/db.php) (`localhost`, `root`, empty password, `dgpms_db`).
5. Run required migrations once in the browser if upgrading an older DB snapshot:
   - `migrate_db.php`
   - `migrate_otp.php`
   - `migrate_tax_v2.php`
   - `migrate_tax_v3.php`
   - `setup_security_columns.php`
6. Open the portal at `http://localhost/project/`.
7. *(Optional)* Configure `php.ini` / `sendmail.ini` (or wire up `includes/PHPMailer/`) for live SMTP emails; otherwise emails/OTPs are recorded locally under `logs/`.

---

## 8. Known Issues & Recommended Improvements

The following items were identified during codebase review and are recommended for future cleanup before any production deployment:

1. **Missing include in `manage_applications.php`**: Calls `calculateTax()` when an application is approved, but does not `require_once 'includes/tax_functions.php'`. Add the include to prevent a fatal undefined-function error on approval.
2. **Password hashing inconsistency**: `login.php`, `register.php`, and `forgot_password.php` use `password_hash()` / `password_verify()`, whereas `dgpms.sql` seed data, `manage_users.php`, and `reset_password.php` use `MD5()`. Standardize all paths on `password_hash()` / `password_verify()`.
3. **Payment credentials setup**: Razorpay API keys are loaded from a gitignored `config.php` (copied from `config.example.php`). Rotate any previously exposed test keys if needed and use environment variables in production.
4. **Open role selection on signup**: `register.php` allows any public visitor to register with the `admin` or `employee` role. Restrict self-registration to `citizen` and create staff accounts only via `manage_users.php`.
5. **Security hardening**:
   - Replace string-interpolated `mysqli_query()` calls with prepared statements (`mysqli_prepare`) to prevent SQL injection.
   - Ensure consistent `htmlspecialchars()` escaping on rendered fields (e.g., error messages, remarks, descriptions).
   - Restrict/validate uploaded file extensions and MIME types across `apply*.php`, and add CSRF tokens to state-changing forms.
   - Update `forgot_password.php` so resetting a password requires verified proof of email ownership (OTP or signed reset token) instead of only submitting an email address.
6. **Minor bugs & dead code**:
   - `verify_otp.php` and `reset_password.php` redirect to `forgot password.php` (with a space) instead of `forgot_password.php`.
   - `citizen_tax.php` overwrites `$msg` unconditionally after the `if (empty($upi_id))` validation block during self-assessment payment.
   - `includes/email_functions.php` writes to `logs/email_log.txt`, while `includes/mail_helper.php` writes to `logs/emails.log`.
   - Remove or move out of web root temporary scripts (`scratch/`, `clean_dummy_tax_data.php`, `migrate_*.php`, `db_check*.php`, `forgot_password_old.php`).
