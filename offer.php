<?php
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/services.php';

$offer = get_offer((int)($_GET['id'] ?? 0));
if (!$offer) {
    http_response_code(404);
    page_header('Не найдено');
    echo '<div class="empty-state" style="border-color: #f5c6cb; background: #fff3f3;">';
    echo '<h2 style="color: #8a1c1c;">Предложение не найдено </h2>';
    echo '<p>Возможно, оно было удалено или вы перешли по неверной ссылке.</p>';
    echo '<p><a href="index.php">← Вернуться в каталог</a></p>';
    echo '</div>';
    page_footer();
    exit;
}

$user = current_user();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_login();
    csrf_check();
    $res = create_request((int)$user['id'], (int)$offer['id'], (string)($_POST['message'] ?? ''));
    $errors = $res['errors'];
    if (!$errors) {
        $_SESSION['flash'] = 'Заявка успешно отправлена автору.';
        redirect('offer.php?id=' . (int)$offer['id']);
    }
}
$isOwner = $user && (int)$user['id'] === (int)$offer['user_id'];
page_header($offer['title']);
?>
<article class="card">
  <h1><?= e($offer['title']) ?></h1>
  <p class="meta">📁 <?= e($offer['category_name']) ?> · 👤 автор: <?= e($offer['author_name']) ?> · <?= e(status_label($offer['status'])) ?></p>
  <p class="meta">🕒 создано: <?= e($offer['created_at']) ?><?= $offer['updated_at'] ? ' · изменено: ' . e($offer['updated_at']) : '' ?></p>
  <p style="margin-top: 16px; white-space: pre-wrap;"><?= e($offer['description']) ?></p>
</article>

<?php if ($isOwner): ?>
  <p>
    <a href="offer_form.php?id=<?= (int)$offer['id'] ?>" style="color: var(--primary); font-weight: 500;">✏️ Редактировать предложение</a>
    &nbsp;·&nbsp;
    <a href="delete_offer.php?id=<?= (int)$offer['id'] ?>" style="color: var(--danger-text); font-weight: 500;">🗑 Удалить</a>
  </p>
<?php elseif ($offer['status'] === 'active'): ?>
  <h2>Оставить заявку</h2>
  <?php if (!$user): ?>
    <p class="meta"><a href="login.php">Войдите</a>, чтобы оставить заявку.</p>
  <?php else: ?>
    <?php show_errors($errors); ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Сообщение автору 
        <textarea name="message" rows="4" required minlength="5" maxlength="500" placeholder="Опишите, какая помощь вам нужна..."><?= e($_POST['message'] ?? '') ?></textarea>
      </label>
      <button>Отправить заявку</button>
    </form>
  <?php endif; ?>
<?php else: ?>
  <p class="meta">Это предложение закрыто, заявки больше не принимаются.</p>
<?php endif; ?>
<?php page_footer();