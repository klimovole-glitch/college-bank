<?php
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/services.php';

$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('profile.php');
}
csrf_check();

$requestId = (int)($_POST['request_id'] ?? 0);
$newStatus = (string)($_POST['status'] ?? '');

$request = $requestId ? get_request($requestId) : null;
if (!$request) {
    deny_page(404, 'Заявка не найдена', 'Заявка с таким номером не существует.');
}
if ((int)$request['receiver_id'] !== (int)$user['id']) {
    deny_page(403, 'Доступ запрещён', 'Принимать и отклонять можно только заявки на свои предложения.');
}

$ok = set_request_status((int)$user['id'], $requestId, $newStatus);
$_SESSION['flash'] = $ok
    ? 'Статус заявки обновлён.'
    : 'Не удалось изменить статус (неверный статус или заявка уже обработана).';
redirect('profile.php');
