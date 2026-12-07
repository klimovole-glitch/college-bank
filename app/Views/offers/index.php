<?php
/**
 * View: каталог предложений. Только HTML и вывод переменных.
 * Ожидает от контроллера: $offers, $categories, $types, $cat, $q, $type, $sort, $pg, $pageUrl.
 * Весь пользовательский текст выводится через e() (htmlspecialchars, ENT_QUOTES, UTF-8).
 */
?>
<h1>Каталог предложений</h1>
<form method="get" class="filter">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Ключевое слово...">
  <select name="category">
    <option value="0">Все категории</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="type">
    <option value="">Все типы</option>
    <?php foreach ($types as $key => $label): ?>
      <option value="<?= e($key) ?>" <?= $type === $key ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="sort">
    <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Сначала новые</option>
    <option value="old" <?= $sort === 'old' ? 'selected' : '' ?>>Сначала старые</option>
    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>По названию</option>
  </select>
  <button>🔍 Найти</button>
</form>

<?php if (!$offers): ?>
  <div class="empty-state">
    <h3>Ничего не найдено</h3>
    <p>Попробуйте изменить запрос или выбрать другую категорию.</p>
    <a href="index.php">Сбросить фильтры</a>
  </div>
<?php else: ?>
  <p class="meta">Найдено: <?= (int)$pg['total'] ?> · страница <?= (int)$pg['page'] ?> из <?= (int)$pg['pages'] ?></p>
<?php endif; ?>

<?php foreach ($offers as $o): ?>
  <article class="card">
    <h2><a href="offer.php?id=<?= (int)$o['id'] ?>" style="color: var(--primary); text-decoration: none;"><?= e($o['title']) ?></a></h2>
    <p class="meta"><?= e($types[$o['type'] ?? 'help'] ?? '') ?> · 📁 <?= e($o['category_name']) ?> · 👤 автор: <?= e($o['author_name']) ?></p>
    <p><?= e(excerpt($o['description'], 160, '…')) ?></p>
  </article>
<?php endforeach; ?>

<?php if ($pg['pages'] > 1): ?>
  <nav class="pager">
    <?php if ($pg['page'] > 1): ?><a href="<?= e($pageUrl($pg['page'] - 1)) ?>">← Назад</a><?php else: ?><span class="off">← Назад</span><?php endif; ?>
    <span class="cur"><?= (int)$pg['page'] ?> / <?= (int)$pg['pages'] ?></span>
    <?php if ($pg['page'] < $pg['pages']): ?><a href="<?= e($pageUrl($pg['page'] + 1)) ?>">Вперёд →</a><?php else: ?><span class="off">Вперёд →</span><?php endif; ?>
  </nav>
<?php endif; ?>
