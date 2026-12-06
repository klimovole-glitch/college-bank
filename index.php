<?php
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/services.php';
$cat = (int)($_GET['category'] ?? 0);
$q = (string)($_GET['q'] ?? '');
$offers = search_offers($cat ?: null, $q);
page_header('Каталог');
?>
<h1>Каталог предложений</h1>
<form method="get" class="filter">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Ключевое слово...">
  <select name="category">
    <option value="0">Все категории</option>
    <?php foreach (categories() as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <button>🔍 Найти</button>
</form>

<?php if (!$offers): ?>
  <div class="empty-state">
    <h3>Ничего не найдено </h3>
    <p>Попробуйте изменить запрос или выбрать другую категорию.</p>
    <a href="index.php">Сбросить фильтры</a>
  </div>
<?php endif; ?>

<?php foreach ($offers as $o): ?>
  <article class="card">
    <h2><a href="offer.php?id=<?= (int)$o['id'] ?>" style="color: var(--primary); text-decoration: none;"><?= e($o['title']) ?></a></h2>
    <p class="meta">📁 <?= e($o['category_name']) ?> · 👤 автор: <?= e($o['author_name']) ?></p>
    <p><?= e(mb_strimwidth($o['description'], 0, 160, '…')) ?></p>
  </article>
<?php endforeach; ?>
<?php page_footer();