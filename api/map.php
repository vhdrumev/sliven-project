<?php
/*
 * „Сливен наблизо“ — API за картата (content/view/map.html)
 *
 * Един файл, всички действия през ?action=...
 *   GET  ?action=me        текущ потребител + CSRF ключ
 *   GET  ?action=feed      публикации, коментари, потвърждения (+ доклади за модератори)
 *   POST ?action=register | login | logout
 *   POST ?action=create_post | set_status | delete_post
 *   POST ?action=create_comment | delete_comment
 *   POST ?action=confirm | report | review_report
 *
 * POST заявките са JSON и носят заглавка X-CSRF-Token (ключът идва от ?action=me).
 * Връзката с базата се чете от env/database.env (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS).
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// Database::__construct() спира скрипта без отговор, ако няма връзка. Тогава връщаме ясна грешка.
ob_start();
register_shutdown_function(function () {
    if (!headers_sent() && ob_get_length() === 0) {
        http_response_code(503);
        echo json_encode(['ok' => false, 'error' => 'db', 'message' => 'Няма връзка с базата данни.']);
    }
});

const MAP_DOCUMENT_VERSION = '2026-12';
const MAP_MAX_PHOTO_BYTES  = 2 * 1024 * 1024;
const MAP_PHOTO_DIR        = MEDIA_USER_DIRECTORY . '/posts';
const MAP_PHOTO_URL        = 'app/media/app/user/posts';   // спрямо корена на проекта

/* ---------------- помощни ---------------- */

function out(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode(['ok' => $code < 400] + $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(string $error, string $message, int $code = 400): never
{
    out(['error' => $error, 'message' => $message], $code);
}

function db(): Database
{
    static $db = null;
    if ($db === null) {
        $env = DOCUMENT_ROOT . '/env/database.env';
        if (!is_file($env)) fail('db', 'Липсва env/database.env.', 503);
        $db = Database::fromEnv($env);
    }
    return $db;
}

function input(): array
{
    static $data = null;
    if ($data === null) {
        $raw = file_get_contents('php://input', false, null, 0, 4 * 1024 * 1024) ?: '';
        $data = json_decode($raw, true);
        if (!is_array($data)) $data = [];
    }
    return $data;
}

function str(array $a, string $k, int $max): string
{
    $v = $a[$k] ?? '';
    if (!is_string($v)) return '';
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '');
    return mb_substr($v, 0, $max);
}

function ms(?string $datetime): ?int
{
    return $datetime ? strtotime($datetime . ' UTC') * 1000 : null;
}

function dt(mixed $ms): ?string
{
    return is_numeric($ms) && $ms > 0 ? gmdate('Y-m-d H:i:s', (int)floor($ms / 1000)) : null;
}

/** Случайно име и аватар за анонимна публикация или коментар (като в групите във Facebook). */
function makeAnon(): array
{
    $animals = [['Котарак', 'fa-cat'], ['Пес', 'fa-dog'], ['Гълъб', 'fa-dove'], ['Шаран', 'fa-fish'], ['Жабок', 'fa-frog'],
                ['Хипопотам', 'fa-hippo'], ['Кон', 'fa-horse'], ['Бобър', 'fa-otter'], ['Гарван', 'fa-crow'], ['Киви', 'fa-kiwi-bird']];
    $adj = ['Тих', 'Весел', 'Смел', 'Мъдър', 'Бърз', 'Любопитен', 'Дружелюбен', 'Слънчев', 'Зелен', 'Сливенски'];
    $colors = ['#2e7d5b', '#1a73e8', '#c2255c', '#8e44ad', '#e8710a', '#0f8f97', '#6d4c41', '#5c6bc0'];
    [$animal, $icon] = $animals[random_int(0, count($animals) - 1)];
    return [$adj[random_int(0, count($adj) - 1)] . ' ' . $animal, $icon . '|' . $colors[random_int(0, count($colors) - 1)]];
}

/** Добавя колоните за анонимност в база, създадена с по-стара версия на схемата (веднъж). */
function ensureSchema(): void
{
    $flag = sys_get_temp_dir() . '/sn-schema-anon-' . sha1(DOCUMENT_ROOT);
    if (is_file($flag)) return;
    foreach (['posts', 'comments'] as $t) {
        $has = db()->fetchValue('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = "is_anonymous"', [$t]);
        if (!$has) db()->exec("ALTER TABLE $t ADD COLUMN is_anonymous BOOLEAN NOT NULL DEFAULT FALSE, ADD COLUMN anon_name VARCHAR(60) NULL, ADD COLUMN anon_avatar VARCHAR(40) NULL");
    }
    @file_put_contents($flag, '1');
}

/** Прост ограничител по IP и действие (файлове във временната папка). */
function limit(string $key, int $max, int $seconds): void
{
    $file = sys_get_temp_dir() . '/sn-rl-' . sha1($key . '|' . ($_SERVER['REMOTE_ADDR'] ?? '')) . '.json';
    $now = time();
    $hits = is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];
    $hits = array_values(array_filter($hits, fn($t) => $t > $now - $seconds));
    if (count($hits) >= $max) fail('rate', 'Твърде много опити. Опитайте отново по-късно.', 429);
    $hits[] = $now;
    file_put_contents($file, json_encode($hits), LOCK_EX);
}

/* ---------------- сесия и потребител ---------------- */

Session::start();

function csrfToken(): string
{
    if (!Session::has('map_csrf')) Session::set('map_csrf', bin2hex(random_bytes(32)));
    return Session::get('map_csrf');
}

function requireCsrf(): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(csrfToken(), $sent)) fail('csrf', 'Сесията е изтекла. Презаредете страницата.', 403);
}

function currentUser(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    $id = Session::get('map_user_id');
    $user = null;
    if ($id) {
        $row = db()->fetchOne(
            'SELECT u.id, u.is_active, p.display_name, p.role
               FROM users u JOIN profiles p ON p.user_id = u.id WHERE u.id = ?', [$id]);
        if ($row && (int)$row['is_active'] === 1) $user = $row;
        else Session::remove('map_user_id');
    }
    return $user;
}

function requireUser(): array
{
    $u = currentUser();
    if (!$u) fail('login', 'Влезте в профила си.', 401);
    $blocked = db()->fetchValue('SELECT 1 FROM user_blocks WHERE user_id = ? AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())', [$u['id']]);
    if ($blocked) fail('blocked', 'Профилът ви е блокиран от модератор.', 403);
    return $u;
}

function isMod(?array $u): bool
{
    return $u !== null && in_array($u['role'], ['moderator', 'admin'], true);
}

function businessOf(array $u): ?array
{
    $row = db()->fetchOne(
        'SELECT b.id, b.name FROM business_representatives r
           JOIN businesses b ON b.id = r.business_id
           JOIN business_verifications v ON v.id = r.verification_id
          WHERE r.user_id = ? AND r.is_active = 1 AND b.is_active = 1 AND v.status = "approved"
          ORDER BY r.id LIMIT 1', [$u['id']]);
    return $row ?: null;
}

function publicUser(?array $u): ?array
{
    if (!$u) return null;
    $b = businessOf($u);
    return ['id' => (string)$u['id'], 'name' => $u['display_name'], 'role' => $u['role'], 'business' => $b ? $b['name'] : null];
}

function post(int $id): array
{
    $p = db()->fetchOne('SELECT p.*, c.slug AS category FROM posts p JOIN categories c ON c.id = p.category_id WHERE p.id = ?', [$id]);
    if (!$p) fail('not_found', 'Публикацията не съществува.', 404);
    return $p;
}

function logModeration(array $mod, ?int $postId, ?int $commentId, string $action, string $reason = ''): void
{
    db()->prepare('INSERT INTO moderation_actions (moderator_id, post_id, comment_id, action, reason) VALUES (?, ?, ?, ?, ?)')
        ->execute([$mod['id'], $postId, $commentId, $action, $reason ?: null]);
}

/* ---------------- снимки ---------------- */

function savePhoto(int $postId, int $userId, string $dataUrl): void
{
    if (!preg_match('#^data:image/(jpeg|png|webp);base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) fail('photo', 'Неподдържан формат на снимката.');
    $bytes = base64_decode($m[2], true);
    if ($bytes === false || strlen($bytes) > MAP_MAX_PHOTO_BYTES) fail('photo', 'Снимката е твърде голяма.');
    $info = @getimagesizefromstring($bytes);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$info || !isset($types[$info['mime']])) fail('photo', 'Файлът не е снимка.');
    if (!is_dir(MAP_PHOTO_DIR) && !mkdir(MAP_PHOTO_DIR, 0755, true)) fail('photo', 'Снимката не може да се запише на сървъра.', 500);
    $name = $postId . '-' . bin2hex(random_bytes(8)) . '.' . $types[$info['mime']];
    if (file_put_contents(MAP_PHOTO_DIR . '/' . $name, $bytes) === false) fail('photo', 'Снимката не може да се запише на сървъра.', 500);
    db()->prepare('INSERT INTO photos (post_id, uploaded_by, file_path, file_size, mime_type, status) VALUES (?, ?, ?, ?, ?, "approved")')
        ->execute([$postId, $userId, MAP_PHOTO_URL . '/' . $name, strlen($bytes), $info['mime']]);
}

function deletePhotos(int $postId): void
{
    foreach (db()->fetchAll('SELECT file_path FROM photos WHERE post_id = ?', [$postId]) as $ph) {
        $path = DOCUMENT_ROOT . '/' . $ph['file_path'];
        if (str_starts_with(realpath(dirname($path)) ?: '', realpath(MAP_PHOTO_DIR) ?: "\0") && is_file($path)) unlink($path);
    }
}

/* ---------------- действия ---------------- */

$action = (string)($_GET['action'] ?? '');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$writes = ['register', 'login', 'logout', 'create_post', 'set_status', 'delete_post', 'create_comment', 'delete_comment', 'confirm', 'report', 'review_report'];

if (in_array($action, $writes, true)) {
    if ($method !== 'POST') fail('method', 'Нужна е POST заявка.', 405);
    requireCsrf();
}

try {
if ($action !== 'me') ensureSchema();
switch ($action) {

case 'me':
    out(['user' => publicUser(currentUser()), 'csrf' => csrfToken()]);

case 'register': {
    limit('register', 5, 3600);
    $in = input();
    $email = mb_strtolower(str($in, 'email', 255));
    $name = str($in, 'display_name', 80);
    $pass = is_string($in['password'] ?? null) ? $in['password'] : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('invalid', 'Въведете валиден имейл.');
    if (mb_strlen($name) < 2) fail('invalid', 'Въведете име за показване (поне 2 знака).');
    if (strlen($pass) < 8) fail('invalid', 'Паролата трябва да е поне 8 знака.');
    if (empty($in['age_confirmed'])) fail('invalid', 'Регистрацията е от 14 години нагоре.');
    if (empty($in['accept'])) fail('invalid', 'Трябва да приемете правилата и политиката за поверителност.');
    if (db()->fetchValue('SELECT 1 FROM users WHERE email = ?', [$email])) fail('exists', 'Вече има профил с този имейл.');
    $id = db()->transactionSafe(function (Database $db) use ($email, $pass, $name) {
        $db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)')->execute([$email, password_hash($pass, PASSWORD_DEFAULT)]);
        $id = (int)$db->lastInsertId();
        $db->prepare('INSERT INTO profiles (user_id, display_name, age_confirmed) VALUES (?, ?, 1)')->execute([$id, $name]);
        $acc = $db->prepare('INSERT INTO legal_acceptances (user_id, document_type, document_version) VALUES (?, ?, ?)');
        $acc->execute([$id, 'terms', MAP_DOCUMENT_VERSION]);
        $acc->execute([$id, 'privacy', MAP_DOCUMENT_VERSION]);
        return $id;
    });
    Session::regenerate();
    Session::set('map_user_id', $id);
    out(['user' => publicUser(currentUser())]);
}

case 'login': {
    limit('login', 10, 900);
    $in = input();
    $row = db()->fetchOne('SELECT id, password_hash, is_active FROM users WHERE email = ?', [mb_strtolower(str($in, 'email', 255))]);
    $pass = is_string($in['password'] ?? null) ? $in['password'] : '';
    if (!$row || !password_verify($pass, $row['password_hash'])) fail('credentials', 'Грешен имейл или парола.', 401);
    if ((int)$row['is_active'] !== 1) fail('inactive', 'Профилът е деактивиран.', 403);
    Session::regenerate();
    Session::set('map_user_id', (int)$row['id']);
    out(['user' => publicUser(currentUser())]);
}

case 'logout':
    Session::remove('map_user_id');
    Session::regenerate();
    out(['user' => null]);

case 'feed': {
    $u = currentUser();
    $mod = isMod($u);
    $uid = $u ? (int)$u['id'] : 0;
    $rows = db()->fetchAll(
        'SELECT p.id, c.slug AS category, p.author_id, p.business_id, p.title, p.body, ST_AsGeoJSON(p.location) AS geo,
                p.address, p.neighborhood, p.starts_at, p.ends_at, p.source, p.source_name, p.source_url,
                p.status, p.moderation_note, p.created_at, p.last_activity_at, pr.display_name AS author_name,
                p.is_anonymous, p.anon_name, p.anon_avatar,
                (SELECT ph.file_path FROM photos ph WHERE ph.post_id = p.id AND ph.status <> "rejected" ORDER BY ph.id LIMIT 1) AS photo
           FROM posts p
           JOIN categories c ON c.id = p.category_id
           LEFT JOIN profiles pr ON pr.user_id = p.author_id
          WHERE p.status IN ("active", "resolved", "expired") OR p.author_id = ? OR ?
          ORDER BY p.created_at DESC LIMIT 600', [$uid, $mod ? 1 : 0]);
    $posts = []; $names = []; $ids = [];
    foreach ($rows as $r) {
        $g = json_decode((string)$r['geo'], true);
        if (!$g || empty($g['coordinates'])) continue;
        $line = null;
        if ($g['type'] === 'LineString') { $line = $g['coordinates']; [$lng, $lat] = $line[0]; }
        else [$lng, $lat] = $g['coordinates'];
        $own = $uid && (int)$r['author_id'] === $uid;
        $anon = (int)$r['is_anonymous'] === 1;
        $hideAuthor = $anon && !$own && !$mod;
        $posts[] = [
            'id' => (string)$r['id'], 'category' => $r['category'], 'title' => $r['title'], 'body' => (string)$r['body'],
            'address' => (string)$r['address'], 'neighborhood' => (string)$r['neighborhood'],
            'lat' => (float)$lat, 'lng' => (float)$lng, 'line' => $line,
            'starts_at' => ms($r['starts_at']), 'ends_at' => ms($r['ends_at']),
            'photo' => $r['photo'], 'author_id' => $hideAuthor ? 'anon-p' . $r['id'] : ($r['author_id'] !== null ? (string)$r['author_id'] : 'deleted'),
            'is_anonymous' => $anon, 'anon_name' => $anon ? $r['anon_name'] : null, 'anon_avatar' => $anon ? $r['anon_avatar'] : null,
            'real_author_name' => $anon && $mod ? $r['author_name'] : null,
            'source' => $r['source'], 'source_name' => (string)$r['source_name'], 'source_url' => (string)$r['source_url'],
            'status' => $r['status'], 'moderation_note' => ($mod || $own) ? (string)$r['moderation_note'] : '',
            'created_at' => ms($r['created_at']), 'last_activity_at' => ms($r['last_activity_at']),
        ];
        $ids[] = (int)$r['id'];
        if ($r['author_id'] !== null && !$hideAuthor && !$anon) $names[(string)$r['author_id']] = $r['author_name'];
    }
    $comments = $confirmations = $reports = [];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        foreach (db()->fetchAll(
            "SELECT cm.id, cm.post_id, cm.author_id, cm.business_id, cm.body, cm.created_at, cm.is_anonymous, cm.anon_name, cm.anon_avatar, pr.display_name, b.name AS business_name
               FROM comments cm LEFT JOIN profiles pr ON pr.user_id = cm.author_id LEFT JOIN businesses b ON b.id = cm.business_id
              WHERE cm.post_id IN ($in) AND cm.status = 'visible' ORDER BY cm.created_at DESC LIMIT 1000", $ids) as $c) {
            $canon = (int)$c['is_anonymous'] === 1;
            $chide = $canon && !$mod && !($uid && (int)$c['author_id'] === $uid);
            $comments[] = ['id' => (string)$c['id'], 'post_id' => (string)$c['post_id'], 'author_id' => $chide ? 'anon-c' . $c['id'] : (string)$c['author_id'],
                'is_anonymous' => $canon, 'anon_name' => $canon ? $c['anon_name'] : null, 'anon_avatar' => $canon ? $c['anon_avatar'] : null,
                'real_author_name' => $canon && $mod ? $c['display_name'] : null,
                'business_id' => $c['business_id'] !== null ? (string)$c['business_id'] : null, 'business_name' => $c['business_name'],
                'body' => $c['body'], 'status' => 'visible', 'created_at' => ms($c['created_at'])];
            if ($c['author_id'] !== null && !$canon) $names[(string)$c['author_id']] = $c['display_name'];
        }
        foreach (db()->fetchAll("SELECT post_id, user_id, created_at FROM post_confirmations WHERE post_id IN ($in)", $ids) as $k)
            $confirmations[] = ['id' => $k['post_id'] . '__' . $k['user_id'], 'post_id' => (string)$k['post_id'], 'user_id' => (string)$k['user_id'], 'created_at' => ms($k['created_at'])];
    }
    if ($mod) {
        foreach (db()->fetchAll('SELECT id, post_id, reason, details, status, created_at FROM reports WHERE status = "pending" ORDER BY created_at DESC LIMIT 300') as $r)
            $reports[] = ['id' => (string)$r['id'], 'post_id' => (string)$r['post_id'], 'reason' => $r['reason'], 'details' => (string)$r['details'], 'status' => $r['status'], 'created_at' => ms($r['created_at'])];
    }
    out(['posts' => $posts, 'comments' => $comments, 'post_confirmations' => $confirmations, 'reports' => $reports, 'names' => $names, 'user' => publicUser($u)]);
}

case 'create_post': {
    $u = requireUser();
    limit('post', 15, 3600);
    $in = input();
    $cat = db()->fetchOne('SELECT id, slug, expiry_type, requires_moderation FROM categories WHERE slug = ? AND is_active = 1', [str($in, 'category', 40)]);
    if (!$cat) fail('invalid', 'Изберете раздел.');
    $title = str($in, 'title', 180);
    $body = str($in, 'body', 1500);
    if (mb_strlen($title) < 4) fail('invalid', 'Напишете заглавие (поне 4 знака).');
    $lat = $in['lat'] ?? null; $lng = $in['lng'] ?? null;
    if (!is_numeric($lat) || !is_numeric($lng) || $lat < 41 || $lat > 44.5 || $lng < 22 || $lng > 29) fail('invalid', 'Отбележете място в България.');
    $geo = ['type' => 'Point', 'coordinates' => [round((float)$lng, 6), round((float)$lat, 6)]];
    if ($cat['slug'] === 'roadworks') {
        $line = $in['line'] ?? null;
        if (!is_array($line) || count($line) < 2 || count($line) > 200) fail('invalid', 'Начертайте участъка с поне две точки.');
        $pts = [];
        foreach ($line as $p) {
            if (!is_array($p) || count($p) !== 2 || !is_numeric($p[0]) || !is_numeric($p[1])) fail('invalid', 'Невалидна линия.');
            $pts[] = [round((float)$p[0], 6), round((float)$p[1], 6)];
        }
        $geo = ['type' => 'LineString', 'coordinates' => $pts];
    }
    $starts = $cat['expiry_type'] === 'end_date' ? dt($in['starts_at'] ?? null) : null;
    $ends = $cat['expiry_type'] === 'end_date' ? dt($in['ends_at'] ?? null) : null;
    if (in_array($cat['slug'], ['water', 'power', 'event'], true) && !$ends) fail('invalid', 'Посочете до кога важи (край).');
    if ($starts && $ends && $ends < $starts) fail('invalid', 'Краят е преди началото.');
    $mod = isMod($u);
    $source = $mod && in_array($in['source'] ?? '', ['citizen', 'vik', 'evn', 'municipality', 'other'], true) ? $in['source'] : 'citizen';
    $srcUrl = $mod ? str($in, 'source_url', 1000) : '';
    if ($srcUrl !== '' && !str_starts_with($srcUrl, 'https://')) $srcUrl = '';
    $status = ((int)$cat['requires_moderation'] === 1 && !$mod) ? 'pending' : 'active';
    $photo = is_string($in['photo'] ?? null) && $in['photo'] !== '' ? $in['photo'] : null;
    $anon = !empty($in['is_anonymous']) && $source === 'citizen' ? makeAnon() : null;
    $id = db()->transactionSafe(function (Database $db) use ($cat, $u, $title, $body, $geo, $in, $starts, $ends, $source, $mod, $srcUrl, $status, $photo, $anon) {
        $db->prepare('INSERT INTO posts (category_id, author_id, title, body, location, address, neighborhood, starts_at, ends_at,
                                         source, source_name, source_url, status, last_activity_at, is_anonymous, anon_name, anon_avatar)
                      VALUES (?, ?, ?, ?, ST_GeomFromGeoJSON(?, 1, 0), ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), ?, ?, ?)')
           ->execute([$cat['id'], $u['id'], $title, $body ?: null, json_encode($geo), str($in, 'address', 255) ?: null, str($in, 'neighborhood', 100) ?: null,
                      $starts, $ends, $source, $mod ? (str($in, 'source_name', 150) ?: null) : null, $srcUrl ?: null, $status,
                      $anon ? 1 : 0, $anon[0] ?? null, $anon[1] ?? null]);
        $id = (int)$db->lastInsertId();
        if ($photo) savePhoto($id, (int)$u['id'], $photo);
        return $id;
    });
    out(['id' => (string)$id, 'status' => $status]);
}

case 'set_status': {
    $u = requireUser();
    $in = input();
    $p = post((int)($in['id'] ?? 0));
    $to = (string)($in['status'] ?? '');
    $reason = str($in, 'reason', 1000);
    $mod = isMod($u);
    $author = (int)$p['author_id'] === (int)$u['id'];
    $from = $p['status'];
    $ok = match (true) {
        $to === 'resolved' => ($author || $mod) && in_array($from, ['active', 'expired'], true),
        $to === 'active' && $from === 'resolved' => $author || $mod,
        $to === 'active' => $mod && in_array($from, ['pending', 'hidden', 'rejected'], true),
        in_array($to, ['hidden', 'rejected'], true) => $mod,
        default => false,
    };
    if (!$ok) fail('forbidden', 'Нямате право за това действие.', 403);
    $sql = match ($to) {
        'resolved' => 'UPDATE posts SET status = "resolved", resolved_at = UTC_TIMESTAMP(), resolved_by = ? WHERE id = ?',
        'hidden'   => 'UPDATE posts SET status = "hidden", hidden_at = UTC_TIMESTAMP(), hidden_by = ?, moderation_note = ? WHERE id = ?',
        'rejected' => 'UPDATE posts SET status = "rejected", moderation_note = ?, hidden_by = ? WHERE id = ?',
        'active'   => 'UPDATE posts SET status = "active", resolved_at = NULL, resolved_by = NULL, moderation_note = NULL, hidden_at = NULL, hidden_by = NULL WHERE id = ?',
    };
    $args = match ($to) {
        'resolved' => [$u['id'], $p['id']],
        'hidden'   => [$u['id'], $reason ?: null, $p['id']],
        'rejected' => [$reason ?: null, $u['id'], $p['id']],
        'active'   => [$p['id']],
    };
    db()->prepare($sql)->execute($args);
    if ($mod && !($author && in_array($to, ['resolved', 'active'], true) && in_array($from, ['active', 'resolved', 'expired'], true))) {
        $act = ['resolved' => 'resolve', 'hidden' => 'hide', 'rejected' => 'reject', 'active' => $from === 'pending' ? 'approve' : 'restore'][$to];
        logModeration($u, (int)$p['id'], null, $act, $reason);
    }
    out(['id' => (string)$p['id'], 'status' => $to]);
}

case 'delete_post': {
    $u = requireUser();
    $p = post((int)(input()['id'] ?? 0));
    if ((int)$p['author_id'] !== (int)$u['id'] && !isMod($u)) fail('forbidden', 'Нямате право за това действие.', 403);
    deletePhotos((int)$p['id']);
    db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$p['id']]);
    out(['id' => (string)$p['id']]);
}

case 'create_comment': {
    $u = requireUser();
    limit('comment', 60, 3600);
    $in = input();
    $p = post((int)($in['post_id'] ?? 0));
    if (in_array($p['status'], ['hidden', 'rejected'], true)) fail('forbidden', 'Публикацията е скрита.', 403);
    if ($p['status'] === 'pending' && (int)$p['author_id'] !== (int)$u['id'] && !isMod($u)) fail('forbidden', 'Публикацията още не е одобрена.', 403);
    $body = str($in, 'body', 800);
    if ($body === '') fail('invalid', 'Напишете коментар.');
    $business = null;
    if (!empty($in['official'])) {
        $b = businessOf($u);
        if (!$b || $p['category'] !== 'complaint') fail('forbidden', 'Само проверен представител на обект може да отговаря официално.', 403);
        if ($p['business_id'] !== null && (int)$p['business_id'] !== (int)$b['id']) fail('forbidden', 'Оплакването е за друг обект.', 403);
        $business = (int)$b['id'];
    }
    $anon = !empty($in['is_anonymous']) && $business === null ? makeAnon() : null;
    db()->prepare('INSERT INTO comments (post_id, author_id, business_id, body, is_anonymous, anon_name, anon_avatar) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$p['id'], $u['id'], $business, $body, $anon ? 1 : 0, $anon[0] ?? null, $anon[1] ?? null]);
    $cid = (int)db()->lastInsertId();
    db()->prepare('UPDATE posts SET last_activity_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$p['id']]);
    out(['id' => (string)$cid]);
}

case 'delete_comment': {
    $u = requireUser();
    $c = db()->fetchOne('SELECT id, author_id FROM comments WHERE id = ?', [(int)(input()['id'] ?? 0)]);
    if (!$c) fail('not_found', 'Коментарът не съществува.', 404);
    $mine = (int)$c['author_id'] === (int)$u['id'];
    if (!$mine && !isMod($u)) fail('forbidden', 'Нямате право за това действие.', 403);
    db()->prepare('UPDATE comments SET status = ? WHERE id = ?')->execute([$mine ? 'deleted' : 'hidden', $c['id']]);
    if (!$mine) logModeration($u, null, (int)$c['id'], 'hide');
    out(['id' => (string)$c['id']]);
}

case 'confirm': {
    $u = requireUser();
    $in = input();
    $p = post((int)($in['post_id'] ?? 0));
    if ((int)$p['author_id'] === (int)$u['id']) fail('forbidden', 'Не можете да потвърдите собствената си публикация.', 403);
    if (!empty($in['on'])) {
        if ($p['status'] !== 'active') fail('forbidden', 'Тази публикация не може да се потвърди.', 403);
        db()->prepare('INSERT IGNORE INTO post_confirmations (post_id, user_id) VALUES (?, ?)')->execute([$p['id'], $u['id']]);
    } else {
        db()->prepare('DELETE FROM post_confirmations WHERE post_id = ? AND user_id = ?')->execute([$p['id'], $u['id']]);
    }
    out(['post_id' => (string)$p['id']]);
}

case 'report': {
    $u = requireUser();
    limit('report', 20, 3600);
    $in = input();
    $p = post((int)($in['post_id'] ?? 0));
    $reason = (string)($in['reason'] ?? '');
    if (!in_array($reason, ['false_information', 'abuse', 'personal_data', 'spam', 'defamation', 'unsafe', 'other'], true)) fail('invalid', 'Изберете причина.');
    db()->prepare('INSERT INTO reports (post_id, reporter_id, reason, details) VALUES (?, ?, ?, ?)')->execute([$p['id'], $u['id'], $reason, str($in, 'details', 500) ?: null]);
    out(['id' => (string)db()->lastInsertId()]);
}

case 'review_report': {
    $u = requireUser();
    if (!isMod($u)) fail('forbidden', 'Само за модератори.', 403);
    $in = input();
    $status = (string)($in['status'] ?? '');
    if (!in_array($status, ['actioned', 'dismissed'], true)) fail('invalid', 'Невалиден статус.');
    db()->prepare('UPDATE reports SET status = ?, reviewed_by = ?, reviewed_at = UTC_TIMESTAMP(), moderator_note = ? WHERE id = ?')
        ->execute([$status, $u['id'], str($in, 'note', 1000) ?: null, (int)($in['id'] ?? 0)]);
    out(['id' => (string)(int)($in['id'] ?? 0)]);
}

default:
    fail('action', 'Непознато действие.', 404);
}
} catch (PDOException $e) {
    error_log('map api: ' . $e->getMessage());
    fail('server', 'Грешка на сървъра. Опитайте отново.', 500);
}
