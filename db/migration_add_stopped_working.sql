-- ترقية: إضافة عمود "تاريخ إيقاف العمل" لجدول applicants
-- نفّذ هذا الأمر مرة واحدة فقط من phpMyAdmin (تبويب SQL).
-- إن ظهرت رسالة "Duplicate column name" فهذا يعني أن العمود مُضاف مسبقاً، تجاهلها.

ALTER TABLE applicants
    ADD COLUMN stopped_working_at TIMESTAMP NULL DEFAULT NULL AFTER started_working_at;
