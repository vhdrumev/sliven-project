<?php

class SecurityChallenge {

    private const SESSION_SALT_KEY        = 'sec_challenge_salt';
    private const SESSION_DIFFICULTY_KEY  = 'sec_challenge_difficulty';
    private const SESSION_SOLVED_KEY      = 'sec_challenge_difficulty_solved';
    private const SESSION_VERIFIED_KEY    = 'sec_challenge_verified';
    private const SESSION_VERIFIED_AT_KEY = 'sec_challenge_verified_at';

    private const VERIFIED_TTL = 900;

    private const JS_ASSET_PATH  = '/vertexphp/app/script/challenge.js';
    private const CSS_ASSET_PATH = '/vertexphp/app/asset/challenge.css';

    public static function performSecurityChallenge(int $difficulty = 3): bool
    {
        Session::start();
        $request = new Request();

        $action = $request->get('action');

        if ($action === 'get_salt') {
            self::handleGetSalt($difficulty);
            exit;
        }

        if ($action === 'verify' && $request->isPost()) {
            self::handleVerify($request);
            exit;
        }

        if (self::isVerified($difficulty)) {
            return true;
        }

        self::renderChallengePage($difficulty);
        exit;
    }

    private static function isVerified(int $difficulty): bool
    {
        if (!Session::has(self::SESSION_VERIFIED_KEY)) return false;

        $verifiedAt = Session::get(self::SESSION_VERIFIED_AT_KEY) ?? 0;

        if ((time() - $verifiedAt) > self::VERIFIED_TTL) {
            self::clearVerification();
            return false;
        }

        // A pass solved at a lower difficulty than what's being asked for
        // now shouldn't be trusted.
        $solvedDifficulty = Session::get(self::SESSION_SOLVED_KEY) ?? 0;
        if ($solvedDifficulty < $difficulty) {
            return false;
        }

        return true;
    }

    private static function clearVerification(): void
    {
        // ASSUMPTION: Session::remove() deletes a key. Rename if your
        // framework calls it forget(), delete(), unset(), etc.
        Session::remove(self::SESSION_VERIFIED_KEY);
        Session::remove(self::SESSION_VERIFIED_AT_KEY);
        Session::remove(self::SESSION_SOLVED_KEY);
    }

    private static function handleGetSalt(int $difficulty): void
    {
        header('Content-Type: application/json');

        $salt = bin2hex(random_bytes(8));

        // ASSUMPTION: Session::set($key, $value) writes to the session.
        Session::set(self::SESSION_SALT_KEY, $salt);
        Session::set(self::SESSION_DIFFICULTY_KEY, $difficulty);

        echo json_encode([
            'salt' => $salt,
            'difficulty' => $difficulty,
        ]);
    }

    private static function handleVerify(Request $request): void
    {
        header('Content-Type: application/json');

        // Request::get() only reads $_GET - nonce/salt arrive in the POST
        // body, so they have to come from post() instead.
        $submittedNonce = $request->post('nonce') ?? '';
        $submittedSalt  = (string) ($request->post('salt') ?? '');

        $sessionSalt = (string) (Session::get(self::SESSION_SALT_KEY) ?? '');
        $difficulty  = Session::get(self::SESSION_DIFFICULTY_KEY);

        if (
            $difficulty !== null
            && $sessionSalt !== ''
            && hash_equals($sessionSalt, $submittedSalt)
        ) {
            $hash = hash('sha256', $sessionSalt . $submittedNonce);
            $requiredPrefix = str_repeat('0', $difficulty);

            if (str_starts_with($hash, $requiredPrefix)) {
                Session::remove(self::SESSION_SALT_KEY);
                Session::remove(self::SESSION_DIFFICULTY_KEY);

                Session::set(self::SESSION_VERIFIED_KEY, true);
                Session::set(self::SESSION_VERIFIED_AT_KEY, time());
                Session::set(self::SESSION_SOLVED_KEY, $difficulty);

                echo json_encode([
                    'success' => true,
                    'message' => 'Verified. Reloading...',
                ]);
                return;
            }
        }

        echo json_encode([
            'success' => false,
            'message' => 'Invalid proof of work.',
        ]);
    }

    private static function renderChallengePage(int $difficulty): void
    {
        header('Content-Type: text/html; charset=UTF-8');
        $jsPath  = self::JS_ASSET_PATH;
        $cssPath = self::CSS_ASSET_PATH;
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Security Check</title>
            <link rel="stylesheet" href="<?= htmlspecialchars($cssPath) ?>">
            <style>
                body { font-family: sans-serif; background: #f4f4f9; padding: 40px; text-align: center; }
                .box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); display: inline-block; }
                .spinner { border: 4px solid #f3f3f3; border-top: 4px solid #3498db; border-radius: 50%; width: 30px; height: 30px; animation: spin 1s linear infinite; margin: 20px auto; }
                @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
            </style>
        </head>
        <body>

        <div class="box">
            <h2>Security Check</h2>
            <p>Please wait while your browser verifies a secure connection...</p>
            <div id="status-icon" class="spinner"></div>
            <p id="status-text">Initializing CPU mathematical challenge...</p>
        </div>

        <script>
            window.SECURITY_CHALLENGE_DIFFICULTY = <?= json_encode($difficulty) ?>;
        </script>
        <script src="<?= htmlspecialchars($jsPath) ?>"></script>

        </body>
        </html>
        <?php
    }
}