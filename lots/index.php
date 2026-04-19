<?php
require_once __DIR__ . '/../includes/init.php';

$catId  = isset($_GET['cat'])    ? (int)$_GET['cat']  : 0;
$status = $_GET['status']        ?? 'active';
$sort   = $_GET['sort']          ?? 'ending_soon';
$search = trim($_GET['q']        ?? '');

// Условия WHERE
$where  = ['1=1'];
$params = [];

if ($catId) {
    $where[] = 'l.category_id = ?';
    $params[] = $catId;
}
if ($status === 'closed') {
    $where[] = "l.status = 'closed'";
} else {
    $where[] = "l.status = 'active'";
}
if ($search) {
    $where[] = '(l.title LIKE ? OR l.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$orderBy = match($sort) {
    'price_asc'  => 'l.current_price ASC',
    'price_desc' => 'l.current_price DESC',
    'newest'     => 'l.created_at DESC',
    'most_bids'  => 'bid_count DESC',
    default      => 'l.end_time ASC',
};

$sql = "
    SELECT l.*, c.name AS cat_name, c.color AS cat_color, c.icon AS cat_icon,
           u.name AS seller_name,
           (SELECT COUNT(*) FROM bids b WHERE b.lot_id = l.id) AS bid_count
    FROM lots l
    JOIN categories c ON l.category_id = c.id
    JOIN users u       ON l.seller_id   = u.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY $orderBy
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lots = $stmt->fetchAll();

// Категории для фильтра
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$pageTitle = 'Аукционы';
$depth = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-hero page-hero-sm">
        <h1>Аукционы</h1>
        <p>Найдено <strong><?= count($lots) ?></strong> лотов</p>
    </div>

    <div class="container">
        <!-- Фильтры -->
        <form class="filters-bar" method="GET">
            <div class="filter-search">
                <input type="text" name="q" value="<?= e($search) ?>"
                       placeholder="🔍 Поиск лотов..." class="filter-input">
            </div>

            <div class="filter-group">
                <select name="cat" class="filter-select">
                    <option value="0">Все категории</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $catId === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= e($c['icon']) ?> <?= e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="status" class="filter-select">
                    <option value="active"  <?= $status === 'active'  ? 'selected' : '' ?>>Активные</option>
                    <option value="closed"  <?= $status === 'closed'  ? 'selected' : '' ?>>Завершённые</option>
                </select>

                <select name="sort" class="filter-select">
                    <option value="ending_soon" <?= $sort === 'ending_soon' ? 'selected' : '' ?>>Скоро завершатся</option>
                    <option value="newest"      <?= $sort === 'newest'      ? 'selected' : '' ?>>Новые</option>
                    <option value="price_asc"   <?= $sort === 'price_asc'   ? 'selected' : '' ?>>Цена ↑</option>
                    <option value="price_desc"  <?= $sort === 'price_desc'  ? 'selected' : '' ?>>Цена ↓</option>
                    <option value="most_bids"   <?= $sort === 'most_bids'   ? 'selected' : '' ?>>Больше ставок</option>
                </select>

                <button type="submit" class="btn btn-primary btn-sm">Применить</button>
                <?php if ($catId || $search || $sort !== 'ending_soon' || $status !== 'active'): ?>
                    <a href="index.php" class="btn btn-ghost btn-sm">Сбросить</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Сетка лотов -->
        <?php if (empty($lots)): ?>
            <div class="empty-state">
                <span>📭</span>
                <p>По вашему запросу лоты не найдены</p>
                <a href="index.php" class="btn btn-outline">Сбросить фильтры</a>
            </div>
        <?php else: ?>
            <div class="lots-grid">
                <?php foreach ($lots as $i => $lot):
                    $tl = timeLeft($lot['end_time']);
                    $lotImage = imageSrc($lot['image_url'] ?? null, $depth ?? '');
                ?>
                    <article class="lot-card animate-fadeUp" style="animation-delay: <?= $i * 0.06 ?>s">
                        <a href="view.php?id=<?= $lot['id'] ?>" class="lot-card-image">
                            <?php if ($lotImage): ?>
                                <img src="<?= e($lotImage) ?>" alt="<?= e($lot['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="lot-placeholder" style="background: <?= e($lot['cat_color']) ?>22">
                                    <span><?= $lot['cat_icon'] ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($lot['status'] === 'active'): ?>
                                <div class="lot-badge <?= $tl['urgent'] ? 'lot-badge-urgent' : '' ?>">
                                    ⏱ <span class="countdown" data-end="<?= $lot['end_time'] ?>"><?= e($tl['label']) ?></span>
                                </div>
                            <?php else: ?>
                                <div class="lot-badge lot-badge-closed">Завершён</div>
                            <?php endif; ?>
                            <div class="lot-category-tag" style="background: <?= e($lot['cat_color']) ?>">
                                <?= e($lot['cat_name']) ?>
                            </div>
                        </a>
                        <div class="lot-card-body">
                            <h3 class="lot-title">
                                <a href="view.php?id=<?= $lot['id'] ?>"><?= e($lot['title']) ?></a>
                            </h3>
                            <div class="lot-price-row">
                                <div>
                                    <span class="lot-price-label">
                                        <?= $lot['status'] === 'closed' ? 'Финальная цена' : 'Текущая ставка' ?>
                                    </span>
                                    <span class="lot-price"><?= money($lot['current_price']) ?></span>
                                </div>
                                <div class="lot-bids">
                                    <span>🏷</span>
                                    <span><?= $lot['bid_count'] ?> ставок</span>
                                </div>
                            </div>
                            <?php if ($lot['status'] === 'active'): ?>
                                <a href="view.php?id=<?= $lot['id'] ?>" class="btn btn-primary btn-sm btn-full">
                                    Сделать ставку
                                </a>
                            <?php else: ?>
                                <a href="view.php?id=<?= $lot['id'] ?>" class="btn btn-ghost btn-sm btn-full">
                                    Подробнее
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
