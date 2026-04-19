<?php
require_once __DIR__ . '/includes/init.php';
requireAuth();

$tab = $_GET['tab'] ?? 'overview';

// Мои лоты
$myLots = $pdo->prepare("
    SELECT l.*, c.name AS cat_name, c.color AS cat_color, c.icon AS cat_icon,
           (SELECT COUNT(*) FROM bids b WHERE b.lot_id = l.id) AS bid_count
    FROM lots l JOIN categories c ON l.category_id = c.id
    WHERE l.seller_id = ?
    ORDER BY l.created_at DESC
");
$myLots->execute([$currentUser['id']]);
$myLots = $myLots->fetchAll();

// Мои ставки
$myBids = $pdo->prepare("
    SELECT b.amount, b.created_at,
           l.id AS lot_id, l.title, l.current_price, l.status, l.end_time,
           c.name AS cat_name, c.color AS cat_color,
           (b.amount = l.current_price AND l.status='active') AS is_leading
    FROM bids b
    JOIN lots l ON b.lot_id = l.id
    JOIN categories c ON l.category_id = c.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
    LIMIT 30
");
$myBids->execute([$currentUser['id']]);
$myBids = $myBids->fetchAll();

// Избранное
$watchlist = $pdo->prepare("
    SELECT l.*, c.name AS cat_name, c.color AS cat_color, c.icon AS cat_icon,
           (SELECT COUNT(*) FROM bids b WHERE b.lot_id = l.id) AS bid_count
    FROM watchlist w
    JOIN lots l        ON w.lot_id     = l.id
    JOIN categories c  ON l.category_id = c.id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$watchlist->execute([$currentUser['id']]);
$watchlist = $watchlist->fetchAll();

// Транзакции
$transactions = $pdo->prepare("
    SELECT t.*, l.title AS lot_title
    FROM transactions t
    LEFT JOIN lots l ON t.lot_id = l.id
    WHERE t.user_id = ?
    ORDER BY t.created_at DESC
    LIMIT 30
");
$transactions->execute([$currentUser['id']]);
$transactions = $transactions->fetchAll();

// Пополнение баланса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deposit'])) {
    $amount = (float)$_POST['deposit_amount'];
    if ($amount > 0 && $amount <= 1000000) {
        $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')
            ->execute([$amount, $currentUser['id']]);
        $pdo->prepare('INSERT INTO transactions (user_id, type, amount, description) VALUES (?,?,?,?)')
            ->execute([$currentUser['id'], 'deposit', $amount, 'Пополнение баланса']);
        redirect('profile.php?tab=overview', 'success', money($amount) . ' добавлено на баланс');
    }
}

// Статистика пользователя
$userStats = $pdo->prepare("
    SELECT
        (SELECT COUNT(*) FROM bids       WHERE user_id = :u) AS total_bids,
        (SELECT COUNT(*) FROM lots       WHERE seller_id = :u2 AND status='closed') AS closed_lots,
        (SELECT COUNT(*) FROM watchlist  WHERE user_id = :u3) AS watch_count
")->execute([':u'=>$currentUser['id'],':u2'=>$currentUser['id'],':u3'=>$currentUser['id']]);
$statsStmt = $pdo->prepare("
    SELECT
        (SELECT COUNT(*) FROM bids      WHERE user_id = ?) AS total_bids,
        (SELECT COUNT(*) FROM lots      WHERE seller_id = ? AND status='closed') AS closed_lots,
        (SELECT COUNT(*) FROM watchlist WHERE user_id = ?) AS watch_count
");
$statsStmt->execute([$currentUser['id'], $currentUser['id'], $currentUser['id']]);
$uStats = $statsStmt->fetch();

// Обновляем данные пользователя после возможного пополнения
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$currentUser['id']]);
$currentUser = $stmt->fetch();

$pageTitle = 'Профиль';
$depth = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-container">
    <div class="container">

        <!-- Шапка профиля -->
        <div class="profile-header">
            <div class="profile-avatar-lg">
                <?= mb_substr(e($currentUser['name']), 0, 1) ?>
            </div>
            <div class="profile-meta">
                <h1><?= e($currentUser['name']) ?></h1>
                <p class="profile-email"><?= e($currentUser['email']) ?></p>
                <p class="profile-since">На платформе с <?= date('d.m.Y', strtotime($currentUser['created_at'])) ?></p>
                <?php if ($currentUser['role'] === 'admin'): ?>
                    <span class="badge badge-admin">Администратор</span>
                <?php endif; ?>
            </div>
            <div class="profile-balance-card">
                <span class="balance-big"><?= money($currentUser['balance']) ?></span>
                <span class="balance-label">Баланс</span>
                <button class="btn btn-primary btn-sm" onclick="document.getElementById('depositModal').classList.add('open')">
                    + Пополнить
                </button>
            </div>
        </div>

        <!-- Статистика -->
        <div class="profile-stats">
            <div class="pstat">
                <span class="pstat-num"><?= count($myLots) ?></span>
                <span class="pstat-label">Мои лоты</span>
            </div>
            <div class="pstat">
                <span class="pstat-num"><?= $uStats['total_bids'] ?></span>
                <span class="pstat-label">Ставок сделано</span>
            </div>
            <div class="pstat">
                <span class="pstat-num"><?= $uStats['watch_count'] ?></span>
                <span class="pstat-label">В избранном</span>
            </div>
            <div class="pstat">
                <span class="pstat-num"><?= $uStats['closed_lots'] ?></span>
                <span class="pstat-label">Продано</span>
            </div>
        </div>

        <!-- Вкладки -->
        <div class="tabs">
            <a href="?tab=overview"     class="tab <?= $tab==='overview'     ? 'tab-active' : '' ?>">🏠 Обзор</a>
            <a href="?tab=lots"         class="tab <?= $tab==='lots'         ? 'tab-active' : '' ?>">📦 Мои лоты</a>
            <a href="?tab=bids"         class="tab <?= $tab==='bids'         ? 'tab-active' : '' ?>">🏷 Ставки</a>
            <a href="?tab=watchlist"    class="tab <?= $tab==='watchlist'    ? 'tab-active' : '' ?>">❤️ Избранное</a>
            <a href="?tab=transactions" class="tab <?= $tab==='transactions' ? 'tab-active' : '' ?>">💳 Транзакции</a>
        </div>

        <div class="tab-content animate-fadeUp anim-on-load">

            <?php if ($tab === 'overview'): ?>
                <div class="overview-grid">
                    <div class="overview-card">
                        <h3>Активные ставки</h3>
                        <?php
                        $activeBids = array_filter($myBids, fn($b) => $b['status'] === 'active');
                        if (empty($activeBids)): ?>
                            <p class="text-muted">Нет активных ставок</p>
                        <?php else: ?>
                            <?php foreach (array_slice($activeBids, 0, 3) as $bid): ?>
                                <div class="mini-row">
                                    <a href="lots/view.php?id=<?= $bid['lot_id'] ?>"><?= e(mb_substr($bid['title'], 0, 35)) ?>...</a>
                                    <span class="<?= $bid['is_leading'] ? 'text-success' : 'text-warning' ?>">
                                        <?= $bid['is_leading'] ? '🟢' : '🟡' ?> <?= money($bid['amount']) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="overview-card">
                        <h3>Мои лоты</h3>
                        <?php if (empty($myLots)): ?>
                            <p class="text-muted">Вы ещё не выставляли лоты</p>
                            <a href="lots/create.php" class="btn btn-primary btn-sm profile-create-lot-btn">+ Создать лот</a>
                        <?php else: ?>
                            <?php foreach (array_slice($myLots, 0, 3) as $lot): ?>
                                <div class="mini-row">
                                    <a href="lots/view.php?id=<?= $lot['id'] ?>"><?= e(mb_substr($lot['title'], 0, 30)) ?>...</a>
                                    <span><?= money($lot['current_price']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($tab === 'lots'): ?>
                <?php if (empty($myLots)): ?>
                    <div class="empty-state">
                        <span>📭</span><p>Вы ещё не создавали лоты</p>
                        <a href="lots/create.php" class="btn btn-primary profile-create-lot-btn">+ Создать лот</a>
                    </div>
                <?php else: ?>
                    <div class="lots-grid">
                        <?php foreach ($myLots as $lot): $tl = timeLeft($lot['end_time']); $lotImage = imageSrc($lot['image_url'] ?? null, $depth ?? ''); ?>
                            <article class="lot-card">
                                <a href="lots/view.php?id=<?= $lot['id'] ?>" class="lot-card-image">
                                    <?php if ($lotImage): ?>
                                        <img src="<?= e($lotImage) ?>" alt="<?= e($lot['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="lot-placeholder" style="background:<?= e($lot['cat_color']) ?>22">
                                            <span><?= $lot['cat_icon'] ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="lot-badge <?= $lot['status']==='closed' ? 'lot-badge-closed' : ($tl['urgent'] ? 'lot-badge-urgent' : '') ?>">
                                        <?= $lot['status']==='closed' ? 'Завершён' : '⏱ '.$tl['label'] ?>
                                    </div>
                                </a>
                                <div class="lot-card-body">
                                    <h3 class="lot-title"><a href="lots/view.php?id=<?= $lot['id'] ?>"><?= e($lot['title']) ?></a></h3>
                                    <div class="lot-price-row">
                                        <span class="lot-price"><?= money($lot['current_price']) ?></span>
                                        <span class="lot-bids">🏷 <?= $lot['bid_count'] ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php elseif ($tab === 'bids'): ?>
                <?php if (empty($myBids)): ?>
                    <div class="empty-state"><span>🏷</span><p>Вы ещё не делали ставок</p></div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead><tr>
                                <th>Лот</th><th>Ваша ставка</th><th>Тек. цена</th><th>Статус</th><th>Дата</th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($myBids as $bid): ?>
                                <tr>
                                    <td><a href="lots/view.php?id=<?= $bid['lot_id'] ?>"><?= e(mb_substr($bid['title'],0,40)) ?></a></td>
                                    <td><?= money($bid['amount']) ?></td>
                                    <td><?= money($bid['current_price']) ?></td>
                                    <td>
                                        <?php if ($bid['status'] === 'closed'): ?>
                                            <?php if ($bid['amount'] == $bid['current_price']): ?>
                                                <span class="badge badge-success">🏆 Победитель</span>
                                            <?php else: ?>
                                                <span class="badge badge-neutral">Завершён</span>
                                            <?php endif; ?>
                                        <?php elseif ($bid['is_leading']): ?>
                                            <span class="badge badge-success">🟢 Лидирую</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">🟡 Перебита</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d.m.Y H:i', strtotime($bid['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            <?php elseif ($tab === 'watchlist'): ?>
                <?php if (empty($watchlist)): ?>
                    <div class="empty-state"><span>❤️</span><p>Избранное пусто</p>
                        <a href="lots/index.php" class="btn btn-outline">Найти лоты</a></div>
                <?php else: ?>
                    <div class="lots-grid">
                        <?php foreach ($watchlist as $lot): $tl = timeLeft($lot['end_time']); $lotImage = imageSrc($lot['image_url'] ?? null, $depth ?? ''); ?>
                            <article class="lot-card">
                                <a href="lots/view.php?id=<?= $lot['id'] ?>" class="lot-card-image">
                                    <?php if ($lotImage): ?>
                                        <img src="<?= e($lotImage) ?>" alt="<?= e($lot['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="lot-placeholder" style="background:<?= e($lot['cat_color']) ?>22">
                                            <span><?= $lot['cat_icon'] ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="lot-badge <?= $lot['status']==='closed' ? 'lot-badge-closed' : ($tl['urgent'] ? 'lot-badge-urgent' : '') ?>">
                                        <?= $lot['status']==='closed' ? 'Завершён' : '⏱ '.$tl['label'] ?>
                                    </div>
                                </a>
                                <div class="lot-card-body">
                                    <h3 class="lot-title"><a href="lots/view.php?id=<?= $lot['id'] ?>"><?= e($lot['title']) ?></a></h3>
                                    <div class="lot-price-row">
                                        <span class="lot-price"><?= money($lot['current_price']) ?></span>
                                        <span class="lot-bids">🏷 <?= $lot['bid_count'] ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php elseif ($tab === 'transactions'): ?>
                <?php if (empty($transactions)): ?>
                    <div class="empty-state"><span>💳</span><p>Нет транзакций</p></div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead><tr><th>Тип</th><th>Сумма</th><th>Описание</th><th>Дата</th></tr></thead>
                            <tbody>
                            <?php foreach ($transactions as $tx):
                                $icon = match($tx['type']) {
                                    'deposit'    => '💰', 'withdrawal' => '💸',
                                    'bid_placed' => '🏷',  'bid_won'    => '🏆',
                                    'bid_refund' => '↩️',  'sale'       => '💼', default => '•'
                                };
                                $plus = in_array($tx['type'], ['deposit','bid_won','bid_refund','sale']);
                            ?>
                                <tr>
                                    <td><?= $icon ?> <?= e($tx['type']) ?></td>
                                    <td class="<?= $plus ? 'text-success' : 'text-danger' ?>">
                                        <?= $plus ? '+' : '-' ?><?= money($tx['amount']) ?>
                                    </td>
                                    <td><?= e($tx['description'] ?? '—') ?></td>
                                    <td><?= date('d.m.Y H:i', strtotime($tx['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- Modal пополнения -->
<div class="modal-overlay" id="depositModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal-card animate-fadeUp">
        <h2>Пополнить баланс</h2>
        <p>Текущий баланс: <strong><?= money($currentUser['balance']) ?></strong></p>
        <form method="POST">
            <div class="form-group">
                <label>Сумма пополнения (₽)</label>
                <input type="number" name="deposit_amount" min="100" max="1000000" step="100"
                       placeholder="Например: 5000" class="bid-input" required>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-ghost"
                        onclick="document.getElementById('depositModal').classList.remove('open')">Отмена</button>
                <button type="submit" name="deposit" class="btn btn-primary">Пополнить</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
