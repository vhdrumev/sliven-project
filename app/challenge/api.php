<?php
// Serves the challenge API, and provides require_clearance() to protected pages

const CHALLENGE_PAGE = '/challenge/';   // change to your real path
const CHALLENGE_TTL  = 120;             // seconds to solve
const CLEARANCE_TTL  = 1800;            // seconds a pass stays valid
const PUZZLES        = 20;
const BASE_BITS      = 18;              // leading zero bits per puzzle

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Ties a challenge or pass to the client that asked for it
function pow_fingerprint(): string {
    return hash('sha256', $_SERVER['REMOTE_ADDR'] . "\n" . ($_SERVER['HTTP_USER_AGENT'] ?? ''));
}

// Counts this IP's requests in a sliding window. Kept on disk, so dropping cookies doesn't reset it
function pow_count_hits(int $window = 60): int {
    $file = sys_get_temp_dir() . '/pow_' . hash('sha256', $_SERVER['REMOTE_ADDR']);
    $fp = fopen($file, 'c+');
    if (!$fp || !flock($fp, LOCK_EX)) return PHP_INT_MAX; // fail closed

    $now  = time();
    $hits = json_decode(stream_get_contents($fp), true) ?: [];
    $hits = array_filter($hits, fn($t) => $t > $now - $window);
    $hits[] = $now;
    $hits = array_slice($hits, -100);

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($hits));
    fclose($fp);

    return count($hits);
}

// Call at the top of every protected page, before any output
function require_clearance(): void {
    $pass = $_SESSION['clearance'] ?? null;

    if ($pass && $pass['expires'] > time() && hash_equals($pass['fp'], pow_fingerprint())) return;

    if ($_SERVER['REQUEST_METHOD'] === 'GET') $_SESSION['return_to'] = $_SERVER['REQUEST_URI'];

    header('Location: ' . CHALLENGE_PAGE, true, 303);
    exit;
}

function pow_respond(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function pow_fail(string $message, int $status = 403): never {
    pow_respond(['success' => false, 'message' => $message], $status);
}

function pow_zero_bits(string $raw): int {
    $bits = 0;
    foreach (str_split($raw) as $char) {
        $byte = ord($char);
        if ($byte === 0) { $bits += 8; continue; }
        return $bits + 8 - strlen(decbin($byte));
    }
    return $bits;
}

// Included by a protected page: stop here, so only the functions above are loaded
if (realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) return;

// ---------- API ----------

header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// Only POST requests coming from your own site
if ($_SERVER['REQUEST_METHOD'] !== 'POST') pow_fail('Method not allowed.', 405);
if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') pow_fail('Cross-site request blocked.');

$action = $_GET['action'] ?? '';

if ($action === 'get_challenge') {
    $hits = pow_count_hits();
    if ($hits > 30) {
        header('Retry-After: 60');
        pow_fail('Too many attempts. Wait a minute and reload.', 429);
    }

    // More requests from one IP = harder puzzles (12 to 15 bits)
    $challenge = [
        'salt'    => bin2hex(random_bytes(16)),
        'bits'    => BASE_BITS + min(3, intdiv($hits, 5)),
        'expires' => time() + CHALLENGE_TTL,
        'fp'      => pow_fingerprint(),
    ];
    $_SESSION['pow'] = $challenge;

    pow_respond(['salt' => $challenge['salt'], 'bits' => $challenge['bits'], 'count' => PUZZLES]);
}

if ($action === 'verify') {
    $challenge = $_SESSION['pow'] ?? null;
    unset($_SESSION['pow']); // single use, whether it passes or not

    if (!$challenge || $challenge['expires'] < time()) pow_fail('Challenge expired. Please reload.');
    if (!hash_equals($challenge['fp'], pow_fingerprint())) pow_fail('Access denied: client changed.');

    // Cheap filter for unmodified automation tools. Easy to fake, so never rely on it
    if (($_POST['webdriver'] ?? '') !== '0') pow_fail('Access denied: automated browser.');

    $input  = $_POST['nonces'] ?? '';
    $nonces = is_string($input) && strlen($input) < 200 ? explode(',', $input) : [];
    if (count($nonces) !== PUZZLES) pow_fail('Access denied: invalid proof of work.');

    foreach ($nonces as $i => $nonce) {
        $hash = hash('sha256', "{$challenge['salt']}:$i:$nonce", true);
        if (!ctype_digit($nonce) || pow_zero_bits($hash) < $challenge['bits']) {
            pow_fail('Access denied: invalid proof of work.');
        }
    }

    session_regenerate_id(true); // blocks session fixation
    $_SESSION['clearance'] = ['fp' => pow_fingerprint(), 'expires' => time() + CLEARANCE_TTL];

    // Only redirect to a path on this site
    $target = $_SESSION['return_to'] ?? '/';
    unset($_SESSION['return_to']);
    if (!preg_match('#^/(?![/\\\\])[^\x00-\x20\\\\]*$#', $target)) $target = '/';

    pow_respond(['success' => true, 'message' => 'Verification successful. Redirecting...', 'redirect' => $target]);
}

pow_fail('Invalid API action.', 400);