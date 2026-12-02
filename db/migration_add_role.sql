-- ترقية: إضافة عمود الصلاحيات (role) لجدول حسابات الدخول admins
-- نفّذ هذا الأمر مرة واحدة فقط من phpMyAdmin (تبويب SQL) إذا كانت قاعدة بياناتك
-- منشأة من قبل — أي قبل إضافة صفحة "المستخدمون".
--
-- كل الحسابات الحالية ستحصل تلقائياً على صلاحية "admin" (مدير) فلن تفقد وصولها.
-- إن ظهرت رسالة "Duplicate column name" فهذا يعني أن العمود مُضاف مسبقاً، تجاهلها.

ALTER TABLE admins
    ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin' AFTER username;
