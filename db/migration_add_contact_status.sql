-- ترقية: إضافة أعمدة "حالة التواصل" و"كود المندوب" لجدول applicants
-- نفّذ هذا الأمر مرة واحدة فقط من phpMyAdmin (تبويب SQL) إذا كانت قاعدة بياناتك
-- منشأة من قبل — أي قبل إضافة ميزة "تحديث حالة التواصل" في صفحة المتقدمين.
--
-- إن ظهرت رسالة "Duplicate column name" فهذا يعني أن الأعمدة مُضافة مسبقاً، تجاهلها.

ALTER TABLE applicants
    ADD COLUMN is_contacted TINYINT(1) NOT NULL DEFAULT 0 AFTER has_smartphone,
    ADD COLUMN delegate_code VARCHAR(50) NULL DEFAULT NULL AFTER is_contacted,
    ADD COLUMN called_at TIMESTAMP NULL DEFAULT NULL AFTER delegate_code,
    ADD COLUMN started_working_at TIMESTAMP NULL DEFAULT NULL AFTER called_at,
    ADD INDEX idx_delegate_code (delegate_code);
