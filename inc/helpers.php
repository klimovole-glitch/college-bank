<?php
// Обработка ошибок: в рабочем режиме пользователь не видит SQL, пути и stack trace (display_errors = Off),
// подробности пишутся в журнал data/error.log.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
$logDir = __DIR__ . '/../data';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
ini_set('error_log', $logDir . '/error.log');
set_exception_handler(function (Throwable $ex): void {
    error_log(get_class($ex) . ': ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine());
    if (PHP_SAPI !== 'cli') {
        http_response_code(500);
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><title>Ошибка</title>'
           . '<link rel="stylesheet" href="assets/style.css"></head><body><main>'
           . '<div class="empty-state"><h2>Произошла ошибка</h2>'
           . '<p>Попробуйте повторить действие позже.</p><p><a href="index.php">← На главную</a></p></div></main></body></html>';
    } else {
        fwrite(STDERR, 'Произошла ошибка' . PHP_EOL);
    }
    exit(1);
});

if (session_status() === PHP_SESSION_NONE) {
    if (PHP_SAPI !== 'cli') {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    }
    session_start();
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function excerpt(?string $text, int $limit = 160, string $end = '…'): string
{
    $str = (string)$text;
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($str, 0, $limit, $end, 'UTF-8');
    }
    if (strlen($str) <= $limit) {
        return $str;
    }
    return substr($str, 0, $limit) . $end;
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
        http_response_code(403);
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
        'pending'   => '⏳ Ожидает решения',
        'accepted'  => '✅ Принята',
        'rejected'  => '❌ Отклонена',
        'cancelled' => '🚫 Отменена',
        'active'    => '🟢 Активно',
        'closed'    => '⚪ Закрыто',
    ][$s] ?? $s;
}

function page_header(string $title): void
{
    $u = current_user();
    $flash = flash();
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($title) . ' — Колледж.Банк</title>'
       . '<link rel="stylesheet" href="assets/style.css"><script src="assets/app.js" defer></script></head><body>'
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
    echo '</main><footer>Колледж.Банк · Итоговый проект · Специальность 09.02.07</footer></body></html>';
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

/**
 * Страница с кодом ошибки (403/404) и завершением скрипта.
 */
function deny_page(int $code, string $title, string $text): never
{
    http_response_code($code);
    page_header($title);
    $style = $code === 403 ? ' style="border-color: #f5c6cb; background: #fff3f3;"' : '';
    echo '<div class="empty-state"' . $style . '><h2>' . e($title) . '</h2><p>' . e($text) . '</p>'
       . '<p><a href="profile.php">← Вернуться в кабинет</a></p></div>';
    page_footer();
    exit;
}
