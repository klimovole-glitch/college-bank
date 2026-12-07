<?php
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/services.php';

$user = require_login();
$userId = (int)$user['id'];
$errors = [];
$profile = get_profile($userId);
if (!$profile) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $profile['name']   = (string)($_POST['name'] ?? '');
    $profile['bio']    = (string)($_POST['bio'] ?? '');
    $profile['skills'] = (string)($_POST['skills'] ?? '');

    $res = update_profile($userId, $profile['name'], $profile['bio'], $profile['skills']);
    $errors = $res['errors'];
    if ($res['ok']) {
        $_SESSION['user']['name'] = trim($profile['name']);
        $_SESSION['flash'] = 'Профиль успешно обновлён.';
        redirect('profile.php');
    }
}
page_header('Редактирование профиля');
?>
<h1>✏️ Редактирование профиля</h1>
<?php show_errors($errors); ?>
<form method="post" class="form">
    <?= csrf_field() ?>
    <label>Имя <input type="text" name="name" value="<?= e($profile['name']) ?>" required minlength="2" maxlength="50"></label>
    <label>О себе (Bio) <textarea name="bio" rows="4" maxlength="500"><?= e($profile['bio']) ?></textarea></label>
    <label>Навыки (Skills) <input type="text" name="skills" maxlength="200" value="<?= e($profile['skills']) ?>" placeholder="Например: PHP, SQL, Дизайн"></label>
    <button type="submit">Сохранить</button>
</form>
<?php page_footer();
