-- جدول سجل نشاط المناديب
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
