<?php
// Job card page, shared by admin, the assigned mechanic and the vehicle owner (customers see a limited view).
require_once 'includes/auth.php'; require_once 'includes/ai.php'; require_login();
$pdo = db(); $u = user(); $role = $u['role']; $id = (int)($_GET['id'] ?? 0);
$sql = 'SELECT j.*, v.registration_no, v.make, v.model, v.year, v.engine_type, v.mileage, v.customer_id, cu.name AS customer_name, cu.id AS customer_user, c.phone,
        mu.name AS mechanic_name, mu.id AS mechanic_user FROM job_cards j JOIN vehicles v ON v.id=j.vehicle_id JOIN customers c ON c.id=v.customer_id JOIN users cu ON cu.id=c.user_id
        LEFT JOIN mechanics m ON m.id=j.mechanic_id LEFT JOIN users mu ON mu.id=m.user_id WHERE j.id=?';
$s = $pdo->prepare($sql); $s->execute([$id]); $job = $s->fetch();
if (!$job) { http_response_code(404); exit('Job card not found.'); }
$allowed = $role === 'admin' || ($role === 'mechanic' && (int)$job['mechanic_id'] === (int)mechanic_id()) || ($role === 'customer' && (int)$job['customer_id'] === (int)customer_id());
if (!$allowed) { http_response_code(403); exit('Access denied.'); }
$staff = in_array($role, ['admin', 'mechanic'], true);
$inv = $pdo->prepare('SELECT * FROM invoices WHERE job_card_id=?'); $inv->execute([$id]); $invoice = $inv->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$staff) { http_response_code(403); exit('Access denied.'); }
    csrf_check(); $act = $_POST['action'] ?? ''; $back = '/job.php?id=' . $id;

    if ($act === 'status') {
        $new = $_POST['status'] ?? '';
        $ok = in_array($new, JOB_STATUSES, true) && ($role === 'admin' || in_array($new, ['Diagnosing', 'In Repair', 'Completed'], true));
        if (!$ok) flash('That status change is not allowed.', 'err');
        else {
            $pdo->prepare('UPDATE job_cards SET status=?, completed_at=IF(?="Completed", NOW(), completed_at) WHERE id=?')->execute([$new, $new, $id]);
            if ($new === 'Completed' && $job['appointment_id']) $pdo->prepare("UPDATE appointments SET status='Completed' WHERE id=?")->execute([$job['appointment_id']]);
            notify((int)$job['customer_user'], "Your job {$job['job_no']} is now: $new", '/job.php?id=' . $id);
            if ($new === 'Completed') notify_role('admin', "Job {$job['job_no']} completed. Ready to invoice.", '/admin/invoices.php');
            flash('Status updated.');
        }
    }
    if ($act === 'reassign' && $role === 'admin') {
        $mid = (int)($_POST['mechanic_id'] ?? 0) ?: null;
        $pdo->prepare("UPDATE job_cards SET mechanic_id=?, status=IF(status='Pending' AND ? IS NOT NULL,'Assigned',status) WHERE id=?")->execute([$mid, $mid, $id]);
        if ($mid) { $mu = $pdo->prepare('SELECT user_id FROM mechanics WHERE id=?'); $mu->execute([$mid]); notify((int)$mu->fetchColumn(), "You were assigned job {$job['job_no']}", '/job.php?id=' . $id); }
        flash('Mechanic updated.');
    }
    if ($act === 'diagnose') {
        $symptoms = clean($_POST['symptoms'] ?? '', 1500); $codes = [];
        foreach (preg_split('/[\s,;]+/', strtoupper($_POST['codes'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $c) { if (preg_match('/^[PCBU][0-9A-F]{4}$/', $c)) $codes[] = $c; }
        $codes = array_slice(array_unique($codes), 0, 5);
        if ($symptoms === '' && !$codes) flash('Enter symptoms or at least one valid fault code (example P0301).', 'err');
        else {
            $ai = ai_call('/diagnose', ['vehicle' => ['make' => $job['make'], 'model' => $job['model'], 'year' => $job['year'], 'engine' => $job['engine_type'], 'mileage' => $job['mileage']],
                'complaint' => $job['complaint'], 'symptoms' => $symptoms, 'fault_codes' => $codes]);
            if (isset($ai['error'])) flash($ai['error'], 'err');
            else {
                $pdo->prepare('INSERT INTO diagnostic_sessions (job_card_id,created_by,symptoms,fault_codes,ai_report,references_used) VALUES (?,?,?,?,?,?)')
                    ->execute([$id, $u['id'], $symptoms, implode(',', $codes), json_encode($ai), json_encode($ai['references'] ?? [])]);
                if (in_array($job['status'], ['Pending', 'Assigned'], true)) $pdo->prepare("UPDATE job_cards SET status='Diagnosing' WHERE id=?")->execute([$id]);
                flash('AI diagnostic report saved. Verify the cause with tests before replacing any part.');
            }
        }
    }
    if ($act === 'repair') {
        $fault = clean($_POST['confirmed_fault'] ?? '', 1000); $details = clean($_POST['repair_details'] ?? '', 2000);
        $hours = max(0, (float)($_POST['labour_hours'] ?? 0)); $lab = max(0, (float)($_POST['labour_cost'] ?? 0));
        $pdo->prepare('INSERT INTO repair_records (job_card_id,confirmed_fault,repair_details,labour_hours,labour_cost) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE confirmed_fault=VALUES(confirmed_fault), repair_details=VALUES(repair_details), labour_hours=VALUES(labour_hours), labour_cost=VALUES(labour_cost)')
            ->execute([$id, $fault, $details, $hours, $lab]);
        $stype = clean($_POST['service_type'] ?? '', 100); $next = $_POST['next_due_date'] ?? '';
        if ($stype !== '') $pdo->prepare('INSERT INTO maintenance_records (vehicle_id,service_type,service_date,next_due_date) VALUES (?,?,CURDATE(),?)')->execute([$job['vehicle_id'], $stype, preg_match('/^\d{4}-\d{2}-\d{2}$/', $next) ? $next : null]);
        flash('Repair record saved.');
    }
    if ($act === 'add_part' && !$invoice) {
        $pid = (int)($_POST['part_id'] ?? 0); $qty = (int)($_POST['qty'] ?? 0);
        if ($pid && $qty > 0) {
            try {
                $pdo->beginTransaction();
                $p = $pdo->prepare('SELECT * FROM parts WHERE id=? FOR UPDATE'); $p->execute([$pid]); $part = $p->fetch();
                if (!$part || $part['quantity'] < $qty) throw new RuntimeException('Not enough stock for that part.');
                $pdo->prepare('INSERT INTO job_parts (job_card_id,part_id,quantity,unit_price) VALUES (?,?,?,?)')->execute([$id, $pid, $qty, $part['price']]);
                $pdo->prepare('UPDATE parts SET quantity=quantity-? WHERE id=?')->execute([$qty, $pid]);
                $pdo->prepare('INSERT INTO stock_movements (part_id,quantity,movement_type,note) VALUES (?,?,"OUT",?)')->execute([$pid, $qty, 'Used on ' . $job['job_no']]);
                $pdo->commit();
                if ($part['quantity'] - $qty <= $part['reorder_level']) notify_role('admin', 'Low stock: ' . $part['part_name'] . ' (' . ($part['quantity'] - $qty) . ' left)', '/admin/inventory.php');
                flash('Part added to the job.');
            } catch (RuntimeException $ex) { $pdo->rollBack(); flash($ex->getMessage(), 'err'); }
        }
    }
    if ($act === 'return_part' && !$invoice) {
        $jp = $pdo->prepare('SELECT * FROM job_parts WHERE id=? AND job_card_id=?'); $jp->execute([(int)$_POST['jp'], $id]); $jp = $jp->fetch();
        if ($jp) {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE parts SET quantity=quantity+? WHERE id=?')->execute([$jp['quantity'], $jp['part_id']]);
            $pdo->prepare('INSERT INTO stock_movements (part_id,quantity,movement_type,note) VALUES (?,?,"IN",?)')->execute([$jp['part_id'], $jp['quantity'], 'Removed from ' . $job['job_no']]);
            $pdo->prepare('DELETE FROM job_parts WHERE id=?')->execute([$jp['id']]); $pdo->commit(); flash('Part returned to stock.');
        }
    }
    redirect($back);
}

$complaintImg = null;
if ($job['complaint_id']) { $q = $pdo->prepare('SELECT file_path FROM complaint_images WHERE complaint_id=? LIMIT 1'); $q->execute([$job['complaint_id']]); $complaintImg = $q->fetchColumn(); }
$compRow = null;
if ($job['complaint_id']) { $q = $pdo->prepare('SELECT urgency, ai_json FROM complaints WHERE id=?'); $q->execute([$job['complaint_id']]); $compRow = $q->fetch(); }
$repair = $pdo->prepare('SELECT * FROM repair_records WHERE job_card_id=?'); $repair->execute([$id]); $repair = $repair->fetch();
$parts = $pdo->prepare('SELECT jp.*, p.part_name, p.part_number FROM job_parts jp JOIN parts p ON p.id=jp.part_id WHERE jp.job_card_id=?'); $parts->execute([$id]); $parts = $parts->fetchAll();
$diags = [];
if ($staff) { $d = $pdo->prepare('SELECT d.*, u.name FROM diagnostic_sessions d JOIN users u ON u.id=d.created_by WHERE d.job_card_id=? ORDER BY d.id DESC'); $d->execute([$id]); $diags = $d->fetchAll(); }
$allParts = $staff ? $pdo->query('SELECT * FROM parts WHERE quantity>0 ORDER BY part_name')->fetchAll() : [];
$mechs = $role === 'admin' ? $pdo->query('SELECT m.id, u.name FROM mechanics m JOIN users u ON u.id=m.user_id WHERE u.is_active=1')->fetchAll() : [];
$done = in_array($job['status'], ['Completed', 'Delivered'], true); $idx = array_search($job['status'], JOB_STATUSES, true);

function ai_report_html(array $r): string {
    $h = '<div class="ai-box"><h4>AI diagnostic suggestions <span class="small muted">(' . e(($r['source'] ?? '') === 'rules' ? 'rule-based, AI not used' : 'AI-assisted') . ')</span></h4>';
    foreach (['possible_causes' => 'Possible causes to investigate', 'diagnostic_steps' => 'Recommended diagnostic checks'] as $k => $t) {
        if (!empty($r[$k])) { $h .= '<b>' . e($t) . '</b><ul>'; foreach ($r[$k] as $x) $h .= '<li>' . e($x) . '</li>'; $h .= '</ul>'; }
    }
    if (!empty($r['confidence'])) $h .= '<p><b>Confidence:</b> ' . e($r['confidence']) . '</p>';
    if (!empty($r['safety_warning'])) $h .= '<p><b>Warning:</b> ' . e($r['safety_warning']) . '</p>';
    if (!empty($r['references'])) { $h .= '<p class="small muted"><b>References used:</b> '; foreach ($r['references'] as $x) $h .= e(($x['code'] ?? '') . ' (' . ($x['source'] ?? '') . '); '); $h .= '</p>'; }
    return $h . '<p class="disclaimer">Illustrative output, not a confirmed diagnosis. Verify with tests before replacing parts.</p></div>';
}
$page_title = 'Job ' . $job['job_no']; require 'includes/header.php'; ?>
<div class="stepper"><?php foreach (JOB_STATUSES as $i => $st): ?><span class="step <?= $i < $idx ? 'done' : ($i === $idx ? 'now' : '') ?>"><?= e($st) ?></span><?php endforeach; ?></div>
<div class="grid2">
<div class="card"><h3>Job details</h3>
<p><b>Vehicle:</b> <?= e($job['registration_no'] . ' - ' . $job['make'] . ' ' . $job['model'] . ' ' . $job['year']) ?><br>
<b>Engine / mileage:</b> <?= e($job['engine_type']) ?> / <?= number_format((int)$job['mileage']) ?> km<br>
<b>Customer:</b> <?= e($job['customer_name']) ?> <?= $staff ? '(' . e($job['phone']) . ')' : '' ?><br><b>Mechanic:</b> <?= e($job['mechanic_name'] ?? 'Not assigned yet') ?><br>
<b>Opened:</b> <?= e($job['created_at']) ?></p>
<b>Customer complaint</b><p><?= nl2br(e($job['complaint'])) ?></p>
<?php if ($compRow && $compRow['urgency']): ?><p>AI urgency rating: <?= badge($compRow['urgency']) ?></p><?php endif; ?>
<?php if ($complaintImg): ?><img class="thumb" src="<?= e(BASE_URL . '/' . $complaintImg) ?>" alt="Customer photo"><?php endif; ?>
<?php if ($invoice): ?><p><a class="btn small" href="invoice_print.php?id=<?= $invoice['id'] ?>">View invoice <?= e($invoice['invoice_no']) ?></a></p><?php endif; ?></div>

<?php if ($staff): ?>
<div class="card"><h3>Update job</h3>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="status">
<label>Status<select name="status"><?php foreach (JOB_STATUSES as $st): if ($role !== 'admin' && !in_array($st, ['Diagnosing', 'In Repair', 'Completed'], true)) continue; ?><option <?= $st === $job['status'] ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select></label><button class="btn">Update</button></form>
<?php if ($role === 'admin'): ?><form method="post" class="inline" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="action" value="reassign">
<label>Assign mechanic<select name="mechanic_id"><option value="">- none -</option><?php foreach ($mechs as $m): ?><option value="<?= $m['id'] ?>" <?= (int)$m['id'] === (int)$job['mechanic_id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?></select></label><button class="btn ghost">Assign</button></form><?php endif; ?></div>
<?php endif; ?>
</div>

<?php if ($staff): ?>
<div class="card"><h3>AI diagnosis assistant</h3>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="diagnose">
<div class="inline"><label style="flex:2;min-width:260px">Symptoms found<textarea name="symptoms" placeholder="Rough idle, vibration at 800 rpm, worse when cold..."></textarea></label>
<label style="flex:1;min-width:180px">OBD-II fault codes (comma separated)<input name="codes" placeholder="P0301, P0171"></label></div>
<button class="btn">Generate diagnostic suggestions</button> <span class="small muted">The AI suggests what to check. It does not confirm a faulty part.</span></form>
<?php foreach ($diags as $d): $r = json_decode($d['ai_report'], true) ?: []; ?>
<hr style="border:0;border-top:1px solid var(--line);margin:14px 0"><p class="small muted"><?= e($d['created_at']) ?> by <?= e($d['name']) ?> | Symptoms: <?= e($d['symptoms'] ?: '-') ?> | Codes: <?= e($d['fault_codes'] ?: '-') ?></p><?= ai_report_html($r) ?>
<?php endforeach; ?></div>

<div class="grid2">
<form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="repair"><h3>Confirmed fault and repair</h3>
<label>Confirmed fault (after your tests)<textarea name="confirmed_fault"><?= e($repair['confirmed_fault'] ?? '') ?></textarea></label>
<label>Repair work done<textarea name="repair_details"><?= e($repair['repair_details'] ?? '') ?></textarea></label>
<div class="inline"><label>Labour hours<input type="number" step="0.25" min="0" name="labour_hours" value="<?= e($repair['labour_hours'] ?? 0) ?>"></label><label>Labour cost<input type="number" step="0.01" min="0" name="labour_cost" value="<?= e($repair['labour_cost'] ?? 0) ?>"></label></div>
<div class="inline"><label>Add service record (optional)<input name="service_type" placeholder="Oil change"></label><label>Next due<input type="date" name="next_due_date"></label></div>
<button class="btn">Save repair record</button></form>
<div class="card"><h3>Parts used</h3>
<div class="table-wrap"><table><tr><th>Part</th><th>Qty</th><th>Price</th><th></th></tr>
<?php $ptotal = 0; foreach ($parts as $p): $ptotal += $p['quantity'] * $p['unit_price']; ?><tr><td><?= e($p['part_name']) ?></td><td><?= $p['quantity'] ?></td><td><?= money($p['unit_price']) ?></td>
<td><?php if (!$invoice): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="return_part"><input type="hidden" name="jp" value="<?= $p['id'] ?>"><button class="small red">Remove</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$parts): ?><tr><td colspan="4" class="muted">No parts added.</td></tr><?php endif; ?></table></div>
<p><b>Parts total:</b> <?= money($ptotal) ?></p>
<?php if (!$invoice): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="add_part">
<label>Part<select name="part_id"><?php foreach ($allParts as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['part_name'] . ' (' . $p['quantity'] . ' in stock)') ?></option><?php endforeach; ?></select></label>
<label>Qty<input type="number" name="qty" min="1" value="1" style="width:80px"></label><button class="btn">Add part</button></form><?php else: ?><p class="muted small">An invoice exists, so parts are locked.</p><?php endif; ?></div></div>
<?php else: ?>
<?php if ($done && $repair): ?><div class="card"><h3>Repair summary</h3><p><b>Finding:</b> <?= nl2br(e($repair['confirmed_fault'])) ?></p><p><b>Work done:</b> <?= nl2br(e($repair['repair_details'])) ?></p></div><?php endif; ?>
<?php endif; require 'includes/footer.php';