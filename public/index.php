<?php
/**
 * Точка входа каталога (MVC). Сюда направляется веб-сервер (document root = public/).
 * Собирает зависимости и передаёт управление контроллеру.
 */
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/services.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/OfferModel.php';
require_once __DIR__ . '/../app/Models/CategoryModel.php';
require_once __DIR__ . '/../app/Controllers/OfferController.php';

$pdo = getPdo();
$controller = new OfferController(new OfferModel($pdo), new CategoryModel($pdo));
$controller->index($_GET);
