<?php
require_once __DIR__ . '/../includes/init.php';

if ($currentUser) redirect('../index.php');

$errors = [];
$formEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $formEmail = $email;

    if (!$email || !$password) {
        $errors['general'] = 'Заполните все поля';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            redirect('../index.php', 'success', 'С возвращением, ' . $user['name'] . '!');
        } else {
            $errors['general'] = 'Неверный email или пароль';
        }
    }
}

$pageTitle = 'Вход';
$depth = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card animate-fadeUp">
        <div class="auth-header">
            <div class="auth-logo">⚡</div>
            <h1>Добро пожаловать</h1>
            <p>Войдите в свой аккаунт BidVault</p>
        </div>

        <?php if (isset($errors['general'])): ?>
            <div class="alert alert-error shake"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <form method="POST" class="auth-form">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       value="<?= e($formEmail) ?>"
                       placeholder="you@example.com" autocomplete="email" required>
            </div>

            <div class="form-group">
                <label for="password">Пароль</label>
                <div class="input-password">
                    <input type="password" id="password" name="password"
                           placeholder="Ваш пароль" autocomplete="current-password" required>
                    <button type="button" class="toggle-pass" data-target="password" title="Показать">👁</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg">
                Войти
            </button>
        </form>

        <p class="auth-switch">
            Нет аккаунта?
            <a href="register.php">Зарегистрироваться</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
