<?php
// Совместимость со страницами, ещё не переведёнными на MVC: db() возвращает то же подключение, что и getPdo().
require_once __DIR__ . '/../config/database.php';

function db(): PDO
{
    return getPdo();
}
