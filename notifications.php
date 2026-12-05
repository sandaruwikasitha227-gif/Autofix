<?php
require_once 'includes/auth.php'; require_login();
db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([user()['id']]);
$s = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 50'); $s->execute([user()['id']]); $rows = $s->fetchAll();
$page_title = 'Notifications'; require 'includes/header.php'; ?>
<div class="card"><?php if (!$rows): ?><p class="muted">No notifications yet.</p><?php endif; ?>
<ul class="list"><?php foreach ($rows as $n): ?>
<li><?php if ($n['link']): ?><a href="<?= e(BASE_URL . $n['link']) ?>"><?= e($n['message']) ?></a><?php else: echo e($n['message']); endif; ?> <span class="muted small"><?= e($n['created_at']) ?></span></li>
<?php endforeach; ?></ul></div>
<?php require 'includes/footer.php';