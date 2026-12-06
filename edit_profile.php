<?php
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/services.php';

$user = require_login();
$userId = (int)$user['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name   = trim($_POST['name'] ?? '');
    $bio    = trim($_POST['bio'] ?? '');
    $skills = trim($_POST['skills'] ?? '');

    if (strlen($name) < 2 || strlen($name) > 50) {
        $errors[] = 'Имя обязательно: от 2 до 50 символов.';
    }

    if (!$errors) {
        $stmt = db()->prepare('UPDATE users SET name = ?, bio = ?, skills = ? WHERE id = ?');
        $stmt->execute([$name, $bio, $skills, $userId]);
        
        $_SESSION['flash'] = 'Профиль успешно обновлён.';
        redirect('profile.php');
    }
} else {
    $stmt = db()->prepare('SELECT name, bio, skills FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $profile = $stmt->fetch();
}
page_header('Редактирование профиля');
?>
<h1>✏️ Редактирование профиля</h1>
<?php show_errors($errors); ?>
<form method="post" class="form">
    <?= csrf_field() ?>
    <label>Имя <input type="text" name="name" value="<?= e($profile['name']) ?>" required></label>
    <label>О себе (Bio) <textarea name="bio" rows="4"><?= e($profile['bio']) ?></textarea></label>
    <label>Навыки (Skills) <input type="text" name="skills" value="<?= e($profile['skills']) ?>" placeholder="Например: PHP, SQL, Дизайн"></label>
    <button type="submit">Сохранить</button>
</form>
<?php page_footer(); ?>