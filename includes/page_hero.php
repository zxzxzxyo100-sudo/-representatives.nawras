<?php
$pageTitle    = $pageTitle    ?? '';
$pageSubtitle = $pageSubtitle ?? '';
?>
<div class="page-hero">
    <div class="page-hero-icon">
        <img src="assets/img/logo.png" alt="" width="40" height="40">
    </div>
    <div class="page-hero-text">
        <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if ($pageSubtitle): ?>
            <p><?= htmlspecialchars($pageSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>
</div>
