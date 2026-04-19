<?php
// ============================================================
//  BidVault — вспомогательные функции
// ============================================================

/** Форматирование суммы в рублях */
function money(float $amount): string {
    return number_format($amount, 0, ',', ' ') . ' ₽';
}

/** Форматирование остатка времени до окончания лота */
function timeLeft(string $endTime): array {
    $diff = strtotime($endTime) - time();
    if ($diff <= 0) return ['label' => 'Завершён', 'urgent' => true, 'seconds' => 0];

    $days    = intdiv($diff, 86400);
    $hours   = intdiv($diff % 86400, 3600);
    $minutes = intdiv($diff % 3600, 60);
    $seconds = $diff % 60;

    if ($days > 0)        $label = "{$days}д {$hours}ч";
    elseif ($hours > 0)   $label = "{$hours}ч {$minutes}м";
    else                  $label = "{$minutes}м {$seconds}с";

    return ['label' => $label, 'urgent' => $diff < 3600, 'seconds' => $diff];
}

/** Счётчик ставок на лот */
function bidCount(PDO $pdo, int $lotId): int {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bids WHERE lot_id = ?');
    $stmt->execute([$lotId]);
    return (int)$stmt->fetchColumn();
}

/** Перенаправление с flash-сообщением */
function redirect(string $url, string $type = '', string $msg = ''): never {
    if ($type && $msg) {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
    }
    header('Location: ' . $url);
    exit;
}

/** Отображение flash-сообщения */
function flash(): string {
    if (empty($_SESSION['flash'])) return '';
    ['type' => $type, 'msg' => $msg] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $icon = match($type) {
        'success' => '✓', 'error' => '✕', 'warning' => '⚠', default => 'ℹ'
    };
    return sprintf(
        '<div class="flash flash-%s" role="alert"><span class="flash-icon">%s</span>%s</div>',
        htmlspecialchars($type), $icon, htmlspecialchars($msg)
    );
}

/** Количество непрочитанных уведомлений */
function unreadNotifications(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/** Требует авторизации */
function requireAuth(): void {
    if (empty($_SESSION['user_id'])) {
        redirect('../auth/login.php', 'warning', 'Необходимо войти в аккаунт');
    }
}

/** Экранирование для HTML */
function e(mixed $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/** Добавить уведомление пользователю */
function addNotification(PDO $pdo, int $userId, string $message, string $type = 'info', ?int $lotId = null): void {
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, message, type, lot_id) VALUES (?,?,?,?)');
    $stmt->execute([$userId, $message, $type, $lotId]);
}

/** Сохранение загруженного изображения лота */
function storeLotImageUpload(array $file, ?string &$error = null): ?string {
    $error = null;

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $error = 'Не удалось загрузить изображение. Повторите попытку.';
        return null;
    }

    $tmpName = $file['tmp_name'] ?? '';
    if (!$tmpName || !is_uploaded_file($tmpName)) {
        $error = 'Некорректный файл загрузки.';
        return null;
    }

    $maxSize = 5 * 1024 * 1024; // 5MB
    if (($file['size'] ?? 0) > $maxSize) {
        $error = 'Размер изображения не должен превышать 5 МБ.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($tmpName);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        $error = 'Поддерживаются только JPG, PNG и WEBP.';
        return null;
    }

    $uploadDir = __DIR__ . '/../uploads/lots';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        $error = 'Не удалось подготовить папку для загрузки.';
        return null;
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $targetPath = $uploadDir . '/' . $fileName;
    if (!move_uploaded_file($tmpName, $targetPath)) {
        $error = 'Не удалось сохранить изображение на сервере.';
        return null;
    }

    // Храним веб-путь в формате от корня сайта, чтобы он работал на любых страницах
    return '/uploads/lots/' . $fileName;
}

/** Подготовка пути изображения под текущую глубину страницы */
function imageSrc(?string $path, string $depth = ''): ?string {
    $path = trim((string)$path);
    if ($path === '') return null;

    if (preg_match('#^(https?://|data:|/)#i', $path)) {
        return $path;
    }

    return $depth . ltrim($path, '/');
}
