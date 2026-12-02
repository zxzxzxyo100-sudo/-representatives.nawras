-- قاعدة بيانات داشبورد مناديب طرابلس وغيرها
-- نفّذ هذا الملف مرة واحدة من phpMyAdmin في لوحة Hostinger (hPanel > Databases > phpMyAdmin)

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'admin',
    city VARCHAR(50) NULL DEFAULT NULL,
    show_debts TINYINT(1) NOT NULL DEFAULT 1,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS applicants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    city VARCHAR(50) NOT NULL,
    submitted_at VARCHAR(50),
    full_name VARCHAR(255),
    phone VARCHAR(50),
    has_transport TEXT,
    known_areas TEXT,
    delivery_experience TEXT,
    has_smartphone VARCHAR(20),
    is_contacted TINYINT(1) NOT NULL DEFAULT 0,
    wants_work TINYINT(1) NULL DEFAULT NULL,
    delegate_code VARCHAR(50) NULL DEFAULT NULL,
    called_at TIMESTAMP NULL DEFAULT NULL,
    started_working_at TIMESTAMP NULL DEFAULT NULL,
    stopped_working_at TIMESTAMP NULL DEFAULT NULL,
    stop_reason VARCHAR(500) NULL DEFAULT NULL,
    row_hash CHAR(64) UNIQUE,
    synced_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_city (city),
    INDEX idx_phone (phone),
    INDEX idx_delegate_code (delegate_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS activity_log (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    admin_id     INT NULL,
    admin_name   VARCHAR(50) NOT NULL DEFAULT '',
    action       VARCHAR(200) NOT NULL,
    details      TEXT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_applicant (applicant_id),
    INDEX idx_created   (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sync_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    synced_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    rows_synced INT NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL,
    message TEXT,
    INDEX idx_synced_at (synced_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ملاحظة: لا يوجد مستخدم افتراضي هنا. بعد رفع الموقع شغّل setup_admin.php
-- مرة واحدة من المتصفح لإنشاء أول حساب دخول، ثم احذف الملف (التفاصيل في README).
