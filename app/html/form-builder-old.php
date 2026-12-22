<?php

class FormBuilderOld {

    public const MIME = [
        'html'  => 'text/html',
        'xhtml' => 'application/xhtml+xml',
        'text'  => 'text/plain',
        'md'    => 'text/markdown',
        'json'  => 'application/json',
        'csv'   => 'text/csv',
        'css'   => 'text/css',
        'js'    => 'application/javascript',
        'xml'   => 'application/xml',
        'svg'   => 'image/svg+xml',
        'bin'   => 'application/octet-stream',

        'jpg'   => 'image/jpeg',
        'jpeg'  => 'image/jpeg',
        'png'   => 'image/png',
        'gif'   => 'image/gif',
        'webp'  => 'image/webp',
        'ico'   => 'image/x-icon',
        'bmp'   => 'image/bmp',
        'tiff'  => 'image/tiff',

        'mp3'   => 'audio/mpeg',
        'wav'   => 'audio/wav',
        'ogg'   => 'audio/ogg',
        'm4a'   => 'audio/mp4',

        'mp4'   => 'video/mp4',
        'webm'  => 'video/webm',
        'ogv'   => 'video/ogg',

        'ttf'   => 'font/ttf',
        'otf'   => 'font/otf',
        'woff'  => 'font/woff',
        'woff2' => 'font/woff2',

        'pdf'   => 'application/pdf',
        'doc'   => 'application/msword',
        'docx'  => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls'   => 'application/vnd.ms-excel',
        'xlsx'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt'   => 'application/vnd.ms-powerpoint',
        'pptx'  => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',

        'zip'   => 'application/zip',
        'rar'   => 'application/vnd.rar',
        '7z'    => 'application/x-7z-compressed',
        'tar'   => 'application/x-tar',
        'gz'    => 'application/gzip',
    ];

    /**
     * @param string $name
     * @return string
     */
    public static function generateFormId(string $name): string
    {
        try { return $name . '_' . bin2hex(random_bytes(8)); }
        catch (Throwable $exception) { throw new RuntimeException('Cryptographically secure randomness unavailable.', 0, $exception); }
    }

    /*
    public static function createVertexForm(string $name, array $fields, string $buttonText, bool $csrf = true): string
    {
        Session::start();

        $formId = self::generateFormId($name);
        $needsMultipart = false;

        $esc = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        foreach ($fields as $field => $config) {

        }

        $html = '<form method="post"'
            . ($needsMultipart ? ' enctype="multipart/form-data"' : '')
            . ' novalidate'
            . ' data-advanced-form="1"'
            . ' data-form-id="' . $esc($formId) . '">';

        $html .= '<input type="hidden" name="__form_id" value="' . $esc($formId) . '">';

        if ($csrf) {
            $token = CSRF::generate($formId);
            $html .= '<input type="hidden" name="_csrf" value="' . $esc($token) . '">';
        }

        foreach ($fields as $field => $config) {
            $type = $config['type'] ?? 'text';
            $required = $config['required'] ?? false;
            $rules = $config['rules'] ?? [];
            $label = $config['label'] ?? '';
            $placeholder = $config['placeholder'] ?? '';
            $value = $config['value'] ?? '';

        }
    }
*/

    /**
     * @param string $name
     * @param array $fields
     * @param string $buttonText
     * @param bool $csrf
     * @return string
     */
    public static function createForm(string $name, array $fields, string $buttonText, bool $csrf = true): string
    {
        Session::start();

        $formId = self::generateFormId($name);
        $needsMultipart = false;

        $esc = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $buildMessage = static function (string $fieldLabel, string $type, string $rule): string {
            $pretty = $fieldLabel;

            if ($rule === 'required') {
                return "$pretty is required.";
            }

            if ($type === 'email' || $rule === 'email') {
                return "$pretty must be a valid email address.";
            }

            if ($type === 'url' || $rule === 'url') {
                return "$pretty must be a valid URL.";
            }

            if ($type === 'ip' || $rule === 'ip') {
                return "$pretty must be a valid IP address.";
            }

            if ($type === 'ipv4' || $rule === 'ipv4') {
                return "$pretty must be a valid IPv4 address.";
            }

            if ($type === 'ipv6' || $rule === 'ipv6') {
                return "$pretty must be a valid IPv6 address.";
            }

            if ($type === 'integer' || $rule === 'integer') {
                return "$pretty must be an integer.";
            }

            if ($type === 'number' || $type === 'float' || $rule === 'number' || $rule === 'float') {
                return "$pretty must be a valid number.";
            }

            if ($type === 'date' || $rule === 'date') {
                return "$pretty must be a valid date.";
            }

            if ($type === 'datetime-local' || $rule === 'datetime-local') {
                return "$pretty must be a valid date and time.";
            }

            if ($type === 'time' || $rule === 'time') {
                return "$pretty must be a valid time.";
            }

            if ($type === 'boolean' || $rule === 'boolean') {
                return "$pretty must be true or false.";
            }

            if ($type === 'alpha' || $rule === 'alpha') {
                return "$pretty may contain letters only.";
            }

            if ($type === 'alnum' || $rule === 'alnum') {
                return "$pretty may contain letters and numbers only.";
            }

            if ($type === 'slug' || $rule === 'slug') {
                return "$pretty must be a valid slug.";
            }

            if ($type === 'uuid' || $rule === 'uuid') {
                return "$pretty must be a valid UUID.";
            }

            if ($rule === 'lowercase') {
                return "$pretty must be lowercase.";
            }

            if ($rule === 'uppercase') {
                return "$pretty must be uppercase.";
            }

            if (str_starts_with($rule, 'min:')) {
                $n = substr($rule, 4);
                return "$pretty must be at least $n.";
            }

            if (str_starts_with($rule, 'max:')) {
                $n = substr($rule, 4);
                return "$pretty must be at most $n.";
            }

            if (str_starts_with($rule, 'len:')) {
                $range = substr($rule, 4);
                return "$pretty must have a valid length ($range).";
            }

            if (str_starts_with($rule, 'between:')) {
                $range = substr($rule, 8);
                return "$pretty must be between $range.";
            }

            if (str_starts_with($rule, 'regex:')) {
                return "$pretty has an invalid format.";
            }

            if (str_starts_with($rule, 'in:')) {
                return "$pretty contains an invalid value.";
            }

            if (str_starts_with($rule, 'not_in:')) {
                return "$pretty contains a forbidden value.";
            }

            if (str_starts_with($rule, 'starts_with:')) {
                return "$pretty must start with an allowed value.";
            }

            if (str_starts_with($rule, 'ends_with:')) {
                return "$pretty must end with an allowed value.";
            }

            if (str_starts_with($rule, 'same:')) {
                return "$pretty must match the other field.";
            }

            if ($type === 'file') {
                if (str_starts_with($rule, 'ext:')) {
                    return "$pretty has an invalid file extension.";
                }

                if (str_starts_with($rule, 'mime:')) {
                    return "$pretty has an invalid file type.";
                }

                if (str_starts_with($rule, 'min_bytes:')) {
                    return "$pretty is too small.";
                }

                if (str_starts_with($rule, 'max_bytes:')) {
                    return "$pretty is too large.";
                }

                return "$pretty is not a valid file.";
            }

            return "$pretty is invalid.";
        };

        foreach ($fields as $field => $config) {
            $type = 'text';
            $required = false;
            $rules = [];
            $label = (string) $field;
            $attrs = [];
            $placeholder = '';
            $value = '';
            $multiple = false;

            if (is_array($config) && array_is_list($config)) {
                $type = (string) ($config[0] ?? 'text');
                $required = (bool) ($config[1] ?? false);
                $rules = (array) ($config[2] ?? []);
            } elseif (is_array($config)) {
                $label = (string) ($config['label'] ?? $field);
                $type = (string) ($config['type'] ?? 'text');
                $required = (bool) ($config['required'] ?? false);
                $rules = (array) ($config['rules'] ?? []);
                $attrs = (array) ($config['attrs'] ?? []);
                $placeholder = (string) ($config['placeholder'] ?? '');
                $value = (string) ($config['value'] ?? '');
                $multiple = (bool) ($config['multiple'] ?? false);
            }

            if ($type === 'file') {
                $needsMultipart = true;
            }
        }

        $html = '<form method="post"'
            . ($needsMultipart ? ' enctype="multipart/form-data"' : '')
            . ' novalidate'
            . ' data-advanced-form="1"'
            . ' data-form-id="' . $esc($formId) . '">';

        $html .= '<input type="hidden" name="__form_id" value="' . $esc($formId) . '">';

        if ($csrf) {
            $token = CSRF::generate($formId);
            $html .= '<input type="hidden" name="_csrf" value="' . $esc($token) . '">';
        }

        foreach ($fields as $field => $config) {
            $type = 'text';
            $required = false;
            $rules = [];
            $label = (string) $field;
            $attrs = [];
            $placeholder = '';
            $value = '';
            $multiple = false;

            if (is_array($config) && array_is_list($config)) {
                $type = (string) ($config[0] ?? 'text');
                $required = (bool) ($config[1] ?? false);
                $rules = (array) ($config[2] ?? []);
            } elseif (is_array($config)) {
                $label = (string) ($config['label'] ?? $field);
                $type = (string) ($config['type'] ?? 'text');
                $required = (bool) ($config['required'] ?? false);
                $rules = (array) ($config['rules'] ?? []);
                $attrs = (array) ($config['attrs'] ?? []);
                $placeholder = (string) ($config['placeholder'] ?? '');
                $autocomplete = (string) ($config['autocomplete'] ?? '');
                $value = (string) ($config['value'] ?? '');
                $multiple = (bool) ($config['multiple'] ?? false);
            }

            $messages = [
                'required' => $buildMessage($label, $type, 'required'),
            ];

            $accept = '';
            foreach ($rules as $rule) {
                if (!is_string($rule) || $rule === '') {
                    continue;
                }

                $messages[$rule] = $buildMessage($label, $type, $rule);

                if ($type === 'file' && str_starts_with($rule, 'mime:')) {
                    $parts = array_map('trim', explode(',', substr($rule, 5)));
                    $mimes = [];

                    foreach ($parts as $part) {
                        $part = strtolower($part);
                        if ($part === '') continue;
                        $mimes[] = self::MIME[$part] ?? $part;
                    }

                    if ($mimes) {
                        $accept = implode(',', array_unique($mimes));
                    }
                }

                if ($type === 'file' && str_starts_with($rule, 'ext:')) {
                    $parts = array_map('trim', explode(',', substr($rule, 4)));
                    $exts = [];

                    foreach ($parts as $part) {
                        $part = strtolower(ltrim($part, '.'));
                        if ($part !== '') {
                            $exts[] = '.' . $part;
                        }
                    }

                    if ($exts) {
                        $accept = implode(',', array_unique($exts));
                    }
                }
            }

            $id = $formId . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string) $field);

            $attrString = '';
            foreach ($attrs as $k => $v) {
                if ($v === true) {
                    $attrString .= ' ' . $esc($k);
                } elseif ($v !== false && $v !== null) {
                    $attrString .= ' ' . $esc($k) . '="' . $esc($v) . '"';
                }
            }

            $html .= '<div class="form-field" data-field-wrapper="' . $esc($field) . '">';

            if ($type !== 'checkbox')
                $html .= '<label for="' . $esc($id) . '">' . $esc($label) . '</label>';

            if ($type === 'textarea') {
                $html .= '<textarea'
                    . ' id="' . $esc($id) . '"'
                    . ' name="' . $esc($field) . '"'
                    . ' data-field-type="' . $esc($type) . '"'
                    . ' data-required="' . ($required ? '1' : '0') . '"'
                    . ' data-rules="' . $esc(json_encode(array_values($rules), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"'
                    . ' data-messages="' . $esc(json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"'
                    . ($placeholder !== '' ? ' placeholder="' . $esc($placeholder) . '"' : '')
                    . $attrString
                    . '>'
                    . $esc($value)
                    . '</textarea>';
            } elseif ($type === 'file') {
                $html .= '<input'
                    . ' id="' . $esc($id) . '"'
                    . ' name="' . $esc($field) . '"'
                    . ' type="file"'
                    . ' data-field-type="' . $esc($type) . '"'
                    . ' data-required="' . ($required ? '1' : '0') . '"'
                    . ' data-rules="' . $esc(json_encode(array_values($rules), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"'
                    . ' data-messages="' . $esc(json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"'
                    . ($multiple ? ' multiple' : '')
                    . ($accept !== '' ? ' accept="' . $esc($accept) . '"' : '')
                    . $attrString
                    . '>';
            } elseif ($type === 'checkbox') {
                $html .= '<input'
                    . ' id="' . $esc($id) . '"'
                    . ' name="' . $esc($field) . '"'
                    . ' type="checkbox"'
                    . ' data-field-type="' . $esc($type) . '"'
                    . ' data-required="' . ($required ? '1' : '0') . '"'
                    . ' data-rules="' . $esc(json_encode(array_values($rules), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"'
                    . ' data-messages="' . $esc(json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"'
                    . ($autocomplete !== '' ? 'autocomplete="' . $esc($autocomplete) . '"' : '')
                    . ($placeholder !== '' ? ' placeholder="' . $esc($placeholder) . '"' : '')
                    . ($value !== '' ? ' value="' . $esc($value) . '"' : '')
                    . $attrString
                    . '>'
                    . '<label for="' . $esc($id) . '">' . $esc($placeholder) . '</label>';
            }
            else {
                $html .= '<input'
                    . ' id="' . $esc($id) . '"'
                    . ' name="' . $esc($field) . '"'
                    . ' type="' . $esc($type) . '"'
                    . ' data-field-type="' . $esc($type) . '"'
                    . ' data-required="' . ($required ? '1' : '0') . '"'
                    . ' data-rules="' . $esc(json_encode(array_values($rules), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"'
                    . ' data-messages="' . $esc(json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"'
                    . ($autocomplete !== '' ? 'autocomplete="' . $esc($autocomplete) . '"' : '')
                    . ($placeholder !== '' ? ' placeholder="' . $esc($placeholder) . '"' : '')
                    . ($value !== '' ? ' value="' . $esc($value) . '"' : '')
                    . $attrString
                    . '>';
            }

            $html .= '<small class="form-error" data-error-for="' . $esc($field) . '" aria-live="polite"></small>';
            $html .= '</div>';
        }

        $html .= '<button type="submit">' . $esc($buttonText) . '</button>';
        $html .= '</form>';

        return $html;
    }

    /**
     * @param mixed $value
     * @param string $type
     * @param bool $required
     * @param array $rules
     * @param string $field
     * @param array $allValues
     * @return array|string[]
     */
    public static function validateFormValue(mixed $value, string $type, bool $required, array $rules, string $field = '', array $allValues = []): array
    {
        $errors = [];
        $isEmpty = $value === null || $value === '' || $value === [];

        $ruleList = [];
        foreach ($rules as $rule)
            if (is_string($rule) && $rule !== '')
                $ruleList[] = $rule;

        if ($required && $isEmpty)
            return ['Required field'];

        if ($isEmpty)
            return [];


        $rawValue = $value;
        $stringValue = is_string($value) ? trim($value) : (string) $value;

        $strlen = static function (string $v): int {
            return function_exists('mb_strlen') ? mb_strlen($v) : strlen($v);
        };

        $isNumber = static function ($v): bool {
            return is_int($v) || is_float($v) || (is_string($v) && is_numeric($v));
        };

        $parseList = static function (string $rule, string $prefix): array {
            return array_map('trim', explode(',', substr($rule, strlen($prefix))));
        };

        if (in_array('trim', $ruleList, true) && is_string($value))
            $stringValue = trim($stringValue);

        if (in_array('strip_tags', $ruleList, true) && is_string($value))
            $stringValue = strip_tags($stringValue);

        if ($type === 'email' || in_array('email', $ruleList, true))
            if (!filter_var($stringValue, FILTER_VALIDATE_EMAIL))
                $errors[] = 'Invalid email';


        if ($type === 'url' || in_array('url', $ruleList, true))
            if (!filter_var($stringValue, FILTER_VALIDATE_URL))
                $errors[] = 'Invalid URL';

        if ($type === 'ip' || in_array('ip', $ruleList, true))
            if (!filter_var($stringValue, FILTER_VALIDATE_IP))
                $errors[] = 'Invalid IP address';

        if ($type === 'ipv4' || in_array('ipv4', $ruleList, true))
            if (!filter_var($stringValue, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4))
                $errors[] = 'Invalid IPv4 address';

        if ($type === 'ipv6' || in_array('ipv6', $ruleList, true))
            if (!filter_var($stringValue, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6))
                $errors[] = 'Invalid IPv6 address';

        if ($type === 'boolean' || $type === 'checkbox' || in_array('boolean', $ruleList, true))
            if (filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) === null)
                $errors[] = 'Invalid boolean value';

        if ($type === 'number' || $type === 'integer' || $type === 'float' || $isNumber($rawValue)) {
            if (!$isNumber($rawValue)) {
                $errors[] = 'Must be numeric';
            } else {
                $numeric = $rawValue + 0;

                if ($type === 'integer' && filter_var($rawValue, FILTER_VALIDATE_INT) === false) {
                    $errors[] = 'Must be an integer';
                }

                foreach ($ruleList as $rule) {
                    if (str_starts_with($rule, 'min:')) {
                        $min = (float) substr($rule, 4);
                        if ($numeric < $min) {
                            $errors[] = "Min $min";
                        }
                    }

                    if (str_starts_with($rule, 'max:')) {
                        $max = (float) substr($rule, 4);
                        if ($numeric > $max) {
                            $errors[] = "Max $max";
                        }
                    }

                    if (str_starts_with($rule, 'between:')) {
                        [$min, $max] = array_map('floatval', explode(',', substr($rule, 8)) + [0, 0]);
                        if ($numeric < $min || $numeric > $max) {
                            $errors[] = "Must be between $min and $max";
                        }
                    }
                }
            }
        } else {
            $len = $strlen($stringValue);

            foreach ($ruleList as $rule) {
                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if ($len < $min) {
                        $errors[] = "Minimum length $min";
                    }
                }

                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if ($len > $max) {
                        $errors[] = "Maximum length $max";
                    }
                }

                if (str_starts_with($rule, 'len:')) {
                    $range = array_map('intval', explode(',', substr($rule, 4)) + [0, 0]);
                    [$min, $max] = $range;
                    if ($len < $min || $len > $max) {
                        $errors[] = "Length must be between $min and $max";
                    }
                }

                if (str_starts_with($rule, 'regex:')) {
                    $pattern = substr($rule, 6);
                    if (@preg_match($pattern, '') === false || !preg_match($pattern, $stringValue)) {
                        $errors[] = 'Invalid format';
                    }
                }

                if (str_starts_with($rule, 'in:')) {
                    $allowed = $parseList($rule, 'in:');
                    if (!in_array($stringValue, $allowed, true)) {
                        $errors[] = 'Invalid choice';
                    }
                }

                if (str_starts_with($rule, 'not_in:')) {
                    $blocked = $parseList($rule, 'not_in:');
                    if (in_array($stringValue, $blocked, true)) {
                        $errors[] = 'Invalid choice';
                    }
                }

                if (str_starts_with($rule, 'starts_with:')) {
                    $prefixes = $parseList($rule, 'starts_with:');
                    $ok = false;
                    foreach ($prefixes as $prefix) {
                        if ($prefix !== '' && str_starts_with($stringValue, $prefix)) {
                            $ok = true;
                            break;
                        }
                    }
                    if (!$ok) {
                        $errors[] = 'Invalid prefix';
                    }
                }

                if (str_starts_with($rule, 'ends_with:')) {
                    $suffixes = $parseList($rule, 'ends_with:');
                    $ok = false;
                    foreach ($suffixes as $suffix) {
                        if ($suffix !== '' && str_ends_with($stringValue, $suffix)) {
                            $ok = true;
                            break;
                        }
                    }
                    if (!$ok) {
                        $errors[] = 'Invalid suffix';
                    }
                }

                if (str_starts_with($rule, 'same:')) {
                    $other = substr($rule, 5);
                    if (!array_key_exists($other, $allValues) || (string) $allValues[$other] !== (string) $rawValue) {
                        $errors[] = "Must match $other";
                    }
                }

                if ($rule === 'alpha' && !preg_match('/^[\p{L}\s]+$/u', $stringValue)) {
                    $errors[] = 'Only letters allowed';
                }

                if ($rule === 'alnum' && !preg_match('/^[\p{L}\p{N}\s]+$/u', $stringValue)) {
                    $errors[] = 'Only letters and numbers allowed';
                }

                if ($rule === 'slug' && !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $stringValue)) {
                    $errors[] = 'Invalid slug';
                }

                if ($rule === 'uuid' && !preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[1-8][0-9a-fA-F]{3}-[89abAB][0-9a-fA-F]{3}-[0-9a-fA-F]{12}$/', $stringValue)) {
                    $errors[] = 'Invalid UUID';
                }

                if ($rule === 'lowercase' && $stringValue !== mb_strtolower($stringValue)) {
                    $errors[] = 'Must be lowercase';
                }

                if ($rule === 'uppercase' && $stringValue !== mb_strtoupper($stringValue)) {
                    $errors[] = 'Must be uppercase';
                }
            }
        }

        if ($type === 'date' && strtotime($stringValue) === false) {
            $errors[] = 'Invalid date';
        }

        if ($type === 'datetime-local' && date_create($stringValue) === false) {
            $errors[] = 'Invalid date/time';
        }

        if ($type === 'time' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $stringValue)) {
            $errors[] = 'Invalid time';
        }

        if ($type === 'file') {
            if (!is_array($value) || !isset($value['error'])) {
                $errors[] = 'Invalid file upload';
                return $errors;
            }

            if ($value['error'] !== UPLOAD_ERR_OK) {
                $errors[] = match ($value['error']) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File too large',
                    UPLOAD_ERR_PARTIAL => 'Partial upload',
                    UPLOAD_ERR_NO_FILE => $required ? 'File is required' : 'No file uploaded',
                    default => 'Upload failed',
                };

                return $errors;
            }

            $size = (int) ($value['size'] ?? 0);
            $tmp = (string) ($value['tmp_name'] ?? '');
            $name = (string) ($value['name'] ?? '');

            foreach ($ruleList as $rule) {
                if (str_starts_with($rule, 'min_bytes:')) {
                    $min = (int) substr($rule, 10);
                    if ($size < $min) {
                        $errors[] = "File must be at least {$min} bytes";
                    }
                }

                if (str_starts_with($rule, 'max_bytes:')) {
                    $max = (int) substr($rule, 10);
                    if ($size > $max) {
                        $errors[] = "File must be at most {$max} bytes";
                    }
                }

                if (str_starts_with($rule, 'ext:')) {
                    $allowedExts = array_map('strtolower', $parseList($rule, 'ext:'));
                    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    if ($ext === '' || !in_array($ext, $allowedExts, true)) {
                        $errors[] = 'Invalid file extension';
                    }
                }

                if (str_starts_with($rule, 'mime:')) {
                    $allowed = $parseList($rule, 'mime:');
                    $allowedMimes = [];

                    foreach ($allowed as $allowedItem) {
                        $allowedItem = strtolower($allowedItem);
                        $allowedMimes[] = self::MIME[$allowedItem] ?? $allowedItem;
                    }

                    $detected = null;
                    if ($tmp !== '' && is_file($tmp) && function_exists('finfo_open')) {
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        if ($finfo !== false) {
                            $detected = finfo_file($finfo, $tmp) ?: null;
                            finfo_close($finfo);
                        }
                    }

                    if ($detected === null) {
                        $detected = $value['type'] ?? null;
                    }

                    if ($detected === null || !in_array($detected, $allowedMimes, true)) {
                        $errors[] = 'Invalid file type';
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * @param array $fields
     * @param bool $csrf
     * @return array
     */
    public static function processForm(array $fields, bool $csrf = true): array
    {
        Session::start();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return ['ok' => false, 'errors' => ['Invalid method']];
        }

        $formId = $_POST['__form_id'] ?? null;
        if (!$formId) {
            return ['ok' => false, 'errors' => ['Missing form ID']];
        }

        if ($csrf) {
            $token = $_POST['_csrf'] ?? null;
            if (!CSRF::validate((string) $formId, $token)) {
                return ['ok' => false, 'errors' => ['CSRF validation failed']];
            }
        }

        $errors = [];
        $clean = [];

        foreach ($fields as $field => $config) {
            $type = 'text';
            $required = false;
            $rules = [];

            if (is_array($config) && array_is_list($config)) {
                $type = (string) ($config[0] ?? 'text');
                $required = (bool) ($config[1] ?? false);
                $rules = (array) ($config[2] ?? []);
            } elseif (is_array($config)) {
                $type = (string) ($config['type'] ?? 'text');
                $required = (bool) ($config['required'] ?? false);
                $rules = (array) ($config['rules'] ?? []);
            }

            if ($type === 'file') {
                $value = $_FILES[$field] ?? null;
            } else {
                $value = $_POST[$field] ?? null;
            }

            $fieldErrors = self::validateFormValue($value, $type, $required, $rules, (string) $field, $_POST);

            if ($fieldErrors) {
                $errors[$field] = $fieldErrors;
                continue;
            }

            if ($type === 'file') {
                $clean[$field] = $value;
            } elseif (is_string($value)) {
                $clean[$field] = trim($value);
            } else {
                $clean[$field] = $value;
            }
        }

        return [
            'ok' => empty($errors),
            'data' => $clean,
            'errors' => $errors
        ];
    }

}
