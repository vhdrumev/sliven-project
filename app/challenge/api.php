<?php

ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_secure', '0');

session_start();
header('Content-Type: application/json');

if (isset($_GET['action']) && $_GET['action'] === 'get_salt') {
    $random_salt = bin2hex(random_bytes(8));
    $_SESSION['captcha_salt'] = $random_salt;

    echo json_encode(['salt' => $random_salt]);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'verify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_nonce = $_POST['nonce'] ?? '';
    $submitted_salt = $_POST['salt'] ?? '';
    $session_salt = $_SESSION['captcha_salt'] ?? '';

    if (!empty($session_salt) && $submitted_salt === $session_salt) {
        $string_to_hash = $session_salt . $submitted_nonce;
        $server_hash = hash('sha256', $string_to_hash);

        if (str_starts_with($server_hash, '00')) {
            unset($_SESSION['captcha_salt']);
            echo json_encode([
                'success' => true,
                'message' => 'PHP Verified! Human user detected.'
            ]);
            exit;
        }
    }

    echo json_encode([
        'success' => false,
        'message' => 'Access Denied: Invalid Proof of Work.'
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Invalid API Action']);
