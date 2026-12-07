<?php
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/services.php';

$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('profile.php');
}
csrf_check();

$requestId = (int)($_POST['request_id'] ?? 0);

$request = $requestId ? get_request($requestId) : null;
if (!$request) {
    deny_page(404, 'Заявка не найдена', 'Заявка с таким номером не существует.');
}
if ((int)$request['sender_id'] !== (int)$user['id']) {
    deny_page(403, 'Доступ запрещён', 'Отменить можно только свою заявку.');
}

$ok = cancel_request((int)$user['id'], $requestId);
$_SESSION['flash'] = $ok
    ? 'Заявка отменена.'
    : 'Не удалось отменить заявку (она уже обработана).';
redirect('profile.php');
