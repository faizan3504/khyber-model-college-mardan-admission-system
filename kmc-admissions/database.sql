-- =====================================================
-- KMC College Admission Management System
-- Database Schema
-- Import this file via phpMyAdmin (Hostinger hPanel > Databases > phpMyAdmin)
-- =====================================================

CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    father_name VARCHAR(150) NOT NULL,
    cnic VARCHAR(20) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(150) DEFAULT NULL,
    dob DATE DEFAULT NULL,
    stream VARCHAR(50) NOT NULL,
    marks DECIMAL(5,2) NOT NULL,
    submission_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('New','Reviewed','Selected','Rejected') NOT NULL DEFAULT 'New',
    INDEX idx_cnic (cnic),
    INDEX idx_phone (phone),
    INDEX idx_stream (stream),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    doc_label VARCHAR(100) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(50) NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    INDEX idx_application_id (application_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- NOTE: The default admin account (username: admin / password: admin123)
-- is created by running admin/setup.php ONCE after upload, because it uses
-- PHP's password_hash() to generate a proper bcrypt hash rather than a
-- hardcoded one. Delete admin/setup.php from the server immediately after
-- running it. See README.md for full instructions.
