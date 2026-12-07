# Колледж.Банк

Учебное веб-приложение: платформа обмена навыками и взаимопомощи студентов
(специальность 09.02.07). Каталог переведён на архитектуру MVC (ПЗ №10).

## Стек
PHP 8.1+ (используется тип `never`), SQLite через PDO, HTML/CSS, JavaScript, сессии. Фреймворков нет.

## Запуск
```
php -S localhost:8000 -t public
```
Откройте http://localhost:8000/. Document root — каталог `public/`, поэтому `data/`, `app/`,
`config/` и `inc/` по HTTP недоступны. База `data/college_bank.sqlite` создаётся из `schema.sql`
при первом обращении.

## Структура
```
project/
├── app/
│   ├── Controllers/OfferController.php   # index(): параметры запроса → модели → представление
│   ├── Models/OfferModel.php             # getActive(), countActive(): весь SQL каталога
│   ├── Models/CategoryModel.php          # all(): справочник категорий
│   └── Views/offers/index.php            # только HTML и вывод переменных
├── config/database.php                   # getPdo(): единственное подключение к SQLite
├── inc/                                  # общие функции (сессии, CSRF, валидация, заявки)
├── public/                               # точка входа и страницы, assets/
│   ├── index.php                         # каталог (MVC)
│   └── offer.php, profile.php, ...       # остальные страницы (пока без MVC)
├── data/                                 # база и журнал ошибок
├── tests/pz9.php, tests/pz10.php
└── schema.sql
```

## Тесты
```
php tests/pz9.php
php tests/pz10.php
```
Скрипты работают на базе в памяти и не трогают рабочую БД. `pz10.php` проверяет в том числе
разделение слоёв: нет SQL во View, нет HTML в Model, `new PDO` только в `config/database.php`.

## Безопасность
Пароли — `password_hash`, SQL — prepared statements, вывод — `htmlspecialchars` через `e()`,
формы — CSRF-токен, права — проверка владельца в PHP и в `WHERE`.
Если сервер не позволяет задать `public/` как document root, закройте `data/`, `inc/`, `app/`
и `config/` файлами `.htaccess` (они уже лежат в каталогах; работают на Apache).
