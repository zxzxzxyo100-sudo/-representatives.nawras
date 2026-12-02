<?php
$docTitle   = $docTitle   ?? 'captain';
$extraHead  = $extraHead  ?? '';
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?= htmlspecialchars($docTitle, ENT_QUOTES, 'UTF-8') ?></title>
<link rel="icon" type="image/png" href="assets/img/favicon.png">
<link rel="apple-touch-icon" href="assets/img/logo.png">
<?php require __DIR__ . '/theme_boot.php'; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    darkMode: 'class',
    theme: {
        extend: {
            fontFamily: {
                sans: ['Tajawal', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            colors: {
                brand: { DEFAULT: '#371F35', light: '#F7A41A', dark: '#241624' },
            },
        },
    },
};
</script>
<link rel="stylesheet" href="assets/css/tailwind-overrides.css">
<?= $extraHead ?>
