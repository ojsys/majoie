<?php require_once __DIR__ . '/settings.php'; ?>
<?php
$_favicon = setting('site_favicon_path', '');
$_logo    = setting('site_logo_path', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle ?? 'Expert Translation & Interpretation Services') ?> — <?= h(APP_NAME) ?></title>
    <meta name="description" content="MultiLingual Majoie offers expert translation, interpretation, and language coaching in 10+ languages. Accurate, fast, and confidential. Based in Abuja.">
    <?php if ($_favicon): ?>
    <link rel="icon" href="<?= h($_favicon) ?>">
    <?php else: ?>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%235d0499'/><text x='50%25' y='54%25' dominant-baseline='middle' text-anchor='middle' font-size='18' font-weight='900' font-family='sans-serif' fill='%23c9921a'>M</text></svg>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<!-- Top bar -->
<div class="topbar">
    <div class="container topbar-inner">
        <span>📍 <?= h(setting('contact_address', CONTACT_ADDRESS)) ?></span>
        <div class="topbar-right">
            <a href="mailto:<?= h(setting('contact_email', CONTACT_EMAIL)) ?>">✉ <?= h(setting('contact_email', CONTACT_EMAIL)) ?></a>
            <a href="tel:<?= h(setting('contact_phone', CONTACT_PHONE)) ?>">📞 <?= h(setting('contact_phone', CONTACT_PHONE)) ?></a>
        </div>
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="<?= APP_URL ?>">
            <?php if ($_logo): ?>
                <img src="<?= h($_logo) ?>" alt="<?= h(APP_NAME) ?>" style="height:38px; width:auto; object-fit:contain;">
            <?php else: ?>
                <span class="logo-icon">M</span>
                <span><?= h(APP_NAME) ?></span>
            <?php endif; ?>
        </a>
        <nav class="site-nav">
            <a href="<?= APP_URL ?>">Home</a>
            <a href="<?= APP_URL ?>/#services">Services</a>
            <a href="<?= APP_URL ?>/#about">About</a>
            <a href="<?= APP_URL ?>/#testimonials">Reviews</a>
            <a href="<?= APP_URL ?>/dashboard.php">Track Job</a>
            <a href="<?= APP_URL ?>/quote.php" class="nav-cta">Get a Free Quote</a>
        </nav>
        <button class="nav-toggle" onclick="document.querySelector('.site-nav').classList.toggle('open')" aria-label="Menu">☰</button>
    </div>
</header>

<main class="main-content">
