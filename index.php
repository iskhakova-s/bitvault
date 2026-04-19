<?php
require_once __DIR__ . '/includes/init.php';

// Активные лоты (последние 6 для главной)
$stmt = $pdo->query("
    SELECT l.*, c.name AS cat_name, c.color AS cat_color, c.icon AS cat_icon,
           u.name AS seller_name,
           (SELECT COUNT(*) FROM bids b WHERE b.lot_id = l.id) AS bid_count
    FROM lots l
    JOIN categories c ON l.category_id = c.id
    JOIN users u       ON l.seller_id   = u.id
    WHERE l.status = 'active'
    ORDER BY l.end_time ASC
    LIMIT 6
");
$activeLots = $stmt->fetchAll();

// Категории
$categories = $pdo->query("
    SELECT c.*, COUNT(l.id) AS lot_count
    FROM categories c
    LEFT JOIN lots l ON l.category_id = c.id AND l.status = 'active'
    GROUP BY c.id
    ORDER BY c.id
")->fetchAll();

// Статистика
$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM lots  WHERE status='active')   AS active_lots,
        (SELECT COUNT(*) FROM users WHERE role='user')       AS total_users,
        (SELECT COUNT(*) FROM bids)                          AS total_bids,
        (SELECT COALESCE(SUM(amount),0) FROM bids)           AS total_volume
")->fetch();

// Прирост просмотров
$pdo->exec("UPDATE lots SET views = views + 1 WHERE id IN (SELECT id FROM (SELECT id FROM lots WHERE status='active' LIMIT 1) t)");

$pageTitle = 'Главная';
$depth = '';
require_once __DIR__ . '/includes/header.php';
?>

<!-- ======= HERO ======= -->
<section class="hero">
    <div class="hero-bg"></div>
    <div class="hero-particles" id="particles"></div>
    <div class="hero-content animate-fadeUp">
        <div class="hero-badge">🔥 Платформа онлайн-аукционов №1</div>
        <h1 class="hero-title">
            Находите редкие лоты.<br>
            <span class="gradient-text">Делайте ставки.</span> Побеждайте.
        </h1>
        <p class="hero-subtitle">
            BidVault — это безопасные онлайн-торги с уникальными предметами.<br>
            Регистрируйтесь и начинайте прямо сейчас.
        </p>
        <div class="hero-actions">
            <a href="lots/index.php" class="btn btn-primary btn-lg">Смотреть аукционы</a>
            <?php if (!$currentUser): ?>
                <a href="auth/register.php" class="btn btn-outline btn-lg">Создать аккаунт</a>
            <?php else: ?>
                <a href="lots/create.php" class="btn btn-outline btn-lg">+ Выставить лот</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Статистика -->
    <div class="hero-stats animate-fadeUp" style="animation-delay:.2s">
        <div class="stat-item">
            <span class="stat-num" data-count="<?= $stats['active_lots'] ?>"><?= $stats['active_lots'] ?></span>
            <span class="stat-label">Активных лотов</span>
        </div>
        <div class="stat-divider"></div>
        <div class="stat-item">
            <span class="stat-num" data-count="<?= $stats['total_users'] ?>"><?= $stats['total_users'] ?></span>
            <span class="stat-label">Участников</span>
        </div>
        <div class="stat-divider"></div>
        <div class="stat-item">
            <span class="stat-num" data-count="<?= $stats['total_bids'] ?>"><?= $stats['total_bids'] ?></span>
            <span class="stat-label">Ставок сделано</span>
        </div>
        <div class="stat-divider"></div>
        <div class="stat-item">
            <span class="stat-num">₽</span>
            <span class="stat-label"><?= money($stats['total_volume']) ?> оборот</span>
        </div>
    </div>
</section>

<!-- ======= КАТЕГОРИИ ======= -->
<section class="section" id="categories">
    <div class="container">
        <div class="section-header">
            <h2>Категории</h2>
            <p>Найдите что-то особенное</p>
        </div>
        <div class="categories-grid">
            <?php foreach ($categories as $cat): ?>
                <a href="lots/index.php?cat=<?= $cat['id'] ?>" class="cat-card animate-fadeUp">
                    <div class="cat-icon" style="background: <?= e($cat['color']) ?>22; color: <?= e($cat['color']) ?>">
                        <?= $cat['icon'] ?>
                    </div>
                    <div class="cat-info">
                        <h3><?= e($cat['name']) ?></h3>
                        <span class="cat-count"><?= $cat['lot_count'] ?> лотов</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ======= АКТИВНЫЕ ЛОТЫ ======= -->
<section class="section section-dark">
    <div class="container">
        <div class="section-header">
            <h2>Активные торги</h2>
            <p>Делайте ставки прямо сейчас</p>
            <a href="lots/index.php" class="section-link">Все лоты →</a>
        </div>

        <?php if (empty($activeLots)): ?>
            <div class="empty-state">
                <span>📭</span>
                <p>Пока нет активных лотов</p>
                <a href="lots/create.php" class="btn btn-primary">Создать лот</a>
            </div>
        <?php else: ?>
            <div class="lots-grid">
                <?php foreach ($activeLots as $i => $lot):
                    $tl = timeLeft($lot['end_time']);
                    $lotImage = imageSrc($lot['image_url'] ?? null, $depth ?? '');
                ?>
                    <article class="lot-card animate-fadeUp" style="animation-delay: <?= $i * 0.08 ?>s">
                        <a href="lots/view.php?id=<?= $lot['id'] ?>" class="lot-card-image">
                            <?php if ($lotImage): ?>
                                <img src="<?= e($lotImage) ?>" alt="<?= e($lot['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="lot-placeholder" style="background: <?= e($lot['cat_color']) ?>22">
                                    <span><?= $lot['cat_icon'] ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="lot-badge <?= $tl['urgent'] ? 'lot-badge-urgent' : '' ?>">
                                ⏱ <?= e($tl['label']) ?>
                            </div>
                            <div class="lot-category-tag" style="background: <?= e($lot['cat_color']) ?>">
                                <?= e($lot['cat_name']) ?>
                            </div>
                        </a>
                        <div class="lot-card-body">
                            <h3 class="lot-title">
                                <a href="lots/view.php?id=<?= $lot['id'] ?>"><?= e($lot['title']) ?></a>
                            </h3>
                            <div class="lot-price-row">
                                <div>
                                    <span class="lot-price-label">Текущая ставка</span>
                                    <span class="lot-price"><?= money($lot['current_price']) ?></span>
                                </div>
                                <div class="lot-bids">
                                    <span>🏷</span>
                                    <span><?= $lot['bid_count'] ?> ставок</span>
                                </div>
                            </div>
                            <a href="lots/view.php?id=<?= $lot['id'] ?>" class="btn btn-primary btn-sm btn-full">
                                Сделать ставку
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ======= КАК ЭТО РАБОТАЕТ ======= -->
<section class="section" id="how">
    <div class="container">
        <div class="section-header">
            <h2>Как это работает</h2>
            <p>Три простых шага</p>
        </div>
        <div class="steps-grid">
            <div class="step-card animate-fadeUp">
                <div class="step-num">01</div>
                <div class="step-icon">📝</div>
                <h3>Зарегистрируйтесь</h3>
                <p>Создайте аккаунт за 30 секунд и пополните баланс для участия в торгах</p>
            </div>
            <div class="step-card animate-fadeUp" style="animation-delay:.1s">
                <div class="step-num">02</div>
                <div class="step-icon">🔍</div>
                <h3>Найдите лот</h3>
                <p>Просматривайте активные аукционы по категориям и добавляйте лоты в избранное</p>
            </div>
            <div class="step-card animate-fadeUp" style="animation-delay:.2s">
                <div class="step-num">03</div>
                <div class="step-icon">🏆</div>
                <h3>Победите</h3>
                <p>Сделайте ставку выше текущей и следите за счётчиком. Последняя ставка побеждает!</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
