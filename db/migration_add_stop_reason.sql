-- ترقية: إضافة عمود "سبب الإيقاف" لجدول applicants
-- نفّذ هذا الأمر مرة واحدة فقط من phpMyAdmin (تبويب SQL).

ALTER TABLE applicants
    ADD COLUMN stop_reason VARCHAR(500) NULL DEFAULT NULL AFTER stopped_working_at;
