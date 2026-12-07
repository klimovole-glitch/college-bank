<?php
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/services.php';

$user = require_login();
$id = (int)($_GET['id'] ?? 0);
$offer = null;

if ($id) {
    $offer = get_offer($id);
    if (!$offer || (int)$offer['user_id'] !== (int)$user['id']) {
        http_response_code(403);
        page_header('Доступ запрещён');
        echo '<div class="empty-state" style="border-color: #f5c6cb; background: #fff3f3;">';
        echo '<h2 style="color: #8a1c1c;">Доступ запрещён</h2>';
        echo '<p>Вы не можете редактировать чужое предложение.</p>';
        echo '<p><a href="profile.php">← Вернуться в кабинет</a></p>';
        echo '</div>';
        page_footer();
        exit;
    }
}

$errors = [];
$d = $offer ?? ['title' => '', 'description' => '', 'category_id' => 0, 'type' => 'help', 'status' => 'active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $d = [
        'title' => (string)($_POST['title'] ?? ''),
        'description' => (string)($_POST['description'] ?? ''),
        'category_id' => (int)($_POST['category_id'] ?? 0),
        'type' => (string)($_POST['type'] ?? 'help'),
        'status' => (string)($_POST['status'] ?? 'active'),
    ];
    if ($id) {
        $res = update_offer((int)$user['id'], $id, $d);
        $errors = $res['errors'];
        $target = $id;
    } else {
        $res = create_offer((int)$user['id'], $d);
        $errors = $res['errors'];
        $target = $res['id'];
    }
    if (!$errors) {
        $_SESSION['flash'] = 'Предложение сохранено.';
        redirect('offer.php?id=' . (int)$target);
    }
}
page_header($id ? 'Редактирование' : 'Новое предложение');
?>
<h1><?= $id ? 'Редактирование предложения' : 'Новое предложение' ?></h1>
<?php show_errors($errors); ?>
<form method="post" class="form">
  <?= csrf_field() ?>
  <label>Заголовок
    <input name="title" value="<?= e($d['title']) ?>" required minlength="3" maxlength="100" placeholder="Например: Помощь по SQL">
  </label>
  <label>Тип
    <select name="type">
      <?php foreach (OFFER_TYPES as $key => $label): ?>
        <option value="<?= e($key) ?>" <?= ($d['type'] ?? 'help') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Категория
    <select name="category_id" required>
      <option value="0">— выберите категорию —</option>
      <?php foreach (categories() as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= (int)$d['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Описание
    <textarea name="description" rows="6" required minlength="10" maxlength="1000" placeholder="Подробно опишите, чем вы можете помочь..."><?= e($d['description']) ?></textarea>
  </label>
  <?php if ($id): ?>
    <label>Статус
      <select name="status">
        <option value="active" <?= $d['status'] === 'active' ? 'selected' : '' ?>>🟢 Активно</option>
        <option value="closed" <?= $d['status'] === 'closed' ? 'selected' : '' ?>>⚪ Закрыто</option>
      </select>
    </label>
  <?php endif; ?>
  <button>Сохранить</button>
</form>
<?php page_footer();
