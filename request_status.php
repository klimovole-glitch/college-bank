<?php
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/services.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('profile.php');
}
csrf_check();
$ok = set_request_status((int)$user['id'], (int)($_POST['request_id'] ?? 0), (string)($_POST['status'] ?? ''));
$_SESSION['flash'] = $ok ? 'Статус заявки обновлён.' : 'Не удалось изменить статус (нет доступа или заявка уже обработана).';
redirect('profile.php');
