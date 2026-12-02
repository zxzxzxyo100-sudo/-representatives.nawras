-- ترقية: إضافة عمود "المصدر" لجدول applicants للتمييز بين طريقة التسجيل
-- نفّذ هذا الأمر مرة واحدة فقط من phpMyAdmin (تبويب SQL).
-- القيم:
--   'online' = تسجيل إلكتروني عبر استبيان Google Forms (المزامنة) — وهو الافتراضي
--   'walkin' = حضور مباشر / تسجيل ميداني أُدخِل يدوياً من اللوحة

ALTER TABLE applicants
    ADD COLUMN source VARCHAR(20) NOT NULL DEFAULT 'online' AFTER city,
    ADD INDEX idx_source (source);
