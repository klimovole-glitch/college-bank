<?php
require_once __DIR__ . '/../inc/helpers.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    logout_user();
}
redirect('index.php');
