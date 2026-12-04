<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): void { header('Location: ' . BASE_URL . $path); exit; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); exit('Invalid form token. Go back and try again.'); }
}
function flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void { if (!user()) redirect('/login.php'); }
function require_role(string ...$roles): void {
    require_login();
    if (!in_array(user()['role'], $roles, true)) { http_response_code(403); exit('Access denied.'); }
}
function dashboard_path(string $role): string { return "/$role/dashboard.php"; }
function customer_id(): ?int {
    $s = db()->prepare('SELECT id FROM customers WHERE user_id=?'); $s->execute([user()['id']]); $r = $s->fetchColumn(); return $r ? (int)$r : null;
}
function mechanic_id(): ?int {
    $s = db()->prepare('SELECT id FROM mechanics WHERE user_id=?'); $s->execute([user()['id']]); $r = $s->fetchColumn(); return $r ? (int)$r : null;
}
function notify(int $userId, string $msg, ?string $link = null): void {
    db()->prepare('INSERT INTO notifications (user_id,message,link) VALUES (?,?,?)')->execute([$userId, $msg, $link]);
}
function notify_role(string $role, string $msg, ?string $link = null): void {
    $s = db()->prepare('SELECT id FROM users WHERE role=? AND is_active=1'); $s->execute([$role]);
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $id) notify((int)$id, $msg, $link);
}
function money($n): string { return CURRENCY . number_format((float)$n, 2); }
function badge(string $s): string {
    $map = ['Pending'=>'grey','Assigned'=>'blue','Diagnosing'=>'amber','In Repair'=>'amber','Completed'=>'green','Delivered'=>'green',
        'Approved'=>'green','Rejected'=>'red','Cancelled'=>'red','Cancel Requested'=>'amber','Paid'=>'green','Unpaid'=>'red',
        'stop_driving'=>'red','book_soon'=>'amber','monitor'=>'green'];
    $label = ['stop_driving'=>'Stop driving','book_soon'=>'Book soon','monitor'=>'Monitor'][$s] ?? $s;
    return '<span class="badge ' . ($map[$s] ?? 'grey') . '">' . e($label) . '</span>';
}
function next_number(string $prefix, string $table, string $col): string {
    $n = (int)db()->query("SELECT COALESCE(MAX(id),0)+1 FROM $table")->fetchColumn();
    return $prefix . date('y') . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
}
function clean(string $v, int $max = 255): string { return mb_substr(trim($v), 0, $max); }
// Validate and store an uploaded image. Returns [relative_path, mime, absolute_path] or throws RuntimeException.
function save_image_upload(array $file): array {
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed. Please try again.');
    if ($file['size'] > MAX_UPLOAD_BYTES) throw new RuntimeException('Image is larger than 5 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || @getimagesize($file['tmp_name']) === false) throw new RuntimeException('Only JPG, PNG or WebP images are allowed.');
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) throw new RuntimeException('Could not save the image.');
    return ['uploads/' . $name, $mime, UPLOAD_DIR . $name];
}