<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? SITE_NAME) ?> – <?= e(SITE_NAME) ?></title>
  <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/style.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <?php if (!empty($extraHead)) echo $extraHead; ?>
</head>
<body class="<?= is_logged_in() ? 'has-sidebar' : '' ?>">

<?php
$flash = flash_get();
if (!empty($flash)):
?>
<div id="flash-message" class="flash flash-<?= e($flash['type']) ?>">
  <span><?= e($flash['message']) ?></span>
  <button onclick="this.parentElement.remove()" class="flash-close">&times;</button>
</div>
<?php endif; ?>
