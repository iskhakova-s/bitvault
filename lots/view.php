<?php
require_once __DIR__ . '/../includes/init.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('index.php');

// Лот с деталями
$stmt = $pdo->prepare("
    SELECT l.*, c.name AS cat_name, c.color AS cat_color, c.icon AS cat_icon,
           u.name AS seller_name, u.id AS seller_id_val
    FROM lots l
    JOIN categories c ON l.category_id = c.id
    JOIN users u       ON l.seller_id   = u.id
    WHERE l.id = ?
");
$stmt->execute([$id]);
$lot = $stmt->fetch();
if (!$lot) redirect('index.php', 'error', 'Лот не найден');

// Счётчик просмотров
$pdo->prepare('UPDATE lots SET views = views + 1 WHERE id = ?')->execute([$id]);

// История ставок
$bidsStmt = $pdo->prepare("
    SELECT b.amount, b.created_at, u.name AS bidder_name
    FROM bids b
    JOIN users u ON b.user_id = u.id
    WHERE b.lot_id = ?
    ORDER BY b.amount DESC
    LIMIT 20
");
$bidsStmt->execute([$id]);
$bids = $bidsStmt->fetchAll();

// Текущий лидер
$leader = $bids[0] ?? null;

// Статус избранного
$isWatched = false;
if ($currentUser) {
    $ws = $pdo->prepare('SELECT id FROM watchlist WHERE user_id=? AND lot_id=?');
    $ws->execute([$currentUser['id'], $id]);
    $isWatched = (bool)$ws->fetch();
}

$tl = timeLeft($lot['end_time']);
$canBid = $lot['status'] === 'active' && $tl['seconds'] > 0 && $currentUser && $currentUser['id'] !== $lot['seller_id_val'];
$minNextBid = $lot['current_price'] + $lot['min_bid_step'];
$lotImage = imageSrc($lot['image_url'] ?? null, $depth ?? '');

$pageTitle = $lot['title'];
$depth = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="container">
        <!-- Breadcrumb -->
        <nav class="breadcrumb">
            <a href="../index.php">Главная</a>
            <span>/</span>
            <a href="index.php">Аукционы</a>
            <span>/</span>
            <a href="index.php?cat=<?= $lot['category_id'] ?>"><?= e($lot['cat_name']) ?></a>
            <span>/</span>
            <span><?= e(mb_substr($lot['title'], 0, 30)) ?>...</span>
        </nav>

        <div class="lot-view-grid">
            <!-- ЛЕВАЯ КОЛОНКА: изображение -->
            <div class="lot-view-left">
                <div class="lot-view-image">
                    <?php if ($lotImage): ?>
                        <img src="<?= e($lotImage) ?>" alt="<?= e($lot['title']) ?>">
                    <?php else: ?>
                        <div class="lot-view-placeholder" style="background: <?= e($lot['cat_color']) ?>22">
                            <span><?= $lot['cat_icon'] ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="lot-view-status <?= $lot['status'] === 'active' ? 'status-active' : 'status-closed' ?>">
                        <?= $lot['status'] === 'active' ? '🟢 Активный' : '🔴 Завершён' ?>
                    </div>
                </div>

                <!-- Детали -->
                <div class="lot-details-card">
                    <div class="detail-row">
                        <span>Категория</span>
                        <span>
                            <span style="color:<?= e($lot['cat_color']) ?>"><?= $lot['cat_icon'] ?></span>
                            <?= e($lot['cat_name']) ?>
                        </span>
                    </div>
                    <div class="detail-row">
                        <span>Продавец</span>
                        <span><?= e($lot['seller_name']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span>Начальная цена</span>
                        <span><?= money($lot['start_price']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span>Мин. шаг ставки</span>
                        <span><?= money($lot['min_bid_step']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span>Просмотров</span>
                        <span><?= $lot['views'] ?></span>
                    </div>
                    <div class="detail-row">
                        <span>Создан</span>
                        <span><?= date('d.m.Y', strtotime($lot['created_at'])) ?></span>
                    </div>
                </div>
            </div>

            <!-- ПРАВАЯ КОЛОНКА: ставки -->
            <div class="lot-view-right">
                <div class="lot-category-tag" style="background: <?= e($lot['cat_color']) ?>">
                    <?= e($lot['cat_name']) ?>
                </div>
                <h1 class="lot-view-title"><?= e($lot['title']) ?></h1>
                <p class="lot-view-desc"><?= nl2br(e($lot['description'])) ?></p>

                <!-- Цена и таймер -->
                <div class="bid-panel">
                    <div class="bid-panel-price">
                        <div class="current-price-block">
                            <span class="cp-label">Текущая ставка</span>
                            <span class="cp-value" id="currentPrice"><?= money($lot['current_price']) ?></span>
                        </div>
                        <div class="timer-block <?= $tl['urgent'] ? 'timer-urgent' : '' ?>">
                            <span class="timer-label">До конца</span>
                            <span class="timer-value <?= $tl['urgent'] ? 'pulse' : '' ?>"
                                  id="lotTimer"
                                  data-end="<?= $lot['end_time'] ?>">
                                <?= e($tl['label']) ?>
                            </span>
                        </div>
                    </div>

                    <?php if ($leader): ?>
                        <div class="bid-leader">
                            🏆 Лидирует: <strong><?= e($leader['bidder_name']) ?></strong>
                            со ставкой <strong><?= money($leader['amount']) ?></strong>
                        </div>
                    <?php endif; ?>

                    <!-- Форма ставки -->
                    <?php if ($lot['status'] === 'active' && $tl['seconds'] > 0): ?>
                        <?php if (!$currentUser): ?>
                            <div class="bid-cta">
                                <a href="../auth/login.php" class="btn btn-primary btn-full btn-lg">
                                    Войдите, чтобы сделать ставку
                                </a>
                            </div>
                        <?php elseif ($currentUser['id'] === $lot['seller_id_val']): ?>
                            <div class="alert alert-info">Вы являетесь продавцом этого лота</div>
                        <?php else: ?>
                            <form id="bidForm" class="bid-form">
                                <input type="hidden" id="lotId" value="<?= $id ?>">
                                <div class="bid-input-row">
                                    <div class="form-group">
                                        <label for="bidAmount">Ваша ставка (мин. <?= money($minNextBid) ?>)</label>
                                        <input type="number" id="bidAmount" name="amount"
                                               min="<?= $minNextBid ?>"
                                               step="<?= $lot['min_bid_step'] ?>"
                                               value="<?= $minNextBid ?>"
                                               class="bid-input">
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-lg" id="bidBtn">
                                        Сделать ставку 🔨
                                    </button>
                                </div>
                                <p class="bid-hint">
                                    Ваш баланс: <strong><?= money($currentUser['balance']) ?></strong>
                                </p>
                                <div id="bidResult"></div>
                            </form>
                        <?php endif; ?>
                    <?php elseif ($lot['status'] === 'closed'): ?>
                        <?php if ($leader && $currentUser && $currentUser['id'] === (
                            $pdo->prepare('SELECT user_id FROM bids WHERE lot_id=? ORDER BY amount DESC LIMIT 1')
                               ->execute([$id]) ? null : null
                        )): ?>
                        <?php endif; ?>
                        <div class="alert alert-info">Торги завершены</div>
                    <?php endif; ?>

                    <!-- Кнопка избранного -->
                    <?php if ($currentUser): ?>
                        <button class="btn btn-ghost btn-full watch-btn <?= $isWatched ? 'watched' : '' ?>"
                                id="watchBtn" data-lot="<?= $id ?>">
                            <?= $isWatched ? '❤️ В избранном' : '🤍 В избранное' ?>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- История ставок -->
                <div class="bids-history">
                    <h3>История ставок <span class="badge"><?= count($bids) ?></span></h3>
                    <?php if (empty($bids)): ?>
                        <div class="bids-empty">Ставок пока нет. Будьте первым!</div>
                    <?php else: ?>
                        <div class="bids-list" id="bidsList">
                            <?php foreach ($bids as $i => $bid): ?>
                                <div class="bid-item <?= $i === 0 ? 'bid-item-top' : '' ?>">
                                    <div class="bid-user">
                                        <span class="bid-avatar"><?= mb_substr(e($bid['bidder_name']), 0, 1) ?></span>
                                        <span><?= e($bid['bidder_name']) ?></span>
                                    </div>
                                    <div class="bid-right">
                                        <span class="bid-amount"><?= money($bid['amount']) ?></span>
                                        <span class="bid-time"><?= date('d.m H:i', strtotime($bid['created_at'])) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
