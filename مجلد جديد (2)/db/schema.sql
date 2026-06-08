-- قاعدة بيانات داشبورد مناديب طرابلس وغيرها
-- نفّذ هذا الملف مرة واحدة من phpMyAdmin في لوحة Hostinger (hPanel > Databases > phpMyAdmin)

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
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
    row_hash CHAR(64) UNIQUE,
    synced_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_city (city),
    INDEX idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sync_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    synced_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    rows_synced INT NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL,
    message TEXT,
    INDEX idx_synced_at (synced_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- مستخدم تسجيل دخول افتراضي: admin / ChangeMe123!
-- غيّر كلمة المرور فوراً بعد أول دخول (راجع README لطريقة توليد هاش جديد)
INSERT IGNORE INTO admins (username, password_hash) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
