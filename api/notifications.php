<?php
// api/notifications.php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/init.php';

if (!$currentUser) {
    echo json_encode(['notifications' => [], 'unread' => 0]);
    exit;
}

// Действия с уведомлениями
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = $payload['action'] ?? 'mark_all_read';

    if ($action === 'mark_all_read') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')
            ->execute([$currentUser['id']]);
        echo json_encode(['success' => true, 'action' => $action]);
        exit;
    }

    if ($action === 'clear_all') {
        $pdo->prepare('DELETE FROM notifications WHERE user_id = ?')
            ->execute([$currentUser['id']]);
        echo json_encode(['success' => true, 'action' => $action]);
        exit;
    }

    if ($action === 'delete_one') {
        $id = (int)($payload['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM notifications WHERE id = ? AND user_id = ?')
                ->execute([$id, $currentUser['id']]);
        }
        echo json_encode(['success' => true, 'action' => $action]);
        exit;
    }

    if ($action === 'mark_read') {
        $id = (int)($payload['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')
                ->execute([$id, $currentUser['id']]);
        }
        echo json_encode(['success' => true, 'action' => $action]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Unknown action']);
    exit;
}

// Получить уведомления
$stmt = $pdo->prepare("
    SELECT n.*, l.title AS lot_title
    FROM notifications n
    LEFT JOIN lots l ON n.lot_id = l.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 10
");
$stmt->execute([$currentUser['id']]);
$notifs = $stmt->fetchAll();

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$countStmt->execute([$currentUser['id']]);
$unread = (int)$countStmt->fetchColumn();

echo json_encode([
    'notifications' => $notifs,
    'unread'        => $unread,
]);
