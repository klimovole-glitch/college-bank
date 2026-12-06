<?php
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $path = defined('DB_PATH') ? DB_PATH : __DIR__ . '/../data/college_bank.sqlite';
    $isNew = $path === ':memory:' || !file_exists($path);
    if ($path !== ':memory:' && !is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    if ($isNew) {
        $pdo->exec(file_get_contents(__DIR__ . '/../schema.sql'));
    }
    // Миграция для уже существующих баз: столбец updated_at и индекс (ПЗ №5)
    $cols = array_column($pdo->query('PRAGMA table_info(offers)')->fetchAll(), 'name');
    if ($cols && !in_array('updated_at', $cols, true)) {
        $pdo->exec('ALTER TABLE offers ADD COLUMN updated_at TEXT');
    }
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_offers_user_status ON offers (user_id, status)');
    return $pdo;
}