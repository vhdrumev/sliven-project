<?php

class TwoFactorAuth
{
    private int $digits = 6;
    private int $period = 30;

    /**
     * @param int $length
     * @return string
     */
    public function generateSecret(int $length = 20): string
    {
        try { return $this->base32Encode(random_bytes(abs($length))); }
        catch (Throwable $exception) { throw new RuntimeException('Cryptographically secure randomness unavailable.', 0, $exception); }
    }

    /**
     * @param string $secret
     * @return string
     */
    public function generateCode(string $secret): string
    {
        $counter = intdiv(time(), $this->period);
        return $this->hotp($secret, $counter);
    }

    /**
     * @param string $secret
     * @param string $code
     * @param int $window
     * @return bool
     */
    public function verifyCode(string $secret, string $code, int $window = 1): bool
    {
        $counter = intdiv(time(), $this->period);
        for ($i = -$window; $i <= $window; $i++)
            if ($this->hotp($secret, $counter + $i) === $code)
                return true;
        return false;
    }

    /**
     * @param string $issuer
     * @param string $account
     * @param string $secret
     * @return string
     */
    public function getProvisioningUri(string $issuer, string $account, string $secret): string
    {
        return sprintf(
            "otpauth://totp/%s:%s?secret=%s&issuer=%s",
            urlencode($issuer),
            urlencode($account),
            $secret,
            urlencode($issuer)
        );
    }

    /**
     * @param string $secret
     * @param int $counter
     * @return string
     */
    private function hotp(string $secret, int $counter): string
    {
        $key = $this->base32Decode($secret);
        $binaryCounter = pack("J", $counter);
        $hash = hash_hmac("sha1", $binaryCounter, $key, true);

        $offset = ord($hash[19]) & 0xf;

        $binary =
            ((ord($hash[$offset]) & 0x7f) << 24)     |
            ((ord($hash[$offset + 1]) & 0xff) << 16) |
            ((ord($hash[$offset + 2]) & 0xff) << 8)  |
            (ord($hash[$offset + 3]) & 0xff);

        return str_pad(
            (string)($binary % (10 ** $this->digits)),
            $this->digits,
            "0",
            STR_PAD_LEFT
        );
    }

    /**
     * @param string $data
     * @return string
     */
    private function base32Encode(string $data): string
    {
        $alphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZ234567";
        $binary = "";

        foreach (str_split($data) as $char) {
            $binary .= str_pad(
                decbin(ord($char)),
                8,
                "0",
                STR_PAD_LEFT
            );
        }

        $result = "";

        foreach (str_split($binary, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, "0");
            $result .= $alphabet[bindec($chunk)];
        }

        return $result;
    }

    /**
     * @param string $data
     * @return string
     */
    private function base32Decode(string $data): string
    {
        $alphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZ234567";

        $binary = "";

        foreach (str_split(strtoupper($data)) as $char) {
            $binary .= str_pad(
                decbin(strpos($alphabet, $char)),
                5,
                "0",
                STR_PAD_LEFT
            );
        }

        $result = "";

        foreach (str_split($binary, 8) as $byte)
            if (strlen($byte) === 8)
                $result .= chr(bindec($byte));

        return $result;
    }
}