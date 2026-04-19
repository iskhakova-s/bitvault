</main>
<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-brand">
            <a href="<?= $depth ?? '../' ?>index.php" class="logo logo-sm">
                <span class="logo-icon">⚡</span>
                <span class="logo-text">Bid<span class="logo-accent">Vault</span></span>
            </a>
            <p class="footer-tagline">Честные торги, прозрачные правила и удобный сервис для участников.</p>
        </div>

        <div class="footer-col">
            <h4>Аукцион</h4>
            <a href="<?= $depth ?? '../' ?>lots/index.php">Все лоты</a>
            <a href="<?= $depth ?? '../' ?>lots/create.php">Создать лот</a>
            <a href="<?= $depth ?? '../' ?>index.php#categories">Категории</a>
        </div>

        <div class="footer-col">
            <h4>Аккаунт</h4>
            <a href="<?= $depth ?? '../' ?>profile.php">Профиль</a>
            <?php if (!$currentUser): ?>
                <a href="<?= $depth ?? '../' ?>auth/login.php">Войти</a>
                <a href="<?= $depth ?? '../' ?>auth/register.php">Регистрация</a>
            <?php endif; ?>
        </div>

        <div class="footer-col">
            <h4>Поддержка</h4>
            <a href="<?= $depth ?? '../' ?>about.php">О нас</a>
            <a href="<?= $depth ?? '../' ?>about.php#how">Как проходят торги</a>
            <a href="<?= $depth ?? '../' ?>about.php#contacts">Контакты</a>
        </div>
    </div>

    <div class="footer-bottom">
        <p>© 2025 BidVault. Все права защищены.</p>
        <p>Поддержка 24/7 по вопросам лотов, торгов и передачи предметов</p>
    </div>
</footer>

<div id="toast-container"></div>

<script>
    const DEPTH = '<?= $depth ?? "../" ?>';
    const USER_ID = <?= isset($currentUser['id']) ? $currentUser['id'] : 'null' ?>;
</script>
<script src="<?= $depth ?? '../' ?>js/main.js"></script>
</body>
</html>

