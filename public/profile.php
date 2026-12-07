<?php
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/services.php';

$user = require_login();
$userId = (int)$user['id'];

$stmt = db()->prepare('SELECT id, name, email, bio, skills, created_at FROM users WHERE id = ?');
$stmt->execute([$userId]);
$profile = $stmt->fetch();

if (!$profile) {
    session_destroy();
    redirect('login.php');
}
page_header('Личный кабинет');
?>
<h1>👤 Личный кабинет: <?= e($profile['name']) ?></h1>

<div class="card">
    <p><strong>Email:</strong> <?= e($profile['email']) ?></p>
    <p><strong>Дата регистрации:</strong> <?= e($profile['created_at']) ?></p>

    <h3>О себе</h3>
    <p><?= nl2br(e($profile['bio'])) ?: '<span class="meta">Не заполнено</span>' ?></p>

    <h3>Навыки</h3>
    <p><?= e($profile['skills']) ?: '<span class="meta">Не заполнено</span>' ?></p>

    <p><a href="edit_profile.php" class="btn" style="display:inline-block; padding: 8px 16px; background: var(--primary); color: #fff; text-decoration: none; border-radius: 4px;">✏️ Редактировать профиль</a></p>
</div>

<?php
$myOffers = my_offers($userId);
$incoming = incoming_requests($userId);
$outgoing = outgoing_requests($userId);
?>

<h2>Мои предложения (<?= count($myOffers) ?>)</h2>
<?php if (!$myOffers): ?>
    <p class="meta">У вас пока нет предложений. <a href="offer_form.php">Создать первое</a></p>
<?php endif; ?>
<?php foreach ($myOffers as $o): ?>
  <article class="card">
    <a href="offer.php?id=<?= (int)$o['id'] ?>" style="font-weight: 500; color: var(--primary);"><?= e($o['title']) ?></a>
    <span class="meta"> · <?= e(type_label($o['type'] ?? 'help')) ?> · <?= e($o['category_name']) ?> · <?= e(status_label($o['status'])) ?></span>
    · <a href="offer_form.php?id=<?= (int)$o['id'] ?>" style="color: var(--muted);">изменить</a>
    · <a href="delete_offer.php?id=<?= (int)$o['id'] ?>" style="color: var(--danger-text);">удалить</a>
  </article>
<?php endforeach; ?>

<h2>Входящие заявки (<?= count($incoming) ?>)</h2>
<?php if (!$incoming): ?>
    <p class="meta">Пока никто не оставил заявку на ваши предложения.</p>
<?php endif; ?>
<?php foreach ($incoming as $r): ?>
  <article class="card">
    <p><b><?= e($r['sender_name']) ?></b> → «<a href="offer.php?id=<?= (int)$r['offer_id'] ?>"><?= e($r['offer_title']) ?></a>» · <?= e(status_label($r['status'])) ?></p>
    <p class="meta">Отправлена: <?= e($r['created_at']) ?><?= !empty($r['updated_at']) ? ' · обновлена: ' . e($r['updated_at']) : '' ?></p>
    <p style="background: #f4f6f9; padding: 8px 12px; border-radius: 4px;"><?= nl2br(e($r['message'])) ?></p>
    <?php if ($r['status'] === 'pending'): ?>
      <form method="post" action="request_status.php" class="inline" data-confirm="Изменить статус заявки? После этого его нельзя вернуть в «ожидает».">
        <?= csrf_field() ?>
        <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
        <button name="status" value="accepted" style="background: #1e5c2e;">Принять</button>
        <button name="status" value="rejected" style="background: #8a1c1c;">Отклонить</button>
      </form>
    <?php endif; ?>
  </article>
<?php endforeach; ?>

<h2>Мои заявки (<?= count($outgoing) ?>)</h2>
<?php if (!$outgoing): ?>
    <p class="meta">Вы пока не отправляли заявок. <a href="index.php">Найти предложение</a></p>
<?php endif; ?>
<?php foreach ($outgoing as $r): ?>
  <article class="card">
    <p>«<a href="offer.php?id=<?= (int)$r['offer_id'] ?>"><?= e($r['offer_title']) ?></a>» (автор: <?= e($r['author_name']) ?>) · <?= e(status_label($r['status'])) ?></p>
    <p class="meta">Отправлена: <?= e($r['created_at']) ?><?= !empty($r['updated_at']) ? ' · обновлена: ' . e($r['updated_at']) : '' ?></p>
    <p><?= nl2br(e($r['message'])) ?></p>
    <?php if ($r['status'] === 'pending'): ?>
      <form method="post" action="request_cancel.php" class="inline" data-confirm="Отменить заявку?">
        <?= csrf_field() ?>
        <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
        <button type="submit" style="background: #667;">Отменить заявку</button>
      </form>
    <?php endif; ?>
  </article>
<?php endforeach; ?>

<?php page_footer();
