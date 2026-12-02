-- ترقية: إضافة عمود "المدينة المخصصة" لجدول admins
-- يُستخدم لتقييد المحررين بمدينة معينة (NULL = بدون قيد)

ALTER TABLE admins
    ADD COLUMN city VARCHAR(50) NULL DEFAULT NULL AFTER role;
