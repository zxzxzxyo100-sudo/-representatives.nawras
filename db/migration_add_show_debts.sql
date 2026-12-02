-- إضافة خيار عرض ديون المناديب لكل حساب (1=نعم، 0=لا، الافتراضي: 1)
ALTER TABLE admins
    ADD COLUMN show_debts TINYINT(1) NOT NULL DEFAULT 1 AFTER city;
