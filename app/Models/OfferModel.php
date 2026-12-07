<?php
/**
 * Model: работа с публикациями (offers).
 * Только данные и SQL: без HTML, без параметров запроса и сессий.
 * Подключение PDO передаётся снаружи (config/database.php), модель сама его не создаёт.
 */
class OfferModel
{
    /** Допустимые типы публикаций: ключ хранится в БД, подпись показывается пользователю. */
    public const TYPES = [
        'help'    => '🤝 Предлагаю помощь',
        'skill'   => '🎯 Делюсь навыком',
        'request' => '🔎 Ищу помощь',
    ];

    /** Варианты сортировки каталога (белый список, чтобы в ORDER BY не попала строка пользователя). */
    private const SORTS = [
        'new'   => 'o.id DESC',
        'old'   => 'o.id ASC',
        'title' => 'o.title COLLATE NOCASE ASC, o.id DESC',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Активные публикации с автором и категорией.
     * Без аргументов возвращает все активные, новые сверху; $limit = null — без пагинации.
     */
    public function getActive(
        ?int $categoryId = null,
        string $q = '',
        ?int $limit = null,
        int $offset = 0,
        string $sort = 'new',
        ?string $type = null
    ): array {
        [$where, $params] = $this->filter($categoryId, $q, $type);
        $sql = 'SELECT o.id, o.title, o.description, o.type, o.status, o.created_at, o.user_id,
                       u.name AS author_name, c.name AS category_name
                FROM offers o
                JOIN users u ON u.id = o.user_id
                JOIN categories c ON c.id = o.category_id'
             . $where . ' ORDER BY ' . (self::SORTS[$sort] ?? self::SORTS['new']);
        if ($limit !== null) {
            $sql .= ' LIMIT ? OFFSET ?';
            array_push($params, max(1, $limit), max(0, $offset));
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Сколько активных публикаций подходит под те же условия (для пагинации). */
    public function countActive(?int $categoryId = null, string $q = '', ?string $type = null): int
    {
        [$where, $params] = $this->filter($categoryId, $q, $type);
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM offers o' . $where);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * WHERE-часть: только активные, фильтр по категории и типу,
     * поиск без учёта регистра (в т.ч. кириллица) через SQL-функцию mb_lower().
     * Возвращает [sql, параметры].
     */
    private function filter(?int $categoryId, string $q, ?string $type): array
    {
        $sql = " WHERE o.status = 'active'";
        $params = [];
        if ($categoryId) {
            $sql .= ' AND o.category_id = ?';
            $params[] = $categoryId;
        }
        if ($type !== null && isset(self::TYPES[$type])) {
            $sql .= ' AND o.type = ?';
            $params[] = $type;
        }
        $q = trim($q);
        if ($q !== '') {
            $lower = function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q);
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $lower) . '%';
            $sql .= " AND (mb_lower(o.title) LIKE ? ESCAPE '\\' OR mb_lower(o.description) LIKE ? ESCAPE '\\')";
            array_push($params, $like, $like);
        }
        return [$sql, $params];
    }
}
