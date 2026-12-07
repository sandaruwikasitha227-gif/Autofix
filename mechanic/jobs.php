<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('mechanic');
$pdo = db(); $status = $_GET['status'] ?? '';
$sql = 'SELECT j.*, v.registration_no, v.make, v.model, u.name AS customer FROM job_cards j JOIN vehicles v ON v.id=j.vehicle_id JOIN customers c ON c.id=v.customer_id JOIN users u ON u.id=c.user_id WHERE j.mechanic_id=?';
$args = [mechanic_id()];
if (in_array($status, JOB_STATUSES, true)) { $sql .= ' AND j.status=?'; $args[] = $status; }
$stmt = $pdo->prepare($sql . ' ORDER BY j.id DESC'); $stmt->execute($args); $rows = $stmt->fetchAll();
$page_title = 'My jobs'; require __DIR__ . '/../includes/header.php'; ?>
<p><a class="btn small <?= $status === '' ? '' : 'ghost' ?>" href="jobs.php">All</a><?php foreach (JOB_STATUSES as $s): ?> <a class="btn small <?= $status === $s ? '' : 'ghost' ?>" href="?status=<?= urlencode($s) ?>"><?= e($s) ?></a><?php endforeach; ?></p>
<div class="card"><div class="table-wrap"><table><tr><th>Job</th><th>Vehicle</th><th>Customer</th><th>Complaint</th><th>Status</th><th>Opened</th></tr>
<?php foreach ($rows as $j): ?><tr><td><a href="../job.php?id=<?= $j['id'] ?>"><?= e($j['job_no']) ?></a></td><td><?= e($j['registration_no'] . ' ' . $j['make'] . ' ' . $j['model']) ?></td><td><?= e($j['customer']) ?></td>
<td><?= e(mb_strimwidth($j['complaint'] ?? '', 0, 90, '...')) ?></td><td><?= badge($j['status']) ?></td><td><?= e(substr($j['created_at'], 0, 10)) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="muted">No jobs found.</td></tr><?php endif; ?></table></div></div>
<?php require __DIR__ . '/../includes/footer.php';