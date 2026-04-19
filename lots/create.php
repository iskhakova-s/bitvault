<?php
require_once __DIR__ . '/../includes/init.php';
requireAuth();

$errors   = [];
$formData = ['title'=>'','description'=>'','category_id'=>'','start_price'=>'','min_bid_step'=>'100','days'=>'7'];

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title']        ?? '');
    $description = trim($_POST['description']  ?? '');
    $catId       = (int)($_POST['category_id'] ?? 0);
    $startPrice  = (float)($_POST['start_price'] ?? 0);
    $minStep     = (float)($_POST['min_bid_step'] ?? 100);
    $days        = (int)($_POST['days']          ?? 7);
    $imagePath   = null;

    // Валидация
    if (mb_strlen($title) < 3)  $errors['title']       = 'Название должно быть не менее 3 символов';
    if (mb_strlen($title) > 200) $errors['title']      = 'Название слишком длинное';
    if (!$catId)                  $errors['category_id'] = 'Выберите категорию';
    if ($startPrice < 1)          $errors['start_price'] = 'Начальная цена должна быть больше 0';
    if ($minStep < 1)             $errors['min_bid_step'] = 'Шаг ставки должен быть больше 0';
    if ($days < 1 || $days > 30)  $errors['days']        = 'Длительность от 1 до 30 дней';
    $formData = compact('title','description','catId','startPrice','minStep','days');
    $formData['category_id'] = $catId;

    if (empty($errors)) {
        if (!empty($_FILES['image_file']['name'])) {
            $uploadError = null;
            $imagePath = storeLotImageUpload($_FILES['image_file'], $uploadError);
            if ($uploadError) {
                $errors['image_file'] = $uploadError;
            }
        }
    }

    if (empty($errors)) {
        $endTime = date('Y-m-d H:i:s', strtotime("+$days days"));
        $stmt = $pdo->prepare("
            INSERT INTO lots (title, description, category_id, seller_id, start_price, current_price, min_bid_step, image_url, end_time)
            VALUES (?,?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $title, $description, $catId, $currentUser['id'],
            $startPrice, $startPrice, $minStep,
            $imagePath, $endTime
        ]);
        $lotId = $pdo->lastInsertId();
        redirect('view.php?id=' . $lotId, 'success', 'Лот успешно создан!');
    }
}

$pageTitle = 'Создать лот';
$depth = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="container container-sm">
        <div class="page-hero page-hero-sm">
            <h1>Создать лот</h1>
            <p>Выставьте свой предмет на аукцион</p>
        </div>

        <div class="form-card animate-fadeUp">
            <form method="POST" enctype="multipart/form-data" novalidate>

                <div class="form-section-title">📋 Основная информация</div>

                <div class="form-group <?= isset($errors['title']) ? 'has-error' : '' ?>">
                    <label for="title">Название лота *</label>
                    <input type="text" id="title" name="title"
                           value="<?= e($formData['title']) ?>"
                           placeholder="Например: iPhone 15 Pro Max 256 ГБ" maxlength="200">
                    <?php if (isset($errors['title'])): ?>
                        <span class="field-error"><?= e($errors['title']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="description">Описание</label>
                    <textarea id="description" name="description" rows="5"
                              placeholder="Опишите состояние, комплектацию, историю предмета..."><?= e($formData['description']) ?></textarea>
                </div>

                <div class="form-row-2">
                    <div class="form-group <?= isset($errors['category_id']) ? 'has-error' : '' ?>">
                        <label for="category_id">Категория *</label>
                        <select id="category_id" name="category_id">
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>"
                                    <?= ((string)($formData['category_id'] ?? ($categories[0]['id'] ?? '')) === (string)$c['id']) ? 'selected' : '' ?>>
                                    <?= e($c['icon']) ?> <?= e($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['category_id'])): ?>
                            <span class="field-error"><?= e($errors['category_id']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="days">Длительность аукциона *</label>
                        <select id="days" name="days">
                            <?php foreach ([1,2,3,5,7,10,14,21,30] as $d): ?>
                                <option value="<?= $d ?>" <?= ($formData['days'] ?? 7) == $d ? 'selected' : '' ?>>
                                    <?= $d ?> дн.
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-section-title">💰 Ценообразование</div>

                <div class="form-row-2">
                    <div class="form-group <?= isset($errors['start_price']) ? 'has-error' : '' ?>">
                        <label for="start_price">Начальная цена (₽) *</label>
                        <input type="number" id="start_price" name="start_price"
                               value="<?= e($formData['start_price'] ?? '') ?>"
                               min="1" step="1" placeholder="1000">
                        <?php if (isset($errors['start_price'])): ?>
                            <span class="field-error"><?= e($errors['start_price']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group <?= isset($errors['min_bid_step']) ? 'has-error' : '' ?>">
                        <label for="min_bid_step">Минимальный шаг ставки (₽)</label>
                        <input type="number" id="min_bid_step" name="min_bid_step"
                               value="<?= e($formData['min_bid_step'] ?? 100) ?>"
                               min="1" step="1" placeholder="100">
                        <?php if (isset($errors['min_bid_step'])): ?>
                            <span class="field-error"><?= e($errors['min_bid_step']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-section-title">🖼 Медиа</div>

                <div class="form-group <?= isset($errors['image_file']) ? 'has-error' : '' ?>">
                    <label for="image_file">Изображение лота (необязательно)</label>
                    <div class="upload-picker">
                        <input type="file" id="image_file" name="image_file"
                               accept="image/jpeg,image/png,image/webp">
                        <label for="image_file" class="upload-picker-btn">Выбрать файл</label>
                        <span class="upload-picker-name" id="selectedFileName">Файл не выбран</span>
                    </div>
                    <small class="field-hint">Выберите файл с устройства: JPG, PNG или WEBP, до 5 МБ.</small>
                    <?php if (isset($errors['image_file'])): ?>
                        <span class="field-error"><?= e($errors['image_file']) ?></span>
                    <?php endif; ?>
                    <div class="image-preview" id="imagePreview"></div>
                </div>

                <div class="form-actions">
                    <a href="index.php" class="btn btn-ghost">Отмена</a>
                    <button type="submit" class="btn btn-primary btn-lg">
                        🔨 Выставить на аукцион
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const fileInput = document.getElementById('image_file');
const preview = document.getElementById('imagePreview');

fileInput.addEventListener('change', function() {
    const file = this.files && this.files[0];
    const nameLabel = document.getElementById('selectedFileName');
    if (!file) {
        nameLabel.textContent = 'Файл не выбран';
        preview.innerHTML = '';
        return;
    }
    nameLabel.textContent = file.name;
    const objectUrl = URL.createObjectURL(file);
    preview.innerHTML = `<img src="${objectUrl}" alt="Preview" style="max-height:150px;border-radius:8px;margin-top:.5rem">`;
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
