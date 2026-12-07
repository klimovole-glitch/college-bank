<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../app/Models/OfferModel.php';
require_once __DIR__ . '/../app/Models/CategoryModel.php';

const OFFERS_PER_PAGE = 10;
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 300;

/**
 * Типы публикаций (поле offers.type) определены в модели OfferModel::TYPES; здесь — короткий псевдоним.
 */
const OFFER_TYPES = OfferModel::TYPES;

function type_label(string $t): string
{
    return OFFER_TYPES[$t] ?? $t;
}

/**
 * Длина строки в символах (а не в байтах): для кириллицы strlen() даёт вдвое больше.
 */
function text_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function register_user(string $name, string $email, string $password): array
{
    $name = trim($name);
    $email = strtolower(trim($email));
    $errors = [];
    if (text_len($name) < 2 || text_len($name) > 50) {
        $errors[] = 'Имя должно содержать от 2 до 50 символов.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || text_len($email) > 100) {
        $errors[] = 'Укажите корректный email (не длиннее 100 символов).';
    }
    if (strlen($password) < 6 || strlen($password) > 72) {
        $errors[] = 'Пароль: от 6 до 72 символов.';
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
    // Блокировка временная: после LOGIN_MAX_ATTEMPTS неудач вход закрыт на LOGIN_LOCK_SECONDS секунд.
    if (!empty($_SESSION['login_locked_until'])) {
        if ($_SESSION['login_locked_until'] > time()) {
            return null;
        }
        $_SESSION['login_attempts'] = 0;
        unset($_SESSION['login_locked_until']);
    }

    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([strtolower(trim($email))]);
    $user = $st->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['login_attempts'] = 0;
        return $user;
    }

    $_SESSION['login_attempts']++;
    if ($_SESSION['login_attempts'] >= LOGIN_MAX_ATTEMPTS) {
        $_SESSION['login_locked_until'] = time() + LOGIN_LOCK_SECONDS;
    }
    return null;
}

function validate_offer(array $d): array
{
    $e = [];
    $title = trim($d['title'] ?? '');
    $desc = trim($d['description'] ?? '');
    if (text_len($title) < 3 || text_len($title) > 100) {
        $e[] = 'Заголовок: от 3 до 100 символов.';
    }
    if (text_len($desc) < 10 || text_len($desc) > 1000) {
        $e[] = 'Описание: от 10 до 1000 символов.';
    }
    $st = db()->prepare('SELECT 1 FROM categories WHERE id = ?');
    $st->execute([(int)($d['category_id'] ?? 0)]);
    if (!$st->fetchColumn()) {
        $e[] = 'Выберите категорию из списка.';
    }
    if (!array_key_exists((string)($d['type'] ?? 'help'), OFFER_TYPES)) {
        $e[] = 'Выберите тип предложения из списка.';
    }
    return $e;
}

function create_offer(int $userId, array $d): array
{
    $errors = validate_offer($d);
    if ($errors) {
        return ['errors' => $errors, 'id' => null];
    }
    $type = (string)($d['type'] ?? 'help');
    $st = db()->prepare('INSERT INTO offers (user_id, category_id, title, description, type) VALUES (?, ?, ?, ?, ?)');
    $st->execute([$userId, (int)$d['category_id'], trim($d['title']), trim($d['description']), $type]);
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
    // если тип не передан, сохраняется прежний
    $type = (string)($d['type'] ?? $offer['type'] ?? 'help');
    $st = db()->prepare(
        'UPDATE offers SET title = ?, description = ?, category_id = ?, type = ?, status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND user_id = ?'
    );
    $st->execute([trim($d['title']), trim($d['description']), (int)$d['category_id'], $type, $status, $offerId, $userId]);
    return ['errors' => [], 'ok' => true];
}

function delete_offer(int $userId, int $offerId): bool
{
    $st = db()->prepare('DELETE FROM offers WHERE id = ? AND user_id = ?');
    $st->execute([$offerId, $userId]);
    return $st->rowCount() === 1;
}

/**
 * Поиск предложений. SQL вынесен в OfferModel::getActive(); функция оставлена для совместимости
 * со страницами и тестами, ещё не переведёнными на MVC. $limit = null — без пагинации.
 */
function search_offers(?int $categoryId = null, string $q = '', ?int $limit = null, int $offset = 0, string $sort = 'new', ?string $type = null): array
{
    return (new OfferModel(db()))->getActive($categoryId, $q, $limit, $offset, $sort, $type);
}

function count_offers(?int $categoryId = null, string $q = '', ?string $type = null): int
{
    return (new OfferModel(db()))->countActive($categoryId, $q, $type);
}

/**
 * Параметры страницы: номер страницы приводится к диапазону 1..последняя.
 */
function paginate(int $total, int $page, int $size = OFFERS_PER_PAGE): array
{
    $pages = max(1, (int)ceil($total / $size));
    $page = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'size' => $size, 'offset' => ($page - 1) * $size, 'total' => $total];
}

/**
 * Проверка и сохранение профиля (имя 2..50, о себе до 500, навыки до 200 символов).
 */
function validate_profile(string $name, string $bio, string $skills): array
{
    $e = [];
    if (text_len($name) < 2 || text_len($name) > 50) {
        $e[] = 'Имя обязательно: от 2 до 50 символов.';
    }
    if (text_len($bio) > 500) {
        $e[] = 'О себе: не более 500 символов.';
    }
    if (text_len($skills) > 200) {
        $e[] = 'Навыки: не более 200 символов.';
    }
    return $e;
}

function update_profile(int $userId, string $name, string $bio, string $skills): array
{
    [$name, $bio, $skills] = [trim($name), trim($bio), trim($skills)];
    $errors = validate_profile($name, $bio, $skills);
    if ($errors) {
        return ['errors' => $errors, 'ok' => false];
    }
    $st = db()->prepare('UPDATE users SET name = ?, bio = ?, skills = ? WHERE id = ?');
    $st->execute([$name, $bio, $skills, $userId]);
    return ['errors' => [], 'ok' => true];
}

function get_profile(int $userId): ?array
{
    $st = db()->prepare('SELECT id, name, email, bio, skills, created_at FROM users WHERE id = ?');
    $st->execute([$userId]);
    return $st->fetch() ?: null;
}

function categories(): array
{
    return (new CategoryModel(db()))->all();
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

/**
 * Заявка по id (для проверки существования и прав доступа).
 */
function get_request(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM requests WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/**
 * Поиск существующей заявки отправителя на предложение (для проверки статуса на странице offer.php).
 */
function find_user_request(int $senderId, int $offerId): ?array
{
    $st = db()->prepare('SELECT * FROM requests WHERE sender_id = ? AND offer_id = ?');
    $st->execute([$senderId, $offerId]);
    return $st->fetch() ?: null;
}

/**
 * Создание заявки на сотрудничество (ПЗ №7).
 * sender_id — из сессии, receiver_id — только из БД (автор предложения), не из формы.
 * Проверяет доступность предложения, запрет отклика на своё предложение,
 * длину сообщения (5..500 символов) и уникальность пары (offer_id, sender_id).
 */
function create_request(int $senderId, int $offerId, string $message): array
{
    $message = trim($message);
    $offer = get_offer($offerId);
    $errors = [];
    if (!$offer || $offer['status'] !== 'active') {
        return ['errors' => ['Предложение недоступно для отклика.'], 'id' => null];
    }
    $receiverId = (int)$offer['user_id'];
    if ($receiverId === $senderId) {
        $errors[] = 'Нельзя оставить заявку на своё предложение.';
    }
    $len = text_len($message);
    if ($len < 5 || $len > 500) {
        $errors[] = 'Сообщение: от 5 до 500 символов.';
    }
    if (!$errors) {
        $st = db()->prepare('SELECT 1 FROM requests WHERE offer_id = ? AND sender_id = ?');
        $st->execute([$offerId, $senderId]);
        if ($st->fetchColumn()) {
            $errors[] = 'Вы уже оставляли заявку на это предложение.';
        }
    }
    if ($errors) {
        return ['errors' => $errors, 'id' => null];
    }
    $st = db()->prepare(
        'INSERT INTO requests (offer_id, sender_id, receiver_id, message, status) VALUES (?, ?, ?, ?, ?)'
    );
    $st->execute([$offerId, $senderId, $receiverId, $message, 'pending']);
    return ['errors' => [], 'id' => (int)db()->lastInsertId()];
}

/**
 * Входящие заявки получателя (автора предложений): WHERE receiver_id = ? (ПЗ №7).
 */
function incoming_requests(int $receiverId): array
{
    $st = db()->prepare(
        'SELECT r.*, o.title AS offer_title, u.name AS sender_name
         FROM requests r
         JOIN offers o ON o.id = r.offer_id
         JOIN users u ON u.id = r.sender_id
         WHERE r.receiver_id = ?
         ORDER BY r.id DESC'
    );
    $st->execute([$receiverId]);
    return $st->fetchAll();
}

/**
 * Исходящие заявки отправителя: WHERE sender_id = ? (ПЗ №7).
 */
function outgoing_requests(int $senderId): array
{
    $st = db()->prepare(
        'SELECT r.*, o.title AS offer_title, u.name AS author_name
         FROM requests r
         JOIN offers o ON o.id = r.offer_id
         JOIN users u ON u.id = r.receiver_id
         WHERE r.sender_id = ?
         ORDER BY r.id DESC'
    );
    $st->execute([$senderId]);
    return $st->fetchAll();
}

/**
 * Смена статуса входящей заявки получателем: accepted или rejected.
 * Разрешена только для заявок в статусе "pending" и только получателю (receiver_id).
 */
function set_request_status(int $receiverId, int $requestId, string $status): bool
{
    if (!in_array($status, ['accepted', 'rejected'], true)) {
        return false;
    }
    $st = db()->prepare(
        'UPDATE requests SET status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND receiver_id = ? AND status = ?'
    );
    $st->execute([$status, $requestId, $receiverId, 'pending']);
    return $st->rowCount() === 1;
}

/**
 * Отмена собственной заявки отправителем (status -> 'cancelled').
 * Доступна только sender_id и только пока статус заявки 'pending'.
 */
function cancel_request(int $senderId, int $requestId): bool
{
    $st = db()->prepare(
        'UPDATE requests SET status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND sender_id = ? AND status = ?'
    );
    $st->execute(['cancelled', $requestId, $senderId, 'pending']);
    return $st->rowCount() === 1;
}
