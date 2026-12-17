<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$config = is_file("$root/config.php") ? require "$root/config.php" : [];
$password = (string)($config['password'] ?? '');
if (strlen($password) < 8) {
    http_response_code(500);
    exit('Kurulum: config.example.php dosyasını config.php olarak kopyalayın ve en az 8 karakterlik bir parola yazın.');
}

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function go(string $to = './'): never { header("Location: $to"); exit; }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit('Oturum doğrulanamadı. Sayfayı yenileyip tekrar deneyin.');
}

$error = '';
if ($action === 'login') {
    if (hash_equals($password, (string)($_POST['password'] ?? ''))) {
        session_regenerate_id(true);
        $_SESSION['auth'] = true;
        go();
    }
    sleep(2);
    $error = 'Parola yanlış.';
}
$auth = !empty($_SESSION['auth']);
$notes = [];
$note = ['id' => 0, 'title' => '', 'body' => ''];
$q = trim((string)($_GET['q'] ?? ''));

if ($auth) {
    if ($action === 'logout') { $_SESSION = []; session_destroy(); go(); }

    $db = new PDO("sqlite:$root/data/notes.sqlite", null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('CREATE TABLE IF NOT EXISTS notes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        body TEXT NOT NULL,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');

    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'save') {
        $title = trim((string)($_POST['title'] ?? '')) ?: 'Başlıksız not';
        $body = (string)($_POST['body'] ?? '');
        if ($id > 0) {
            $db->prepare('UPDATE notes SET title=?, body=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
               ->execute([$title, $body, $id]);
        } else {
            $db->prepare('INSERT INTO notes (title, body) VALUES (?, ?)')->execute([$title, $body]);
            $id = (int)$db->lastInsertId();
        }
        go("?id=$id");
    }
    if ($action === 'delete') {
        $db->prepare('DELETE FROM notes WHERE id=?')->execute([$id]);
        go();
    }

    $like = '%' . addcslashes($q, '%_\\') . '%';
    $st = $db->prepare("SELECT id, title FROM notes WHERE title LIKE ? ESCAPE '\\' OR body LIKE ? ESCAPE '\\' ORDER BY updated_at DESC, id DESC");
    $st->execute([$like, $like]);
    $notes = $st->fetchAll();

    if (isset($_GET['id'])) {
        $st = $db->prepare('SELECT * FROM notes WHERE id=?');
        $st->execute([(int)$_GET['id']]);
        $note = $st->fetch() ?: $note;
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Not Defteri</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php if (!$auth): ?>
<form method="post" class="login">
    <h1>Not Defteri</h1>
    <?= csrf() ?>
    <label>Parola <input type="password" name="password" required autofocus></label>
    <?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif ?>
    <button name="action" value="login">Giriş yap</button>
</form>
<?php else: ?>
<aside>
    <h1>Not Defteri</h1>
    <a class="new" href="./">Yeni not</a>
    <form method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Notlarda ara" aria-label="Notlarda ara"></form>
    <nav>
    <?php foreach ($notes as $n): ?>
        <a href="?id=<?= (int)$n['id'] ?>"<?= $n['id'] == $note['id'] ? ' aria-current="page"' : '' ?>><?= e($n['title']) ?></a>
    <?php endforeach ?>
    <?php if (!$notes): ?><p><?= $q === '' ? 'Henüz not yok. İlkini sağda yazın.' : 'Eşleşen not bulunamadı.' ?></p><?php endif ?>
    </nav>
    <form method="post"><?= csrf() ?><button name="action" value="logout">Çıkış yap</button></form>
</aside>
<main>
    <form method="post" id="editor">
        <?= csrf() ?>
        <input type="hidden" name="id" value="<?= (int)$note['id'] ?>">
        <input name="title" value="<?= e($note['title']) ?>" placeholder="Başlık" aria-label="Başlık" maxlength="200">
        <textarea name="body" placeholder="Yazmaya başlayın" aria-label="Not metni"><?= "\n" . e($note['body']) ?></textarea>
        <div>
            <button name="action" value="save">Kaydet</button>
            <?php if ($note['id']): ?><button name="action" value="delete" class="danger" onclick="return confirm('Bu not silinsin mi?')">Sil</button><?php endif ?>
        </div>
    </form>
</main>
<?php endif ?>
</body>
</html>
