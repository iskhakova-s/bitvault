<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/init.php';

$json = (array)json_decode(file_get_contents('php://input'), true);
$lotId  = (int)($json['lot_id'] ?? 0);
$amount = (float)($json['amount'] ?? 0);

function err(string $msg): never {
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}

if (!$currentUser)     err('Необходимо войти в аккаунт');
if (!$lotId || !$amount) err('Некорректные данные');

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("SELECT * FROM lots WHERE id = ? AND status = 'active' FOR UPDATE");
    $stmt->execute([$lotId]);
    $lot = $stmt->fetch();

    if (!$lot)                        { $pdo->rollBack(); err('Лот не найден или недоступен'); }
    if ($lot['end_time'] <= date('Y-m-d H:i:s')) { $pdo->rollBack(); err('Аукцион уже завершён'); }
    if ($lot['seller_id'] === $currentUser['id']) { $pdo->rollBack(); err('Вы не можете делать ставку на свой лот'); }

    $minNext = $lot['current_price'] + $lot['min_bid_step'];
    if ($amount < $minNext) {
        $pdo->rollBack();
        err(sprintf('Минимальная ставка: %s ₽', number_format($minNext, 0, ',', ' ')));
    }
    if ($currentUser['balance'] < $amount) {
        $pdo->rollBack();
        err('Недостаточно средств на балансе');
    }

    
    $prevStmt = $pdo->prepare(
        'SELECT user_id, amount FROM bids WHERE lot_id = ? ORDER BY amount DESC LIMIT 1'
    );
    $prevStmt->execute([$lotId]);
    $prevBid = $prevStmt->fetch();

    
    $pdo->prepare('INSERT INTO bids (lot_id, user_id, amount) VALUES (?,?,?)')
        ->execute([$lotId, $currentUser['id'], $amount]);

    
    $pdo->prepare('UPDATE lots SET current_price = ? WHERE id = ?')
        ->execute([$amount, $lotId]);

    
    if ($prevBid && $prevBid['user_id'] !== $currentUser['id']) {
        addNotification(
            $pdo,
            $prevBid['user_id'],
            'Вашу ставку на «' . $lot['title'] . '» перебили. Новая цена: ' . number_format($amount, 0, ',', ' ') . ' ₽',
            'warning',
            $lotId
        );
    }

    $pdo->commit();

    
    $newBalance = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
    $newBalance->execute([$currentUser['id']]);
    $balance = $newBalance->fetchColumn();

    
    $bidCount = $pdo->prepare('SELECT COUNT(*) FROM bids WHERE lot_id = ?');
    $bidCount->execute([$lotId]);

    echo json_encode([
        'success'      => true,
        'new_price'    => $amount,
        'new_price_fmt'=> number_format($amount, 0, ',', ' ') . ' ₽',
        'bid_count'    => (int)$bidCount->fetchColumn(),
        'balance_fmt'  => number_format($balance, 0, ',', ' ') . ' ₽',
    ]);

} catch (Throwable $e) {
    $pdo->rollBack();
    err('Ошибка ставки: ' . $e->getMessage());
}

