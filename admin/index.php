<?php
define('APP', 1);
require __DIR__ . '/../includes/config.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
start_session();

$pdo = db();
$err = '';
$hasAdmin = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;

if (!empty($_SESSION['admin'])) {                                   // 30 minute idle timeout
    if (time() - (int)($_SESSION['last'] ?? 0) > 1800) { $_SESSION = []; session_destroy(); start_session(); }
    else $_SESSION['last'] = time();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? '')) { http_response_code(403); exit('Bad request.'); }
    $a = $_POST['a'] ?? '';
    $user = trim((string)($_POST['user'] ?? ''));
    $pass = (string)($_POST['pass'] ?? '');

    if ($a === 'setup' && !$hasAdmin) {
        if (!hash_equals(SETUP_KEY, (string)($_POST['key'] ?? ''))) $err = 'Wrong setup key.';
        elseif (!preg_match('/^[A-Za-z0-9_]{3,40}$/', $user) || strlen($pass) < 12) $err = 'Username: 3 to 40 letters, numbers or _. Password: at least 12 characters.';
        else {
            $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
            $hasAdmin = true; $err = 'Admin created. Log in now.';
        }
    } elseif ($a === 'login' && $hasAdmin) {
        if (too_many('login', 5, 15)) $err = 'Too many attempts. Try again in 15 minutes.';
        else {
            $s = $pdo->prepare('SELECT id, password_hash FROM admins WHERE username = ?');
            $s->execute([$user]);
            $row = $s->fetch();
            if ($row && password_verify($pass, $row['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin'] = (int)$row['id'];
                $_SESSION['last'] = time();
                header('Location: ./'); exit;
            }
            log_attempt('login');
            $err = 'Wrong username or password.';
        }
    } elseif (!empty($_SESSION['admin'])) {
        $id = (int)($_POST['id'] ?? 0);
        if ($a === 'logout') { $_SESSION = []; session_destroy(); }
        elseif ($a === 'read') $pdo->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$id]);
        elseif ($a === 'del')  $pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
        header('Location: ./'); exit;
    }
}

$tok = csrf_token();
$msgs = !empty($_SESSION['admin']) ? $pdo->query('SELECT id, name, email, message, is_read, created_at FROM messages ORDER BY id DESC LIMIT 200')->fetchAll() : [];
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Admin</title>
<style>
body{margin:0;background:#041524;color:#E8F8F7;font:16px/1.6 system-ui,sans-serif}
main{max-width:760px;margin:0 auto;padding:2rem 1.25rem}
h1{font-size:1.6rem;margin:0 0 1rem}
form.box{display:grid;gap:.8rem;max-width:380px}
input{padding:.65rem .8rem;border-radius:8px;border:1px solid #123C5C;background:#072136;color:inherit;font:inherit}
button{padding:.55rem 1rem;border-radius:8px;border:0;background:#16BD8A;color:#031A26;font-weight:700;cursor:pointer}
button.alt{background:#123C5C;color:#E8F8F7}
.err{color:#2CA8DE}.card{background:#072136;border:1px solid #123C5C;border-radius:12px;padding:1rem 1.2rem;margin:1rem 0}
.card.new{border-color:#2CA8DE}.meta{color:#8FB6CA;font-size:.85rem}.card p{white-space:pre-wrap;overflow-wrap:anywhere}
.row{display:flex;gap:.5rem;flex-wrap:wrap;justify-content:space-between;align-items:center}
</style></head><body><main>
<?php if ($err): ?><p class="err"><?= e($err) ?></p><?php endif; ?>

<?php if (!$hasAdmin): ?>
<h1>Create admin login</h1>
<form class="box" method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="a" value="setup">
<input name="key" type="password" placeholder="Setup key (from config.php)" required>
<input name="user" placeholder="Username" autocomplete="username" required>
<input name="pass" type="password" placeholder="Password (12+ characters)" autocomplete="new-password" required>
<button>Create admin</button></form>

<?php elseif (empty($_SESSION['admin'])): ?>
<h1>Admin login</h1>
<form class="box" method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="a" value="login">
<input name="user" placeholder="Username" autocomplete="username" required>
<input name="pass" type="password" placeholder="Password" autocomplete="current-password" required>
<button>Log in</button></form>

<?php else: ?>
<div class="row"><h1>Messages (<?= count($msgs) ?>)</h1>
<form method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="a" value="logout"><button class="alt">Log out</button></form></div>
<?php if (!$msgs): ?><p class="meta">No messages yet.</p><?php endif; ?>
<?php foreach ($msgs as $m): ?>
<div class="card <?= $m['is_read'] ? '' : 'new' ?>">
<div class="row"><strong><?= e($m['name']) ?></strong><span class="meta"><?= e($m['created_at']) ?></span></div>
<div class="meta"><a style="color:#2CA8DE" href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></div>
<p><?= e($m['message']) ?></p>
<form method="post" class="row" style="justify-content:flex-start"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
<?php if (!$m['is_read']): ?><button name="a" value="read" class="alt">Mark as read</button><?php endif; ?>
<button name="a" value="del">Delete</button></form></div>
<?php endforeach; ?>
<?php endif; ?>
</main></body></html>