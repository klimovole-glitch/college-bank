<?php
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/services.php';

$user = require_login();
$userId = (int)$user['id'];

// id берём из GET (страница подтверждения) или из POST (само удаление)
$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$offer = $id ? get_offer($id) : null;

if (!$offer) {
    http_response_code(404);
    page_header('Не найдено');
    echo '<div class="empty-state"><h2>Предложение не найдено</h2>';
    echo '<p><a href="profile.php">← Вернуться в кабинет</a></p></div>';
    page_footer();
    exit;
}

// Проверка авторства: user_id записи должен совпадать с user_id из сессии
if ((int)$offer['user_id'] !== $userId) {
    http_response_code(403);
    page_header('Доступ запрещён');
    echo '<div class="empty-state" style="border-color: #f5c6cb; background: #fff3f3;">';
    echo '<h2 style="color: #8a1c1c;">Доступ запрещён</h2>';
    echo '<p>Вы не можете удалить чужое предложение.</p>';
    echo '<p><a href="profile.php">← Вернуться в кабинет</a></p></div>';
    page_footer();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (delete_offer($userId, $id)) {
        $_SESSION['flash'] = 'Предложение удалено.';
    } else {
        $_SESSION['flash'] = 'Не удалось удалить предложение.';
    }
    redirect('profile.php');
}

// GET: страница подтверждения удаления
page_header('Удаление предложения');
?>
<h1>Удаление предложения</h1>
<article class="card">
  <p>Вы действительно хотите удалить предложение «<b><?= e($offer['title']) ?></b>»?</p>
  <p class="meta">Все заявки на это предложение тоже будут удалены. Действие необратимо.</p>
  <form method="post" class="inline">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$offer['id'] ?>">
    <button style="background: #8a1c1c;">Да, удалить</button>
    <a href="offer.php?id=<?= (int)$offer['id'] ?>">Отмена</a>
  </form>
</article>
<?php page_footer();
