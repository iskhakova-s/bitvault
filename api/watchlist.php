<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/init.php';

if (!$currentUser) {
    echo json_encode(['success' => false, 'error' => 'Требуется авторизация']);
    exit;
}

$json  = (array)json_decode(file_get_contents('php://input'), true);
$lotId = (int)($json['lot_id'] ?? 0);

if (!$lotId) {
    echo json_encode(['success' => false, 'error' => 'Некорректный лот']);
    exit;
}

$check = $pdo->prepare('SELECT id FROM watchlist WHERE user_id = ? AND lot_id = ?');
$check->execute([$currentUser['id'], $lotId]);

if ($check->fetch()) {
    $pdo->prepare('DELETE FROM watchlist WHERE user_id = ? AND lot_id = ?')
        ->execute([$currentUser['id'], $lotId]);
    echo json_encode(['success' => true, 'action' => 'removed']);
} else {
    $pdo->prepare('INSERT INTO watchlist (user_id, lot_id) VALUES (?,?)')
        ->execute([$currentUser['id'], $lotId]);
    echo json_encode(['success' => true, 'action' => 'added']);
}

