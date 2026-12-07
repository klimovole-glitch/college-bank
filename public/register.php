<?php
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/services.php';
$errors = [];
$name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = (string)($_POST['name'] ?? '');
    $email = (string)($_POST['email'] ?? '');
    $res = register_user($name, $email, (string)($_POST['password'] ?? ''));
    $errors = $res['errors'];
    if (!$errors) {
        $_SESSION['flash'] = 'Регистрация прошла успешно. Войдите в систему.';
        redirect('login.php');
    }
}
page_header('Регистрация');
?>
<h1>Регистрация</h1>
<?php show_errors($errors); ?>
<form method="post" class="form">
  <?= csrf_field() ?>
  <label>Имя <input name="name" value="<?= e($name) ?>" required minlength="2" maxlength="50" placeholder="Иван Иванов"></label>
  <label>Email <input type="email" name="email" value="<?= e($email) ?>" required placeholder="student@college.ru"></label>
  <label>Пароль <input type="password" name="password" required minlength="6" placeholder="Минимум 6 символов"></label>
  <button>Зарегистрироваться</button>
</form>
<p style="color: var(--muted); font-size: 0.9rem;">Уже есть аккаунт? <a href="login.php">Войти</a></p>
<?php page_footer();
