<?php
// Консольные автотесты по критериям готовности MVP. Запуск: php tests/run.php
define('DB_PATH', ':memory:');
require_once __DIR__ . '/../inc/services.php';

$total = 0;
$failed = 0;
function check(string $name, bool $cond): void
{
    global $total, $failed;
    $total++;
    if (!$cond) {
        $failed++;
    }
    echo ($cond ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
}

echo "== 1. Регистрация ==\n";
$a = register_user('Анна', 'anna@college.ru', 'secret1');
check('Успешная регистрация', $a['id'] > 0 && !$a['errors']);
check('Дубликат email отклонён', (bool)register_user('Другая', 'ANNA@college.ru', 'secret2')['errors']);
check('Пустые поля отклонены', count(register_user('', '', '')['errors']) === 3);
check('Некорректный email отклонён', (bool)register_user('Пётр', 'not-email', 'secret1')['errors']);
$b = register_user('Борис', 'boris@college.ru', 'secret2');

echo "== 2. Авторизация ==\n";
check('Верный пароль — вход', authenticate('anna@college.ru', 'secret1') !== null);
check('Неверный пароль — отказ', authenticate('anna@college.ru', 'wrong') === null);
check('Несуществующий email — отказ', authenticate('x@x.ru', 'secret1') === null);

echo "== 3. Безопасность хранения паролей ==\n";
$hash = db()->query("SELECT password_hash FROM users WHERE email='anna@college.ru'")->fetchColumn();
check('Пароль хранится в виде хеша', $hash !== 'secret1' && str_starts_with($hash, '$'));

echo "== 4. Публикация предложений ==\n";
$o = create_offer($a['id'], ['title' => 'Помощь по SQL', 'description' => 'Объясню JOIN и GROUP BY на примерах', 'category_id' => 3]);
check('Предложение создано', $o['id'] > 0);
check('Невалидное предложение отклонено', (bool)create_offer($a['id'], ['title' => 'A', 'description' => 'x', 'category_id' => 999])['errors']);
$o2 = create_offer($a['id'], ['title' => 'Основы Python', 'description' => 'Научу писать скрипты с нуля', 'category_id' => 1]);
check('Предложение видно в каталоге', count(search_offers()) === 2);
check('Редактирование владельцем', update_offer($a['id'], $o['id'], ['title' => 'Помощь по SQL Server', 'description' => 'Объясню JOIN и GROUP BY на примерах', 'category_id' => 3, 'status' => 'active'])['ok']);
check('Редактирование чужого предложения запрещено', !update_offer($b['id'], $o['id'], ['title' => 'Взлом', 'description' => 'Чужое предложение', 'category_id' => 3])['ok']);

echo "== 5. Поиск и фильтр ==\n";
check('Фильтр по категории', count(search_offers(3)) === 1);
check('Поиск по ключевому слову', count(search_offers(null, 'python')) === 1 || count(search_offers(null, 'Python')) === 1);
check('Пустой результат поиска', count(search_offers(null, 'несуществующее')) === 0);

echo "== 6. Заявки ==\n";
$r = create_request($b['id'], $o['id'], 'Нужна помощь с запросами');
check('Заявка отправлена', $r['id'] > 0);
check('Повторная заявка отклонена', (bool)create_request($b['id'], $o['id'], 'Ещё раз')['errors']);
check('Заявка на своё предложение отклонена', (bool)create_request($a['id'], $o['id'], 'Сам себе')['errors']);
check('Автор видит входящую заявку', count(incoming_requests($a['id'])) === 1);
check('Не автор не может сменить статус', !set_request_status($b['id'], $r['id'], 'accepted'));
check('Автор принимает заявку', set_request_status($a['id'], $r['id'], 'accepted'));
check('Статус сохранён', outgoing_requests($b['id'])[0]['status'] === 'accepted');
check('Повторная смена статуса запрещена', !set_request_status($a['id'], $r['id'], 'rejected'));
check('Недопустимый статус отклонён', !set_request_status($a['id'], $r['id'], 'hacked'));

echo "== 7. Защита от SQL-инъекций ==\n";
check("Инъекция в поиске не ломает запрос", is_array(search_offers(null, "' OR 1=1 --")) && count(search_offers(null, "' OR 1=1 --")) === 0);
check("Инъекция в логине не даёт входа", authenticate("' OR '1'='1", "' OR '1'='1") === null);

echo "== 8. CRUD публикаций: Update и Delete (ПЗ №5) ==\n";
require_once __DIR__ . '/../inc/helpers.php';
check('updated_at заполняется при редактировании', get_offer($o['id'])['updated_at'] !== null);
check('updated_at пуст у неизменённой записи', get_offer($o2['id'])['updated_at'] === null);
check('XSS в заголовке экранируется при выводе', strpos(e('<script>alert(1)</script>'), '<script>') === false);
check('Чужой пользователь не может удалить запись', !delete_offer($b['id'], $o2['id']));
check('Запись после попытки удаления осталась', get_offer($o2['id']) !== null);
check('Удаление несуществующей записи — false', !delete_offer($a['id'], 9999));
check('Автор удаляет свою запись', delete_offer($a['id'], $o2['id']));
check('Удалённая запись не найдена', get_offer($o2['id']) === null);
check('Удалённая запись пропала из каталога', count(search_offers()) === 1);
check('Повторное удаление — false', !delete_offer($a['id'], $o2['id']));
check('Автор удаляет запись с заявкой', delete_offer($a['id'], $o['id']));
check('Заявки удалённого предложения удалены каскадно', (int)db()->query('SELECT COUNT(*) FROM requests')->fetchColumn() === 0);
check('Каталог пуст после удаления всех записей', count(search_offers()) === 0);

echo PHP_EOL . "Итого: " . ($total - $failed) . " из $total пройдено" . PHP_EOL;
exit($failed ? 1 : 0);
