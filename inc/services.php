<?php
require_once __DIR__ . '/db.php';

function register_user(string $name, string $email, string $password): array
{
    $name = trim($name);
    $email = strtolower(trim($email));
    $errors = [];
    if (strlen($name) < 2 || strlen($name) > 50) {
        $errors[] = 'Имя должно содержать от 2 до 50 символов.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Укажите корректный email.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Пароль должен быть не короче 6 символов.';
    }
    if (!$errors) {
        $st = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) {
            $errors[] = 'Пользователь с таким email уже существует.';
        }
    }
    if ($errors) {
        return ['errors' => $errors, 'id' => null];
    }
    $st = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
    $st->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    return ['errors' => [], 'id' => (int)db()->lastInsertId()];
}

function authenticate(string $email, string $password): ?array
{
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
    }
    if ($_SESSION['login_attempts'] > 5) {
        return null;
    }

    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([strtolower(trim($email))]);
    $user = $st->fetch();
    
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['login_attempts'] = 0;
        return $user;
    }
    
    $_SESSION['login_attempts']++;
    return null;
}

function validate_offer(array $d): array
{
    $e = [];
    $title = trim($d['title'] ?? '');
    $desc = trim($d['description'] ?? '');
    if (strlen($title) < 3 || strlen($title) > 100) {
        $e[] = 'Заголовок: от 3 до 100 символов.';
    }
    if (strlen($desc) < 10 || strlen($desc) > 1000) {
        $e[] = 'Описание: от 10 до 1000 символов.';
    }
    $st = db()->prepare('SELECT 1 FROM categories WHERE id = ?');
    $st->execute([(int)($d['category_id'] ?? 0)]);
    if (!$st->fetchColumn()) {
        $e[] = 'Выберите категорию из списка.';
    }
    return $e;
}

function create_offer(int $userId, array $d): array
{
    $errors = validate_offer($d);
    if ($errors) {
        return ['errors' => $errors, 'id' => null];
    }
    $st = db()->prepare('INSERT INTO offers (user_id, category_id, title, description) VALUES (?, ?, ?, ?)');
    $st->execute([$userId, (int)$d['category_id'], trim($d['title']), trim($d['description'])]);
    return ['errors' => [], 'id' => (int)db()->lastInsertId()];
}

function get_offer(int $id): ?array
{
    $st = db()->prepare(
        'SELECT o.*, u.name AS author_name, c.name AS category_name
         FROM offers o JOIN users u ON u.id = o.user_id JOIN categories c ON c.id = o.category_id
         WHERE o.id = ?'
    );
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function update_offer(int $userId, int $offerId, array $d): array
{
    $offer = get_offer($offerId);
    if (!$offer || (int)$offer['user_id'] !== $userId) {
        return ['errors' => ['Нет доступа к этому предложению.'], 'ok' => false];
    }
    $errors = validate_offer($d);
    if ($errors) {
        return ['errors' => $errors, 'ok' => false];
    }
    $status = ($d['status'] ?? 'active') === 'closed' ? 'closed' : 'active';
    $st = db()->prepare(
        'UPDATE offers SET title = ?, description = ?, category_id = ?, status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND user_id = ?'
    );
    $st->execute([trim($d['title']), trim($d['description']), (int)$d['category_id'], $status, $offerId, $userId]);
    return ['errors' => [], 'ok' => true];
}

/**
 * Удаление предложения (DELETE). Условие WHERE id = ? AND user_id = ? гарантирует,
 * что удалить можно только свою запись. Заявки на предложение удаляются каскадно.
 */
function delete_offer(int $userId, int $offerId): bool
{
    $st = db()->prepare('DELETE FROM offers WHERE id = ? AND user_id = ?');
    $st->execute([$offerId, $userId]);
    return $st->rowCount() === 1;
}

function search_offers(?int $categoryId = null, string $q = ''): array
{
    $sql = 'SELECT o.*, u.name AS author_name, c.name AS category_name
            FROM offers o JOIN users u ON u.id = o.user_id JOIN categories c ON c.id = o.category_id
            WHERE o.status = \'active\'';
    $params = [];
    if ($categoryId) {
        $sql .= ' AND o.category_id = ?';
        $params[] = $categoryId;
    }
    $q = trim($q);
    if ($q !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $sql .= ' AND (o.title LIKE ? ESCAPE \'\\\' OR o.description LIKE ? ESCAPE \'\\\')';
        array_push($params, $like, $like);
    }
    $st = db()->prepare($sql . ' ORDER BY o.id DESC');
    $st->execute($params);
    return $st->fetchAll();
}

function categories(): array
{
    return db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
}

function my_offers(int $userId): array
{
    $st = db()->prepare(
        'SELECT o.*, c.name AS category_name FROM offers o
         JOIN categories c ON c.id = o.category_id WHERE o.user_id = ? ORDER BY o.id DESC'
    );
    $st->execute([$userId]);
    return $st->fetchAll();
}

function create_request(int $userId, int $offerId, string $message): array
{
    $message = trim($message);
    $offer = get_offer($offerId);
    $errors = [];
    if (!$offer || $offer['status'] !== 'active') {
        return ['errors' => ['Предложение недоступно.'], 'id' => null];
    }
    if ((int)$offer['user_id'] === $userId) {
        $errors[] = 'Нельзя оставить заявку на своё предложение.';
    }
    if (strlen($message) < 5 || strlen($message) > 500) {
        $errors[] = 'Сообщение: от 5 до 500 символов.';
    }
    if (!$errors) {
        $st = db()->prepare('SELECT 1 FROM requests WHERE offer_id = ? AND user_id = ?');
        $st->execute([$offerId, $userId]);
        if ($st->fetchColumn()) {
            $errors[] = 'Вы уже оставляли заявку на это предложение.';
        }
    }
    if ($errors) {
        return ['errors' => $errors, 'id' => null];
    }
    $st = db()->prepare('INSERT INTO requests (offer_id, user_id, message) VALUES (?, ?, ?)');
    $st->execute([$offerId, $userId, $message]);
    return ['errors' => [], 'id' => (int)db()->lastInsertId()];
}

function incoming_requests(int $authorId): array
{
    $st = db()->prepare(
        'SELECT r.*, o.title AS offer_title, u.name AS sender_name
         FROM requests r JOIN offers o ON o.id = r.offer_id JOIN users u ON u.id = r.user_id
         WHERE o.user_id = ? ORDER BY r.id DESC'
    );
    $st->execute([$authorId]);
    return $st->fetchAll();
}

function outgoing_requests(int $userId): array
{
    $st = db()->prepare(
        'SELECT r.*, o.title AS offer_title FROM requests r
         JOIN offers o ON o.id = r.offer_id WHERE r.user_id = ? ORDER BY r.id DESC'
    );
    $st->execute([$userId]);
    return $st->fetchAll();
}

function set_request_status(int $authorId, int $requestId, string $status): bool
{
    if (!in_array($status, ['accepted', 'rejected'], true)) {
        return false;
    }
    $st = db()->prepare(
        'UPDATE requests SET status = ?
         WHERE id = ? AND status = \'new\'
           AND offer_id IN (SELECT id FROM offers WHERE user_id = ?)'
    );
    $st->execute([$status, $requestId, $authorId]);
    return $st->rowCount() === 1;
}