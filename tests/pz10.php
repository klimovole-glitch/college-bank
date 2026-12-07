<?php
/**
 * Автоматические проверки ПЗ №10 (рефакторинг каталога в MVC).
 * Запуск: php tests/pz10.php
 * Работает на базе SQLite в памяти — рабочая БД не затрагивается.
 */
define('DB_PATH', ':memory:');
$root = dirname(__DIR__);
require_once $root . '/config/database.php';
require_once $root . '/app/Models/OfferModel.php';
require_once $root . '/app/Models/CategoryModel.php';
require_once $root . '/inc/services.php';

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

function code_of(string $path): string
{
    return (string)file_get_contents($path);
}

echo "Группа 1. Структура и разделение слоёв\n";
foreach ([
    'config/database.php', 'app/Models/OfferModel.php', 'app/Controllers/OfferController.php',
    'app/Views/offers/index.php', 'public/index.php',
] as $rel) {
    check("файл $rel существует", is_file("$root/$rel"));
}
$view = code_of("$root/app/Views/offers/index.php");
$model = code_of("$root/app/Models/OfferModel.php") . code_of("$root/app/Models/CategoryModel.php");
$ctrl = code_of("$root/app/Controllers/OfferController.php");
check('во View нет SQL', !preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b[\s\S]*\b(FROM|INTO|SET)\b/', $view));
check('во View нет работы с PDO', !preg_match('/PDO|->prepare\(|->query\(|->execute\(/', $view));
check('в Model нет HTML-тегов', !preg_match('/<\/?[a-zA-Z][a-zA-Z0-9]*[\s>\/]/', $model));
check('в Model нет echo и вывода', !preg_match('/\becho\b|\bprint\b|htmlspecialchars/', $model));
check('в Model нет $_GET, $_POST, $_SESSION', !preg_match('/\$_(GET|POST|SESSION|REQUEST|COOKIE)/', $model));
check('в Controller нет SQL и PDO-запросов', !preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b[\s\S]*\b(FROM|INTO|SET)\b|->prepare\(|->query\(/', $ctrl));
check('new PDO только в config/database.php', substr_count(
    code_of("$root/config/database.php") . code_of("$root/inc/db.php") . $model . $ctrl . $view . code_of("$root/public/index.php"), 'new PDO(') === 1);

echo "Группа 2. Подключение к БД\n";
check('getPdo() возвращает один и тот же объект', getPdo() === getPdo());
check('db() возвращает то же подключение', db() === getPdo());
check('режим ошибок — исключения', getPdo()->getAttribute(PDO::ATTR_ERRMODE) === PDO::ERRMODE_EXCEPTION);
check('внешние ключи включены', (int)getPdo()->query('PRAGMA foreign_keys')->fetchColumn() === 1);

echo "Группа 3. OfferModel и CategoryModel\n";
$a = register_user('Анна', 'anna@college.ru', 'secret1')['id'];
$b = register_user('Борис', 'boris@college.ru', 'secret2')['id'];
$d = fn(array $x = []) => $x + ['title' => 'Помощь по SQL', 'description' => 'Помогу разобраться с запросами', 'category_id' => 1, 'type' => 'help'];
$o1 = create_offer($a, $d(['type' => 'skill']))['id'];
$o2 = create_offer($a, $d(['title' => 'Нужна помощь по C++', 'category_id' => 6, 'type' => 'request']))['id'];
$o3 = create_offer($b, $d(['title' => 'Английский язык', 'category_id' => 4, 'type' => 'skill']))['id'];
$o4 = create_offer($b, $d(['title' => 'Закрытое предложение']))['id'];
update_offer($b, $o4, $d(['title' => 'Закрытое предложение', 'status' => 'closed']));

$model = new OfferModel(getPdo());
$all = $model->getActive();
check('getActive() без аргументов: только активные (3 из 4)', count($all) === 3);
check('новые сверху по умолчанию', $all[0]['id'] === $o3 || (int)$all[0]['id'] === (int)$o3);
check('в строке есть автор, категория и тип', isset($all[0]['author_name'], $all[0]['category_name'], $all[0]['type']));
check('закрытая публикация не попадает в каталог', !in_array($o4, array_map('intval', array_column($all, 'id')), true));
check('фильтр по категории', count($model->getActive(4)) === 1);
check('фильтр по типу skill', count($model->getActive(null, '', null, 0, 'new', 'skill')) === 2);
check('неизвестный тип игнорируется', count($model->getActive(null, '', null, 0, 'new', 'zzz')) === 3);
check('поиск без учёта регистра (кириллица)', count($model->getActive(null, 'ПОМОЩЬ')) === 2);
check('SQL-инъекция в поиске безопасна', count($model->getActive(null, "' OR 1=1 --")) === 0);
check('сортировка old: старые сверху', (int)$model->getActive(null, '', null, 0, 'old')[0]['id'] === (int)$o1);
check('сортировка по названию', $model->getActive(null, '', null, 0, 'title')[0]['title'] === 'Английский язык');
check('неизвестная сортировка заменяется на new', $model->getActive(null, '', 10, 0, 'id;DROP TABLE offers') === $all);
check('LIMIT и OFFSET', count($model->getActive(null, '', 2, 0)) === 2 && count($model->getActive(null, '', 2, 2)) === 1);
check('countActive совпадает с getActive', $model->countActive() === count($all) && $model->countActive(null, '', 'skill') === 2);
check('функции services.php возвращают то же, что модель', search_offers() === $all && count_offers() === 3);
$cats = (new CategoryModel(getPdo()))->all();
$names = array_column($cats, 'name');
$sorted = $names;
sort($sorted, SORT_STRING);
check('CategoryModel::all(): 6 категорий по алфавиту', count($cats) === 6 && $names === $sorted);
check('categories() из services.php совпадает с моделью', categories() === $cats);

echo "\nИтого: $passed из " . ($passed + $failed) . "\n";
exit($failed === 0 ? 0 : 1);
