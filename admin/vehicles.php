<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('admin');
$search = trim($_GET['q'] ?? '');
$sql = 'SELECT v.*, u.name AS owner, c.phone FROM vehicles v JOIN customers c ON c.id=v.customer_id JOIN users u ON u.id=c.user_id';
$args = [];
if ($search !== '') { $sql .= ' WHERE v.registration_no LIKE ? OR v.make LIKE ? OR v.model LIKE ? OR u.name LIKE ?'; $args = array_fill(0, 4, "%$search%"); }
$s = db()->prepare($sql . ' ORDER BY v.id DESC LIMIT 200'); $s->execute($args); $rows = $s->fetchAll();
$page_title = 'Vehicles'; require __DIR__ . '/../includes/header.php'; ?>
<form class="card inline" method="get"><label style="flex:1;min-width:220px">Search by registration, make, model or owner<input name="q" value="<?= e($search) ?>"></label><button class="btn">Search</button></form>
<div class="card"><div class="table-wrap"><table><tr><th>Reg. no</th><th>Vehicle</th><th>Engine</th><th>Mileage</th><th>Owner</th><th>Phone</th></tr>
<?php foreach ($rows as $v): ?><tr><td><?= e($v['registration_no']) ?></td><td><?= e($v['make'] . ' ' . $v['model'] . ' ' . $v['year']) ?></td><td><?= e($v['engine_type']) ?></td><td><?= number_format((int)$v['mileage']) ?> km</td><td><?= e($v['owner']) ?></td><td><?= e($v['phone']) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="muted">No vehicles found.</td></tr><?php endif; ?></table></div></div>
<?php require __DIR__ . '/../includes/footer.php';