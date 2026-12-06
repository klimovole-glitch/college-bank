<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['flash'] = 'Войдите, чтобы продолжить.';
        redirect('login.php');
    }
    return $u;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name']];
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Неверный CSRF-токен. Обновите страницу и попробуйте снова.');
    }
}

function flash(): ?string
{
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function status_label(string $s): string
{
    return [
        'new' => '🆕 Новая', 
        'accepted' => '✅ Принята', 
        'rejected' => '❌ Отклонена',
        'active' => '🟢 Активно', 
        'closed' => '⚪ Закрыто'
    ][$s] ?? $s;
}

function page_header(string $title): void
{
    $u = current_user();
    $flash = flash();
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($title) . ' — Колледж.Банк</title>'
       . '<link rel="stylesheet" href="assets/style.css"></head><body>'
       . '<header><a class="logo" href="index.php">🎓 Колледж.Банк</a><nav>';
    if ($u) {
        echo '<a href="offer_form.php">➕ Предложение</a><a href="profile.php">👤 Кабинет ('
           . e($u['name']) . ')</a>'
           . '<form method="post" action="logout.php" class="inline">' . csrf_field()
           . '<button class="link">Выход</button></form>';
    } else {
        echo '<a href="login.php">Вход</a><a href="register.php">Регистрация</a>';
    }
    echo '</nav></header><main>';
    if ($flash) {
        echo '<div class="flash">✅ ' . e($flash) . '</div>';
    }
}

function page_footer(): void
{
    echo '</main><footer>Колледж.Банк · MVP · Специальность 09.02.07</footer></body></html>';
}

function show_errors(array $errors): void
{
    if ($errors) {
        echo '<ul class="errors">';
        foreach ($errors as $er) {
            echo '<li>' . e($er) . '</li>';
        }
        echo '</ul>';
    }
}