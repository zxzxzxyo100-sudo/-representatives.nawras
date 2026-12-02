-- ترقية: إضافة عمود "هل يريد العمل" لجدول applicants
-- نفّذ هذا الأمر مرة واحدة فقط من phpMyAdmin (تبويب SQL).
-- القيم: NULL = لم يُسأل بعد، 1 = نعم يريد، 0 = لا يريد

ALTER TABLE applicants
    ADD COLUMN wants_work TINYINT(1) NULL DEFAULT NULL AFTER is_contacted;
