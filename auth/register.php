<?php
require_once __DIR__ . '/../includes/init.php';

if ($currentUser) redirect('../index.php');

$errors = [];
$formData = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']  ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password']   ?? '';
    $confirm  = $_POST['confirm']    ?? '';

    if (mb_strlen($name) < 2) {
        $errors['name'] = 'Имя должно содержать минимум 2 символа';
    }
    if (mb_strlen($name) > 100) {
        $errors['name'] = 'Имя слишком длинное';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Некорректный email';
    }

    if (strlen($password) < 6) {
        $errors['password'] = 'Пароль должен содержать минимум 6 символов';
    } elseif ($password !== $confirm) {
        $errors['confirm'] = 'Пароли не совпадают';
    }

    if (empty($errors['email'])) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Пользователь с таким email уже зарегистрирован';
        }
    }

    $formData = ['name' => $name, 'email' => $email];

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, balance) VALUES (?,?,?,500.00)'
        );
        $stmt->execute([$name, $email, $hash]);
        $userId = $pdo->lastInsertId();

        $pdo->prepare('INSERT INTO transactions (user_id, type, amount, description) VALUES (?,?,?,?)')
            ->execute([$userId, 'deposit', 500.00, 'Стартовый бонус при регистрации']);

        addNotification(
            $pdo,
            $userId,
            'Добро пожаловать в BidVault! На ваш баланс начислено 500 ₽',
            'success'
        );

        $_SESSION['user_id'] = $userId;
        redirect('../index.php', 'success', 'Добро пожаловать в BidVault, ' . $name . '!');
    }
}

$pageTitle = 'Регистрация';
$depth = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card animate-fadeUp">
        <div class="auth-header">
            <div class="auth-logo">⚡</div>
            <h1>Создать аккаунт</h1>
            <p>Регистрация на платформе BidVault</p>
        </div>

        <form method="POST" class="auth-form" novalidate>
            <div class="form-group <?= isset($errors['name']) ? 'has-error' : '' ?>">
                <label for="name">Ваше имя</label>
                <input type="text" id="name" name="name"
                       value="<?= e($formData['name']) ?>"
                       placeholder="Как к вам обращаться" autocomplete="name" required>
                <?php if (isset($errors['name'])): ?>
                    <span class="field-error"><?= e($errors['name']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?= isset($errors['email']) ? 'has-error' : '' ?>">
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       value="<?= e($formData['email']) ?>"
                       placeholder="you@example.com" autocomplete="email" required>
                <?php if (isset($errors['email'])): ?>
                    <span class="field-error"><?= e($errors['email']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?= isset($errors['password']) ? 'has-error' : '' ?>">
                <label for="password">Пароль</label>
                <div class="input-password">
                    <input type="password" id="password" name="password"
                           placeholder="Минимум 6 символов" autocomplete="new-password" required>
                    <button type="button" class="toggle-pass" data-target="password" title="Показать/скрыть">👁</button>
                </div>
                <?php if (isset($errors['password'])): ?>
                    <span class="field-error"><?= e($errors['password']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?= isset($errors['confirm']) ? 'has-error' : '' ?>">
                <label for="confirm">Подтверждение пароля</label>
                <div class="input-password">
                    <input type="password" id="confirm" name="confirm"
                           placeholder="Повторите пароль" autocomplete="new-password" required>
                    <button type="button" class="toggle-pass" data-target="confirm" title="Показать/скрыть">👁</button>
                </div>
                <?php if (isset($errors['confirm'])): ?>
                    <span class="field-error"><?= e($errors['confirm']) ?></span>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg">
                Зарегистрироваться
            </button>
        </form>

        <p class="auth-switch">
            Уже есть аккаунт?
            <a href="login.php">Войти</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
