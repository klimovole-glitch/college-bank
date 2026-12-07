<?php
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/services.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = authenticate((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
    if ($user) {
        login_user($user);
        redirect('profile.php');
    }
    $errors[] = 'Неверный email или пароль.';
    if (($_SESSION['login_locked_until'] ?? 0) > time()) {
        $errors[] = 'Слишком много попыток. Повторите вход через ' . ceil(($_SESSION['login_locked_until'] - time()) / 60) . ' мин.';
    }
}
page_header('Вход');
?>
<h1>Вход</h1>
<?php show_errors($errors); ?>
<form method="post" class="form">
  <?= csrf_field() ?>
  <label>Email <input type="email" name="email" required placeholder="student@college.ru"></label>
  <label>Пароль <input type="password" name="password" required placeholder="Ваш пароль"></label>
  <button>Войти</button>
</form>
<p style="color: var(--muted); font-size: 0.9rem;">Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
<?php page_footer();
