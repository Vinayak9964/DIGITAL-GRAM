-- ============================================
-- D-GRAM
-- Database: dgpms_db
-- Version: 2.0
-- ============================================

CREATE DATABASE IF NOT EXISTS dgpms_db;
USE dgpms_db;

-- ============================================
-- TABLE: users
-- Stores Admin, Employee, Citizen
-- ============================================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'employee', 'citizen') NOT NULL,
    phone VARCHAR(15),
    address TEXT,
    district VARCHAR(100),
    panchayat VARCHAR(100),
    ward VARCHAR(50),
    aadhar_number VARCHAR(20) UNIQUE,
    profile_photo VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    reset_token VARCHAR(255) DEFAULT NULL,
    reset_token_expiry DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE: applications
-- Citizen service requests
-- ============================================
CREATE TABLE applications (
    application_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('building', 'trade', 'water') NOT NULL,
    details TEXT,
    document_path VARCHAR(255) DEFAULT NULL,
    status ENUM('pending', 'under_review', 'approved', 'rejected') DEFAULT 'pending',
    reviewed_by INT DEFAULT NULL,
    approved_by INT DEFAULT NULL,
    remarks TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ============================================
-- TABLE: complaints
-- Complaints submitted by citizens
-- ============================================
CREATE TABLE complaints (
    complaint_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    gps_image VARCHAR(255) DEFAULT NULL,
    category ENUM('road', 'water', 'electricity', 'sanitation', 'other') DEFAULT 'other',
    status ENUM('pending', 'in_progress', 'resolved') DEFAULT 'pending',
    handled_by INT DEFAULT NULL,
    response TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (handled_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ============================================
-- TABLE: tax_settings
-- Admin controls for tax rates
-- ============================================
CREATE TABLE tax_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tax_type ENUM('building', 'trade', 'water') NOT NULL,
    category VARCHAR(100) NOT NULL,
    rate DECIMAL(10,2) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE: tax_records
-- Tax billing and status tracking
-- ============================================
CREATE TABLE tax_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    citizen_id INT NOT NULL,
    tax_type ENUM('building', 'trade', 'water') NOT NULL,
    calculation_details TEXT, 
    amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('pending', 'paid', 'overdue') DEFAULT 'pending',
    fine_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_date DATE DEFAULT NULL,
    receipt_number VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (citizen_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Insert Default Tax Rates
INSERT INTO tax_settings (tax_type, category, rate) VALUES
('building', 'rate_per_sqft', 5.00),
('trade', 'small_shop', 1000.00),
('trade', 'medium_business', 3000.00),
('trade', 'large_business', 5000.00),
('water', 'rate_per_unit', 10.00);

-- ============================================
-- TABLE: schemes
-- Government schemes managed by admin
-- ============================================
CREATE TABLE schemes (
    scheme_id INT AUTO_INCREMENT PRIMARY KEY,
    scheme_name VARCHAR(200) NOT NULL,
    description TEXT,
    eligibility TEXT,
    benefits TEXT,
    last_date DATE DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ============================================
-- TABLE: scheme_applications
-- Citizens applying for schemes
-- ============================================
CREATE TABLE scheme_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    scheme_id INT NOT NULL,
    reason TEXT,
    document_path VARCHAR(255) DEFAULT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    reviewed_by INT DEFAULT NULL,
    remarks TEXT DEFAULT NULL,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (scheme_id) REFERENCES schemes(scheme_id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ============================================
-- TABLE: feedback
-- Feedback from citizens on services
-- ============================================
CREATE TABLE feedback (
    feedback_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(200),
    message TEXT NOT NULL,
    rating TINYINT(1) CHECK (rating BETWEEN 1 AND 5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ============================================
-- TABLE: notices
-- Admin can post public notices
-- ============================================
CREATE TABLE notices (
    notice_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    posted_by INT DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ============================================
-- DEFAULT DATA: Insert sample users
-- Passwords should be hashed in production
-- ============================================
INSERT INTO users (name, email, password, role, phone, address) VALUES
('Admin User',    'admin@dgpms.com', MD5('Admin@1234'),    'admin',    '9999999999', 'Panchayat Office, Village Road'),
('Employee User', 'emp@dgpms.com',   MD5('Emp@1234'),      'employee', '8888888888', 'Staff Quarter, Village Road'),
('Citizen User',  'citizen@dgpms.com', MD5('Citizen@1234'), 'citizen', '7777777777', '12, Main Street, Village');

-- ============================================
-- SAMPLE SCHEMES
-- ============================================
INSERT INTO schemes (scheme_name, description, eligibility, benefits, last_date, created_by) VALUES
('PM Awas Yojana',       'Housing scheme for rural poor',          'BPL families',              'Financial aid for house construction', '2025-12-31', 1),
('Old Age Pension',      'Monthly pension for senior citizens',    'Age above 60, low income',  'Rs. 1000/month pension',               '2025-12-31', 1),
('Free Water Connection','Free water connection for households',   'All village residents',     'Free pipeline connection',             '2025-06-30', 1),
('Skill Development',    'Free skill training for youth',          'Age 18-35',                 'Free training + certificate',          '2025-09-30', 1);

-- ============================================
-- SAMPLE NOTICE
-- ============================================
INSERT INTO notices (title, content, posted_by) VALUES
('Panchayat Meeting', 'Monthly panchayat meeting on 1st Sunday of every month at 10 AM.', 1),
('Tax Payment Reminder', 'All citizens are requested to pay their property tax before 31st March to avoid penalty.', 1);

-- ============================================
-- END OF SCRIPT
-- ============================================