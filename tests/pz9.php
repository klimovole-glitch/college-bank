<?php
/**
 * Автоматические проверки ПЗ №9 (итоговый проект «Колледж.Банк»).
 * Запуск: php tests/pz9.php
 * Работает на базе SQLite в памяти — рабочая БД не затрагивается.
 */
define('DB_PATH', ':memory:');
require_once __DIR__ . '/../inc/services.php';

$passed = 0;
$failed = 0;

function check(string $name, bool $ok): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "  [ OK ] $name\n";
    } else {
        $failed++;
        echo "  [FAIL] $name\n";
    }
}

function offer_data(array $extra = []): array
{
    return $extra + [
        'title' => 'Помощь по SQL',
        'description' => 'Помогу разобраться с запросами и индексами',
        'category_id' => 1,
    ];
}

echo "Группа 1. Пользователи и вход\n";
$a = register_user('Анна', 'anna@college.ru', 'secret1');
$b = register_user('Борис', 'boris@college.ru', 'secret2');
check('регистрация двух пользователей', !$a['errors'] && !$b['errors'] && $a['id'] !== $b['id']);
$dup = register_user('Анна 2', 'ANNA@college.ru', 'secret1');
check('дубликат email в другом регистре отклонён', count($dup['errors']) > 0);
$short = register_user('Я', 'ya@college.ru', 'secret1');
check('имя из 1 буквы отклонено (длина в символах)', count($short['errors']) > 0);
check('длина кириллицы считается в символах', text_len('Привет') === 6);
check('пароль хранится как хеш', password_verify('secret1', db()->query('SELECT password_hash FROM users WHERE id = ' . (int)$a['id'])->fetchColumn()));

echo "Группа 2. Публикации и типы (поле type)\n";
$o1 = create_offer($a['id'], offer_data(['type' => 'skill']));
check('создание публикации с типом skill', !$o1['errors'] && get_offer($o1['id'])['type'] === 'skill');
$o2 = create_offer($a['id'], offer_data(['title' => 'Нужна помощь по C++']));
check('тип по умолчанию — help', !$o2['errors'] && get_offer($o2['id'])['type'] === 'help');
$bad = create_offer($a['id'], offer_data(['type' => 'hack']));
check('неизвестный тип отклонён', count($bad['errors']) > 0 && $bad['id'] === null);
$noTitle = create_offer($a['id'], offer_data(['title' => 'ab']));
check('заголовок из 2 символов отклонён', count($noTitle['errors']) > 0);
$upd = update_offer($a['id'], $o1['id'], offer_data(['title' => 'Новое название']));
check('правка без type сохраняет прежний тип', $upd['ok'] && get_offer($o1['id'])['type'] === 'skill');
$upd = update_offer($a['id'], $o1['id'], offer_data(['type' => 'request']));
check('смена типа на request', $upd['ok'] && get_offer($o1['id'])['type'] === 'request');
$upd = update_offer($a['id'], $o1['id'], offer_data(['type' => 'zzz']));
check('правка с неизвестным типом отклонена', !$upd['ok']);
$upd = update_offer($b['id'], $o1['id'], offer_data());
check('чужую публикацию править нельзя', !$upd['ok']);
check('чужую публикацию удалить нельзя', delete_offer($b['id'], $o1['id']) === false && get_offer($o1['id']) !== null);
check('подписи типов', type_label('skill') === OFFER_TYPES['skill'] && type_label('xyz') === 'xyz');

echo "Группа 3. Каталог: фильтр по типу, поиск, страницы\n";
create_offer($b['id'], offer_data(['title' => 'Английский для начинающих', 'type' => 'skill', 'category_id' => 4]));
create_offer($b['id'], offer_data(['title' => 'Дизайн логотипа', 'type' => 'skill', 'category_id' => 5]));
$total = count_offers();
check('всего активных публикаций: 4', $total === 4);
check('фильтр type=skill', count_offers(null, '', 'skill') === 2);
check('фильтр type=help', count_offers(null, '', 'help') === 1);
check('неизвестный type в фильтре игнорируется', count_offers(null, '', 'zzz') === $total);
check('type + category', count_offers(4, '', 'skill') === 1);
check('search_offers возвращает поле type', isset(search_offers()[0]['type']));
check('поиск без учёта регистра (кириллица)', count_offers(null, 'ПОМОЩЬ') === count_offers(null, 'помощь') && count_offers(null, 'помощь') === 2);
check('SQL-инъекция в поиске не ломает запрос', count_offers(null, "' OR 1=1 --") === 0);
check('сортировка вне белого списка заменяется на new', count(search_offers(null, '', 10, 0, 'id;DROP TABLE offers')) === 4);
$p = paginate(25, 999);
check('пагинация: страница 999 → последняя (3)', $p['page'] === 3 && $p['offset'] === 20);
check('пагинация: страница -5 → первая', paginate(25, -5)['page'] === 1);

echo "Группа 4. Заявки\n";
$r1 = create_request($b['id'], $o2['id'], 'Готов помочь, напишите мне');
check('заявка отправлена', !$r1['errors'] && get_request($r1['id'])['status'] === 'pending');
check('получатель берётся из БД (автор предложения)', (int)get_request($r1['id'])['receiver_id'] === (int)$a['id']);
$own = create_request($a['id'], $o2['id'], 'Заявка на своё предложение');
check('заявка на своё предложение отклонена', count($own['errors']) > 0);
$again = create_request($b['id'], $o2['id'], 'Повторная заявка');
check('повторная заявка отклонена', count($again['errors']) > 0);
check('отправитель не может принять заявку', set_request_status($b['id'], $r1['id'], 'accepted') === false);
check('неверный статус отклонён', set_request_status($a['id'], $r1['id'], 'hacked') === false);
check('получатель принимает заявку', set_request_status($a['id'], $r1['id'], 'accepted') === true);
check('обработанную заявку нельзя отменить', cancel_request($b['id'], $r1['id']) === false);
$o3 = create_offer($a['id'], offer_data(['title' => 'Математика для 1 курса']));
$r2 = create_request($b['id'], $o3['id'], 'Нужна помощь с пределами');
check('отправитель отменяет свою заявку (pending → cancelled)', cancel_request($b['id'], $r2['id']) === true && get_request($r2['id'])['status'] === 'cancelled');
check('входящие и исходящие заявки', count(incoming_requests($a['id'])) === 2 && count(outgoing_requests($b['id'])) === 2);
check('удаление публикации удаляет её заявки', delete_offer($a['id'], $o2['id']) && get_request($r1['id']) === null);

echo "Группа 5. Профиль и индексы\n";
check('профиль: имя 1 символ — ошибка', !update_profile($a['id'], 'А', '', '')['ok']);
check('профиль: bio 501 символ — ошибка', !update_profile($a['id'], 'Анна', str_repeat('я', 501), '')['ok']);
check('профиль сохраняется', update_profile($a['id'], 'Анна К.', 'Люблю SQL', 'PHP, SQL')['ok'] && get_profile($a['id'])['skills'] === 'PHP, SQL');
$idx = array_column(db()->query("PRAGMA index_list('offers')")->fetchAll(), 'name');
check('индексы offers созданы', in_array('idx_offers_status', $idx, true) && in_array('idx_offers_category', $idx, true) && in_array('idx_offers_user', $idx, true));

echo "\nИтого: $passed из " . ($passed + $failed) . "\n";
exit($failed === 0 ? 0 : 1);
