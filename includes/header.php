<?php

$notifCount = ($currentUser) ? unreadNotifications($pdo, $currentUser['id']) : 0;
$depth = $depth ?? '../';   
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'BidVault') ?> — BidVault</title>
    <link rel="icon" href="<?= $depth ?>assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= $depth ?>css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<header class="site-header">
    <nav class="nav-container">
        <a href="<?= $depth ?>index.php" class="logo">
            <span class="logo-icon">⚡</span>
            <span class="logo-text">Bid<span class="logo-accent">Vault</span></span>
        </a>

        <div class="nav-links">
            <a href="<?= $depth ?>index.php" class="nav-link">Главная</a>
            <a href="<?= $depth ?>lots/index.php" class="nav-link">Аукционы</a>
            <a href="<?= $depth ?>about.php" class="nav-link">О нас</a>
        </div>

        <div class="nav-actions">
            <?php if ($currentUser): ?>
                <a href="<?= $depth ?>lots/create.php" class="btn btn-sm btn-outline">+ Лот</a>

                <div class="notif-wrapper">
                    <button class="notif-btn" id="notifBtn" aria-label="Уведомления">
                        🔔
                        <?php if ($notifCount > 0): ?>
                            <span class="notif-badge"><?= $notifCount ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="notif-dropdown" id="notifDropdown"></div>
                </div>

                <div class="user-menu-wrapper">
                    <button class="user-btn" id="userBtn">
                        <span class="user-avatar"><?= mb_substr(e($currentUser['name']), 0, 1) ?></span>
                        <span class="user-name"><?= e(explode(' ', $currentUser['name'])[0]) ?></span>
                        <span class="chevron">▾</span>
                    </button>
                    <div class="user-dropdown" id="userDropdown">
                        <div class="user-dropdown-header">
                            <strong><?= e($currentUser['name']) ?></strong>
                            <span class="balance-label"><?= money($currentUser['balance']) ?></span>
                        </div>
                        <a href="<?= $depth ?>profile.php" class="dropdown-item">👤 Профиль</a>
                        <a href="<?= $depth ?>profile.php?tab=bids" class="dropdown-item">📊 Мои ставки</a>
                        <a href="<?= $depth ?>profile.php?tab=watchlist" class="dropdown-item">❤️ Избранное</a>
                        <div class="dropdown-divider"></div>
                        <a href="<?= $depth ?>auth/logout.php" class="dropdown-item dropdown-danger">🚪 Выйти</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= $depth ?>auth/login.php" class="btn btn-sm btn-outline">Войти</a>
                <a href="<?= $depth ?>auth/register.php" class="btn btn-sm btn-primary">Регистрация</a>
            <?php endif; ?>

            <button class="burger" id="burger" aria-label="Меню">
                <span></span><span></span><span></span>
            </button>
        </div>
    </nav>

    <div class="mobile-menu" id="mobileMenu">
        <a href="<?= $depth ?>index.php">Главная</a>
        <a href="<?= $depth ?>lots/index.php">Аукционы</a>
        <a href="<?= $depth ?>about.php">О нас</a>
        <?php if ($currentUser): ?>
            <a href="<?= $depth ?>lots/create.php">+ Создать лот</a>
            <a href="<?= $depth ?>profile.php">Профиль</a>
            <a href="<?= $depth ?>auth/logout.php">Выйти</a>
        <?php else: ?>
            <a href="<?= $depth ?>auth/login.php">Войти</a>
            <a href="<?= $depth ?>auth/register.php">Регистрация</a>
        <?php endif; ?>
    </div>
</header>

<main class="page-main">
<?= flash() ?>

