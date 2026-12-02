<?php
/**
 * مكوّن بطاقة موحّد — نفس الشكل في كل الصفحات
 *
 * المتغيرات المطلوبة:
 *   $cardClass  — كلاسات إضافية (اختياري)
 *   $cardTitle  — عنوان البطاقة (اختياري)
 *   $cardBody   — محتوى HTML داخل البطاقة
 */
$cardClass = $cardClass ?? '';
$cardTitle = $cardTitle ?? '';
$cardBody  = $cardBody  ?? '';
?>
<div class="dash-card <?= htmlspecialchars($cardClass, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($cardTitle): ?>
        <div class="dash-card__head">
            <h3 class="dash-card__title"><?= htmlspecialchars($cardTitle, ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
    <?php endif; ?>
    <div class="dash-card__body">
        <?= $cardBody ?>
    </div>
</div>
