<?php
// يبحث عن ملف الإعدادات خارج مجلد public_html أولاً (المجلد الذي يعلوه مباشرة في حسابك على Hostinger)،
// حتى يبقى محفوظاً ولا يُحذف في كل مرة يقوم فيها "النشر التلقائي عبر Git" باستبدال محتويات public_html.
// إن لم يجده هناك يجرّب المسار القديم داخل المشروع نفسه كحل احتياطي.

$externalConfig = dirname(__DIR__, 2) . '/config.php';
$projectConfig  = dirname(__DIR__) . '/config.php';

if (is_file($externalConfig)) {
    require_once $externalConfig;
} elseif (is_file($projectConfig)) {
    require_once $projectConfig;
} else {
    throw new RuntimeException(
        'ملف config.php غير موجود. ضعه في المجلد الذي يعلو public_html مباشرة '
        . '(وليس داخله) حتى يبقى سليماً بعد كل عملية نشر تلقائي — راجع README.md.'
    );
}
