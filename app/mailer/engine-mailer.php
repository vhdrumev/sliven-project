<?php

class EngineMailer
{
    private ?Database $db;
    private string $charset = 'UTF-8';
    private string $mailerName = 'EngineMailer/1.0';

    public function __construct(?Database $db = null)
    {
        $this->db = $db;
        if ($this->db !== null) $this->initQueueTable();
    }

    /**
     * @param string|array $to
     * @param string $subject
     * @param string $htmlTemplate
     * @param array $vars
     * @param array $options
     * @return bool
     */
    public function send(string|array $to, string $subject, string $htmlTemplate, array $vars = [], array $options = []): bool
    {
        if (($options['queue'] ?? false) === true)
            return $this->queue($to, $subject, $htmlTemplate, $vars, $options);

        $recipients = is_array($to) ? $to : [$to];
        $ok = true;

        foreach ($recipients as $recipient)
            $ok = $this->sendSingle($recipient, $subject, $htmlTemplate, $vars, $options) && $ok;

        return $ok;
    }

    /**
     * @param string|array $to
     * @param string $subject
     * @param string $htmlTemplate
     * @param array $vars
     * @param array $options
     * @return bool
     */
    public function queue(string|array $to, string $subject, string $htmlTemplate, array $vars = [], array $options = []): bool
    {
        if ($this->db === null)
            throw new RuntimeException('Queue mode requires a Database instance.');

        $recipients = is_array($to) ? $to : [$to];
        $now = time();
        $delay = max(0, (int)($options['delay_seconds'] ?? 0));
        $nextRunAt = $now + $delay;
        $priority = $this->normalizePriority($options['priority'] ?? 'normal');
        $maxAttempts = max(1, (int)($options['max_attempts'] ?? 3));

        $stmt = $this->db->prepare(
            'INSERT INTO mail_queue
            (recipient, subject, html_template, vars_json, options_json, priority, status, attempts, max_attempts, next_run_at, created_at, updated_at, last_error)
            VALUES
            (:recipient, :subject, :html_template, :vars_json, :options_json, :priority, :status, 0, :max_attempts, :next_run_at, :created_at, :updated_at, NULL)'
        );

        foreach ($recipients as $recipient) {
            $stmt->execute([
                ':recipient'      => $recipient,
                ':subject'        => $subject,
                ':html_template'  => $htmlTemplate,
                ':vars_json'      => json_encode($vars, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':options_json'   => json_encode($options, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':priority'       => $priority,
                ':status'         => 'pending',
                ':max_attempts'   => $maxAttempts,
                ':next_run_at'    => $nextRunAt,
                ':created_at'     => $now,
                ':updated_at'     => $now,
            ]);
        }

        return true;
    }

    /**
     * @param int $limit
     * @return array
     */
    public function processQueue(int $limit = 50): array
    {
        if ($this->db === null)
            throw new RuntimeException('Queue mode requires a Database instance.');

        $stmt = $this->db->prepare(
            'SELECT *
             FROM mail_queue
             WHERE status = "pending" AND next_run_at <= :now
             ORDER BY priority DESC, next_run_at ASC, created_at ASC
             LIMIT :limit'
        );
        $stmt->bindValue(':now', time(), PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [
            'sent' => 0,
            'failed' => 0,
            'items' => [],
        ];

        foreach ($rows as $row) {
            $options = json_decode($row['options_json'] ?? '[]', true) ?: [];
            $vars = json_decode($row['vars_json'] ?? '[]', true) ?: [];

            $this->setQueueStatus((int)$row['id'], 'processing');

            try {
                $ok = $this->sendSingle(
                    (string)$row['recipient'],
                    (string)$row['subject'],
                    (string)$row['html_template'],
                    $vars,
                    $options
                );

                if ($ok) {
                    $this->setQueueStatus((int)$row['id'], 'sent', null, (int)$row['attempts'] + 1);
                    $result['sent']++;
                    $result['items'][] = ['id' => (int)$row['id'], 'status' => 'sent'];
                } else {
                    $this->retryOrFail((int)$row['id'], (int)$row['attempts'], (int)$row['max_attempts'], 'mail() returned false');
                    $result['failed']++;
                    $result['items'][] = ['id' => (int)$row['id'], 'status' => 'failed'];
                }
            } catch (Throwable $e) {
                $this->retryOrFail((int)$row['id'], (int)$row['attempts'], (int)$row['max_attempts'], $e->getMessage());
                $result['failed']++;
                $result['items'][] = ['id' => (int)$row['id'], 'status' => 'failed', 'error' => $e->getMessage()];
            }
        }

        return $result;
    }

    /**
     * @param string $to
     * @param string $subject
     * @param string $htmlTemplate
     * @param array $vars
     * @param array $options
     * @return bool
     */
    private function sendSingle(string $to, string $subject, string $htmlTemplate, array $vars, array $options): bool
    {
        $fromEmail = (string)($options['from_email'] ?? '');
        if ($fromEmail === '')
            throw new InvalidArgumentException('from_email is required.');

        $fromName = (string)($options['from_name'] ?? '');
        $replyTo = (string)($options['reply_to'] ?? '');
        $cc = $this->normalizeAddressList($options['cc'] ?? []);
        $bcc = $this->normalizeAddressList($options['bcc'] ?? []);
        $customHeaders = is_array($options['headers'] ?? null) ? $options['headers'] : [];
        $attachments = is_array($options['attachments'] ?? null) ? $options['attachments'] : [];
        $listUnsubscribe = (string)($options['list_unsubscribe'] ?? '');
        $priority = $this->normalizePriority($options['priority'] ?? 'normal');
        $textTemplate = (string)($options['text'] ?? '');

        $html = $this->renderTemplate($htmlTemplate, $vars, true);
        $text = $textTemplate !== ''
            ? $this->renderTemplate($textTemplate, $vars, false)
            : $this->htmlToText($html);

        [$headers, $body] = $this->buildMimeMessage(
            to: $to,
            fromEmail: $fromEmail,
            fromName: $fromName,
            replyTo: $replyTo,
            cc: $cc,
            bcc: $bcc,
            html: $html,
            text: $text,
            attachments: $attachments,
            priority: $priority,
            customHeaders: $customHeaders,
            listUnsubscribe: $listUnsubscribe,
            messageIdDomain: $this->extractDomain($fromEmail)
        );

        $subject = $this->encodeHeader($subject);
        $toHeader = $this->formatAddress($to);
        $headerString = implode("\r\n", $headers);

        $params = '';
        if (stripos(PHP_OS_FAMILY, 'Windows') === false) {
            $params = '-f' . escapeshellarg($fromEmail);
        }

        return mail($toHeader, $subject, $body, $headerString, $params);
    }

    /**
     * @param string $to
     * @param string $fromEmail
     * @param string $fromName
     * @param string $replyTo
     * @param array $cc
     * @param array $bcc
     * @param string $html
     * @param string $text
     * @param array $attachments
     * @param int $priority
     * @param array $customHeaders
     * @param string $listUnsubscribe
     * @param string $messageIdDomain
     * @return array
     * @throws Exception
     */
    private function buildMimeMessage(string $to, string $fromEmail, string $fromName, string $replyTo, array $cc, array $bcc, string $html, string $text, array $attachments, int $priority, array $customHeaders, string $listUnsubscribe, string $messageIdDomain): array
    {
        $headers = [];
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Date: ' . gmdate('D, d M Y H:i:s O');
        $headers[] = 'From: ' . $this->formatAddress($fromEmail, $fromName);
        $headers[] = 'To: ' . $this->formatAddress($to);

        if ($replyTo !== '')
            $headers[] = 'Reply-To: ' . $this->formatAddress($replyTo);
        if (!empty($cc))
            $headers[] = 'Cc: ' . implode(', ', array_map([$this, 'formatAddress'], $cc));
        if (!empty($bcc))
            $headers[] = 'Bcc: ' . implode(', ', array_map([$this, 'formatAddress'], $bcc));

        $headers[] = 'X-Priority: ' . $priority;
        $headers[] = 'X-MSMail-Priority: ' . $this->msPriority($priority);
        $headers[] = 'Importance: ' . $this->importance($priority);
        $headers[] = 'X-Mailer: ' . $this->mailerName;

        if ($listUnsubscribe !== '')
            $headers[] = 'List-Unsubscribe: ' . $listUnsubscribe;

        $messageId = sprintf(
            '<%s.%s@%s>',
            bin2hex(random_bytes(8)),
            bin2hex(random_bytes(4)),
            preg_replace('/[^a-z0-9.\-]/i', '', $messageIdDomain) ?: 'localhost'
        );
        $headers[] = 'Message-ID: ' . $messageId;

        foreach ($customHeaders as $name => $value) {
            $name = $this->sanitizeHeaderName((string)$name);
            $value = $this->sanitizeHeaderValue((string)$value);

            if ($name !== '' && $value !== '')
                $headers[] = $name . ': ' . $value;
        }

        $boundaryMain = 'm1_' . bin2hex(random_bytes(12));
        $boundaryAlt  = 'm2_' . bin2hex(random_bytes(12));

        if (!empty($attachments)) {
            $headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundaryMain . '"';

            $body = '';
            $body .= '--' . $boundaryMain . "\r\n";
            $body .= 'Content-Type: multipart/alternative; boundary="' . $boundaryAlt . '"' . "\r\n\r\n";

            $body .= '--' . $boundaryAlt . "\r\n";
            $body .= 'Content-Type: text/plain; charset=' . $this->charset . "\r\n";
            $body .= 'Content-Transfer-Encoding: quoted-printable' . "\r\n\r\n";
            $body .= quoted_printable_encode($text) . "\r\n";

            $body .= '--' . $boundaryAlt . "\r\n";
            $body .= 'Content-Type: text/html; charset=' . $this->charset . "\r\n";
            $body .= 'Content-Transfer-Encoding: quoted-printable' . "\r\n\r\n";
            $body .= quoted_printable_encode($html) . "\r\n";
            $body .= '--' . $boundaryAlt . "--\r\n";

            foreach ($attachments as $attachment) {
                $body .= '--' . $boundaryMain . "\r\n";
                $body .= $this->buildAttachmentPart($attachment);
                $body .= "\r\n";
            }

            $body .= '--' . $boundaryMain . "--\r\n";
        } else {
            if ($html !== '' && $text !== '') {
                $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundaryAlt . '"';
                $body = $this->buildAlternativeBody($text, $html, $boundaryAlt);
            } elseif ($html !== '') {
                $headers[] = 'Content-Type: text/html; charset=' . $this->charset;
                $headers[] = 'Content-Transfer-Encoding: quoted-printable';
                $body = quoted_printable_encode($html);
            } else {
                $headers[] = 'Content-Type: text/plain; charset=' . $this->charset;
                $headers[] = 'Content-Transfer-Encoding: quoted-printable';
                $body = quoted_printable_encode($text);
            }
        }

        return [$headers, $body];
    }

    /**
     * @param string $text
     * @param string $html
     * @param string $boundaryAlt
     * @return string
     */
    private function buildAlternativeBody(string $text, string $html, string $boundaryAlt): string
    {
        $body = '';

        $body .= '--' . $boundaryAlt . "\r\n";
        $body .= 'Content-Type: text/plain; charset=' . $this->charset . "\r\n";
        $body .= 'Content-Transfer-Encoding: quoted-printable' . "\r\n\r\n";
        $body .= quoted_printable_encode($text) . "\r\n";

        $body .= '--' . $boundaryAlt . "\r\n";
        $body .= 'Content-Type: text/html; charset=' . $this->charset . "\r\n";
        $body .= 'Content-Transfer-Encoding: quoted-printable' . "\r\n\r\n";
        $body .= quoted_printable_encode($html) . "\r\n";

        $body .= '--' . $boundaryAlt . "--\r\n";

        return $body;
    }

    /**
     * @param array $attachment
     * @return string
     */
    private function buildAttachmentPart(array $attachment): string
    {
        $path = (string)($attachment['path'] ?? '');
        if ($path === '' || !is_file($path)) {
            throw new InvalidArgumentException('Invalid attachment path: ' . $path);
        }

        $filename = (string)($attachment['name'] ?? basename($path));
        $mimeType = (string)($attachment['type'] ?? (function_exists('mime_content_type') ? (mime_content_type($path) ?: 'application/octet-stream') : 'application/octet-stream'));

        $data = file_get_contents($path);
        if ($data === false) {
            throw new RuntimeException('Could not read attachment: ' . $path);
        }

        $encodedName = $this->encodeHeader($filename);

        $part  = 'Content-Type: ' . $mimeType . '; name="' . $encodedName . '"' . "\r\n";
        $part .= 'Content-Disposition: attachment; filename="' . $encodedName . '"' . "\r\n";
        $part .= 'Content-Transfer-Encoding: base64' . "\r\n\r\n";
        $part .= chunk_split(base64_encode($data), 76, "\r\n");

        return $part;
    }

    /**
     * @param string $template
     * @param array $vars
     * @param bool $htmlEscape
     * @return string
     */
    private function renderTemplate(string $template, array $vars, bool $htmlEscape): string
    {
        return preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/',
            function (array $m) use ($vars, $htmlEscape) {
                $value = $this->resolvePath($vars, $m[1]);
                $value = is_scalar($value) || $value === null ? (string)$value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                return $htmlEscape
                    ? htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, $this->charset)
                    : $value;
            },
            $template
        ) ?? $template;
    }

    /**
     * @param array $vars
     * @param string $path
     * @return mixed
     */
    private function resolvePath(array $vars, string $path): mixed
    {
        $parts = explode('.', $path);
        $current = $vars;

        foreach ($parts as $part) {
            if (is_array($current) && array_key_exists($part, $current)) $current = $current[$part];
            else return '';
        }

        return $current;
    }

    /**
     * @param string $html
     * @return string
     */
    private function htmlToText(string $html): string
    {
        $html = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $html) ?? $html;
        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_SUBSTITUTE, $this->charset);
        $text = preg_replace("/[ \t]+\n/", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
        return trim($text);
    }

    /**
     * @param string|int $priority
     * @return int
     */
    private function normalizePriority(string|int $priority): int
    {
        if (is_int($priority))
            return max(1, min(5, $priority));

        $map = [
            'highest' => 1,
            'high'    => 2,
            'normal'  => 3,
            'low'     => 4,
            'lowest'  => 5,
        ];

        $priority = strtolower(trim($priority));
        return $map[$priority] ?? 3;
    }

    /**
     * @param int $priority
     * @return string
     */
    private function msPriority(int $priority): string
    {
        return match ($priority) {
            1, 2 => 'High',
            4, 5 => 'Low',
            default => 'Normal',
        };
    }

    /**
     * @param int $priority
     * @return string
     */
    private function importance(int $priority): string
    {
        return match ($priority) {
            1, 2 => 'High',
            4, 5 => 'Low',
            default => 'Normal',
        };
    }

    /**
     * @param string $value
     * @return string
     */
    private function encodeHeader(string $value): string
    {
        $value = $this->sanitizeHeaderValue($value);

        if (function_exists('mb_encode_mimeheader')) {
            return mb_encode_mimeheader($value, $this->charset, 'B', "\r\n");
        }

        return $value;
    }

    /**
     * @param string $email
     * @param string $name
     * @return string
     */
    private function formatAddress(string $email, string $name = ''): string
    {
        $email = $this->sanitizeEmail($email);

        if ($name === '')
            return $email;

        $name = $this->sanitizeHeaderValue($name);
        return '"' . addcslashes($this->encodeHeader($name), '"') . '" <' . $email . '>';
    }

    /**
     * @param string|array $list
     * @return array
     */
    private function normalizeAddressList(string|array $list): array
    {
        if (is_string($list))
            $list = array_filter(array_map('trim', explode(',', $list)));

        $result = [];
        foreach ($list as $item) {
            $item = trim((string)$item);
            if ($item !== '')
                $result[] = $item;
        }

        return $result;
    }

    /**
     * @param string $email
     * @return string
     */
    private function sanitizeEmail(string $email): string
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))
            throw new InvalidArgumentException('Invalid email: ' . $email);
        return $email;
    }

    /**
     * @param string $name
     * @return string
     */
    private function sanitizeHeaderName(string $name): string
    {
        return trim(preg_replace('/[^A-Za-z0-9\-]/', '', $name) ?? '');
    }

    /**
     * @param string $value
     * @return string
     */
    private function sanitizeHeaderValue(string $value): string
    {
        return trim(str_replace(["\r", "\n"], '', $value));
    }

    /**
     * @param string $email
     * @return string
     */
    private function extractDomain(string $email): string
    {
        $parts = explode('@', $email);
        return $parts[1] ?? 'localhost';
    }

    /**
     * @return void
     */
    private function initQueueTable(): void
    {
        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS mail_queue (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                recipient TEXT NOT NULL,
                subject TEXT NOT NULL,
                html_template TEXT NOT NULL,
                vars_json TEXT NOT NULL,
                options_json TEXT NOT NULL,
                priority INTEGER NOT NULL DEFAULT 3,
                status TEXT NOT NULL DEFAULT 'pending',
                attempts INTEGER NOT NULL DEFAULT 0,
                max_attempts INTEGER NOT NULL DEFAULT 3,
                next_run_at INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL,
                updated_at INTEGER NOT NULL,
                last_error TEXT NULL
            );
        SQL;

        $this->db->exec($sql);
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_mail_queue_status_run ON mail_queue(status, next_run_at, priority, created_at)');
    }

    /**
     * @param int $id
     * @param string $status
     * @param string|null $error
     * @param int|null $attempts
     * @return void
     */
    private function setQueueStatus(int $id, string $status, ?string $error = null, ?int $attempts = null): void
    {
        $stmt = $this->db->prepare(
            'UPDATE mail_queue
             SET status = :status,
                 last_error = :last_error,
                 attempts = COALESCE(:attempts, attempts),
                 updated_at = :updated_at
             WHERE id = :id'
        );

        $stmt->execute([
            ':status'     => $status,
            ':last_error' => $error,
            ':attempts'   => $attempts,
            ':updated_at' => time(),
            ':id'         => $id,
        ]);
    }

    /**
     * @param int $id
     * @param int $attempts
     * @param int $maxAttempts
     * @param string $error
     * @return void
     */
    private function retryOrFail(int $id, int $attempts, int $maxAttempts, string $error): void
    {
        $nextAttempts = $attempts + 1;
        $status = $nextAttempts >= $maxAttempts ? 'failed' : 'pending';
        $backoff = min(3600, 60 * (2 ** max(0, $attempts)));

        $stmt = $this->db->prepare(
            'UPDATE mail_queue
             SET status = :status,
                 attempts = :attempts,
                 next_run_at = :next_run_at,
                 last_error = :last_error,
                 updated_at = :updated_at
             WHERE id = :id'
        );

        $stmt->execute([
            ':status'      => $status,
            ':attempts'    => $nextAttempts,
            ':next_run_at' => time() + $backoff,
            ':last_error'  => $error,
            ':updated_at'  => time(),
            ':id'          => $id,
        ]);
    }
}