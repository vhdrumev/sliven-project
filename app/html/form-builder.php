<?php

class FormBuilder
{
    public const MIME = [
        'html' => 'text/html',
        'xhtml' => 'application/xhtml+xml',
        'text' => 'text/plain',
        'md' => 'text/markdown',
        'json' => 'application/json',
        'csv' => 'text/csv',
        'css' => 'text/css',
        'js' => 'application/javascript',
        'xml' => 'application/xml',
        'svg' => 'image/svg+xml',
        'bin' => 'application/octet-stream',

        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'bmp' => 'image/bmp',
        'tiff' => 'image/tiff',

        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg',
        'm4a' => 'audio/mp4',

        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'ogv' => 'video/ogg',

        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',

        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',

        'zip' => 'application/zip',
        'rar' => 'application/vnd.rar',
        '7z' => 'application/x-7z-compressed',
        'tar' => 'application/x-tar',
        'gz' => 'application/gzip',
    ];

    public const INPUT_TYPES = [
        'hidden',
        'text',
        'search',
        'email',
        'password',
        'tel',
        'url',
        'number',
        'range',
        'date',
        'datetime-local',
        'month',
        'week',
        'time',
        'color',
        'file',
        'checkbox',
        'radio',
        'button',
        'submit',
        'reset',
        'image',
    ];

    public static function generateFormId(string $name): string
    {
        try {
            return $name . '_' . bin2hex(random_bytes(8));
        } catch (Throwable $exception) {
            throw new RuntimeException('Cryptographically secure randomness unavailable.', 0, $exception);
        }
    }

    public static function createVertexForm(string $name, array $fields, string $buttonText, bool $csrf = true): string
    {
        return self::createForm($name, $fields, $buttonText, $csrf);
    }

    private static function normalizeField(string $field, mixed $config): array
    {
        $defaults = [
            'type' => 'text',
            'label' => $field,
            'required' => false,
            'rules' => [],
            'messages' => [],
            'attrs' => [],
            'placeholder' => '',
            'value' => '',
            'options' => [],
            'multiple' => false,
            'checked' => false,
            'selected' => false,
            'autocomplete' => null,
            'autofocus' => false,
            'disabled' => false,
            'readonly' => false,
            'min' => null,
            'max' => null,
            'step' => null,
            'minlength' => null,
            'maxlength' => null,
            'size' => null,
            'pattern' => null,
            'accept' => null,
            'rows' => null,
            'cols' => null,
            'wrap' => null,
        ];

        if (is_array($config) && array_is_list($config)) {
            $defaults['type'] = (string) ($config[0] ?? 'text');
            $defaults['required'] = (bool) ($config[1] ?? false);
            $defaults['rules'] = (array) ($config[2] ?? []);
            return $defaults;
        }

        if (!is_array($config)) {
            return $defaults;
        }

        foreach ($defaults as $key => $default) {
            if (array_key_exists($key, $config)) {
                $defaults[$key] = $config[$key];
            }
        }

        return $defaults;
    }

    private static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function buildAttributes(array $attrs): string
    {
        $html = '';

        foreach ($attrs as $key => $value) {
            $key = (string) $key;

            if ($key === '') {
                continue;
            }

            if ($value === true) {
                $html .= ' ' . self::escape($key);
            } elseif ($value !== false && $value !== null) {
                $html .= ' ' . self::escape($key) . '="' . self::escape($value) . '"';
            }
        }

        return $html;
    }

    private static function buildMessage(string $fieldLabel, string $type, string $rule): string
    {
        if ($rule === 'required') {
            return "$fieldLabel is required.";
        }

        if ($type === 'email' || $rule === 'email') {
            return "$fieldLabel must be a valid email address.";
        }

        if ($type === 'url' || $rule === 'url') {
            return "$fieldLabel must be a valid URL.";
        }

        if ($type === 'ip' || $rule === 'ip') {
            return "$fieldLabel must be a valid IP address.";
        }

        if ($type === 'ipv4' || $rule === 'ipv4') {
            return "$fieldLabel must be a valid IPv4 address.";
        }

        if ($type === 'ipv6' || $rule === 'ipv6') {
            return "$fieldLabel must be a valid IPv6 address.";
        }

        if ($type === 'integer' || $rule === 'integer') {
            return "$fieldLabel must be an integer.";
        }

        if ($type === 'number' || $type === 'float' || $rule === 'number' || $rule === 'float') {
            return "$fieldLabel must be a valid number.";
        }

        if ($type === 'date' || $rule === 'date') {
            return "$fieldLabel must be a valid date.";
        }

        if ($type === 'datetime-local' || $rule === 'datetime-local') {
            return "$fieldLabel must be a valid date and time.";
        }

        if ($type === 'month' || $rule === 'month') {
            return "$fieldLabel must be a valid month.";
        }

        if ($type === 'week' || $rule === 'week') {
            return "$fieldLabel must be a valid week.";
        }

        if ($type === 'time' || $rule === 'time') {
            return "$fieldLabel must be a valid time.";
        }

        if ($type === 'boolean' || $type === 'checkbox' || $rule === 'boolean') {
            return "$fieldLabel must be true or false.";
        }

        if ($type === 'alpha' || $rule === 'alpha') {
            return "$fieldLabel may contain letters only.";
        }

        if ($type === 'alnum' || $rule === 'alnum') {
            return "$fieldLabel may contain letters and numbers only.";
        }

        if ($type === 'slug' || $rule === 'slug') {
            return "$fieldLabel must be a valid slug.";
        }

        if ($type === 'uuid' || $rule === 'uuid') {
            return "$fieldLabel must be a valid UUID.";
        }

        if ($rule === 'lowercase') {
            return "$fieldLabel must be lowercase.";
        }

        if ($rule === 'uppercase') {
            return "$fieldLabel must be uppercase.";
        }

        if (str_starts_with($rule, 'min:')) {
            return "$fieldLabel must be at least " . substr($rule, 4) . ".";
        }

        if (str_starts_with($rule, 'max:')) {
            return "$fieldLabel must be at most " . substr($rule, 4) . ".";
        }

        if (str_starts_with($rule, 'len:')) {
            return "$fieldLabel must have a valid length (" . substr($rule, 4) . ").";
        }

        if (str_starts_with($rule, 'between:')) {
            return "$fieldLabel must be between " . substr($rule, 8) . ".";
        }

        if (str_starts_with($rule, 'regex:')) {
            return "$fieldLabel has an invalid format.";
        }

        if (str_starts_with($rule, 'in:')) {
            return "$fieldLabel contains an invalid value.";
        }

        if (str_starts_with($rule, 'not_in:')) {
            return "$fieldLabel contains a forbidden value.";
        }

        if (str_starts_with($rule, 'starts_with:')) {
            return "$fieldLabel must start with an allowed value.";
        }

        if (str_starts_with($rule, 'ends_with:')) {
            return "$fieldLabel must end with an allowed value.";
        }

        if (str_starts_with($rule, 'same:')) {
            return "$fieldLabel must match the other field.";
        }

        if (str_starts_with($rule, 'different:')) {
            return "$fieldLabel must be different from the other field.";
        }

        if ($type === 'file') {
            if (str_starts_with($rule, 'ext:')) {
                return "$fieldLabel has an invalid file extension.";
            }

            if (str_starts_with($rule, 'mime:')) {
                return "$fieldLabel has an invalid file type.";
            }

            if (str_starts_with($rule, 'min_bytes:')) {
                return "$fieldLabel is too small.";
            }

            if (str_starts_with($rule, 'max_bytes:')) {
                return "$fieldLabel is too large.";
            }

            return "$fieldLabel is not a valid file.";
        }

        return "$fieldLabel is invalid.";
    }

    private static function parseList(string $rule, string $prefix): array
    {
        $value = substr($rule, strlen($prefix));

        if ($value === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), static fn($item) => $item !== ''));
    }

    public static function createForm(string $name, array $fields, string $buttonText, bool $csrf = true): string
    {
        Session::start();

        $formId = self::generateFormId($name);
        $needsMultipart = false;
        $normalizedFields = [];

        foreach ($fields as $field => $config) {
            if (is_array($config) && ($config['type'] ?? null) === 'custom') {
                $normalizedFields[$field] = [
                    'type' => 'custom',
                    'label' => (string) ($config['label'] ?? ''),
                    'html' => (string) ($config['html'] ?? ''),
                    'render' => $config['render'] ?? null,
                ];

                continue;
            }

            $normalizedFields[$field] = self::normalizeField((string) $field, $config);

            if ($normalizedFields[$field]['type'] === 'file') {
                $needsMultipart = true;
            }
        }

        $html = '<form method="post"'
            . ($needsMultipart ? ' enctype="multipart/form-data"' : '')
            . ' novalidate data-advanced-form="1"'
            . ' data-form-id="' . self::escape($formId) . '">';

        $html .= '<input type="hidden" name="__form_id" value="' . self::escape($formId) . '">';

        if ($csrf) {
            $token = CSRF::generate($formId);
            $html .= '<input type="hidden" name="_csrf" value="' . self::escape($token) . '">';
        }

        foreach ($normalizedFields as $field => $config) {
            $type = strtolower((string) $config['type']);

            if ($type === 'custom') {
                $html .= '<div class="form-field form-field-custom" data-field-wrapper="' . self::escape($field) . '">';

                if ($config['label'] !== '') {
                    $html .= '<span class="form-legend">' . self::escape($config['label']) . '</span>';
                }

                if (is_callable($config['render'])) {
                    $html .= (string) ($config['render'])($field, $formId);
                } else {
                    $html .= $config['html'];
                }

                $html .= '<small class="form-error" data-error-for="' . self::escape($field) . '" aria-live="polite"></small>';
                $html .= '</div>';

                continue;
            }

            $label = (string) $config['label'];
            $required = (bool) $config['required'];
            $rules = array_values((array) $config['rules']);
            $messages = (array) $config['messages'];
            $attrs = (array) $config['attrs'];
            $placeholder = (string) $config['placeholder'];
            $value = $config['value'];
            $options = (array) $config['options'];
            $multiple = (bool) $config['multiple'];
            $checked = (bool) $config['checked'];

            $id = $formId . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string) $field);

            if (!in_array($type, ['textarea', 'select', 'radio'], true) && !in_array($type, self::INPUT_TYPES, true)) {
                throw new InvalidArgumentException("Unsupported form input type: {$type}");
            }

            $messageMap = [];

            if ($required) {
                $messageMap['required'] = $messages['required']
                    ?? self::buildMessage($label, $type, 'required');
            }

            foreach ($rules as $rule) {
                if (!is_string($rule) || $rule === '') {
                    continue;
                }

                $messageMap[$rule] = $messages[$rule]
                    ?? self::buildMessage($label, $type, $rule);
            }

            $fieldAttrs = $attrs;
            $fieldAttrs['id'] = $id;
            $fieldAttrs['name'] = $field;
            $fieldAttrs['data-field-type'] = $type;
            $fieldAttrs['data-required'] = $required ? '1' : '0';
            $fieldAttrs['data-rules'] = json_encode($rules, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $fieldAttrs['data-messages'] = json_encode($messageMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            if ($placeholder !== '') {
                $fieldAttrs['placeholder'] = $placeholder;
            }

            if ($config['autocomplete'] !== null && $config['autocomplete'] !== '') {
                $fieldAttrs['autocomplete'] = $config['autocomplete'];
            }

            foreach (['min', 'max', 'step', 'minlength', 'maxlength', 'size', 'pattern', 'accept', 'rows', 'cols', 'wrap'] as $attribute) {
                if ($config[$attribute] !== null && $config[$attribute] !== '') {
                    $fieldAttrs[$attribute] = $config[$attribute];
                }
            }

            if ($config['autofocus']) {
                $fieldAttrs['autofocus'] = true;
            }

            if ($config['disabled']) {
                $fieldAttrs['disabled'] = true;
            }

            if ($config['readonly'] && !in_array($type, ['file', 'select', 'checkbox', 'radio'], true)) {
                $fieldAttrs['readonly'] = true;
            }

            if ($required && $type !== 'hidden') {
                $fieldAttrs['required'] = true;
            }

            $html .= '<div class="form-field" data-field-wrapper="' . self::escape($field) . '">';

            if ($type === 'radio') {
                if ($options) {
                    $groupLabelId = $id . '_label';
                    $html .= '<span class="form-legend" id="' . self::escape($groupLabelId) . '">' . self::escape($label) . '</span>';
                }
            } elseif (!in_array($type, ['hidden', 'checkbox'], true)) {
                $html .= '<label for="' . self::escape($id) . '">' . self::escape($label) . '</label>';
            }

            if ($type === 'textarea') {
                $html .= '<textarea' . self::buildAttributes($fieldAttrs) . '>'
                    . self::escape($value)
                    . '</textarea>';
            } elseif ($type === 'select') {
                if ($multiple) {
                    $fieldAttrs['multiple'] = true;
                    $fieldAttrs['name'] = $field . '[]';
                }

                $html .= '<select' . self::buildAttributes($fieldAttrs) . '>';

                foreach ($options as $optionValue => $option) {
                    $optionAttrs = [];
                    $optionLabel = $option;

                    if (is_array($option)) {
                        $optionLabel = $option['label'] ?? $optionValue;

                        if (($option['disabled'] ?? false) === true) {
                            $optionAttrs['disabled'] = true;
                        }

                        if (($option['selected'] ?? false) === true) {
                            $optionAttrs['selected'] = true;
                        }

                        if (isset($option['attrs']) && is_array($option['attrs'])) {
                            $optionAttrs = array_replace($optionAttrs, $option['attrs']);
                        }
                    }

                    $selected = false;

                    if (is_array($value)) {
                        $selected = in_array((string) $optionValue, array_map('strval', $value), true);
                    } else {
                        $selected = (string) $optionValue === (string) $value;
                    }

                    if ($selected) {
                        $optionAttrs['selected'] = true;
                    }

                    $optionAttrs['value'] = $optionValue;

                    $html .= '<option' . self::buildAttributes($optionAttrs) . '>'
                        . self::escape($optionLabel)
                        . '</option>';
                }

                $html .= '</select>';
            } elseif ($type === 'radio' && $options) {
                $html .= '<div class="form-radio-group" role="radiogroup" aria-labelledby="' . self::escape($groupLabelId) . '">';

                foreach ($options as $optionValue => $option) {
                    $optionLabel = $option;
                    $optionDisabled = false;
                    $optionChecked = false;

                    if (is_array($option)) {
                        $optionLabel = $option['label'] ?? $optionValue;
                        $optionDisabled = (bool) ($option['disabled'] ?? false);
                        $optionChecked = (bool) ($option['checked'] ?? false);
                    }

                    $radioId = $id . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string) $optionValue);

                    $radioAttrs = $attrs;
                    $radioAttrs['id'] = $radioId;
                    $radioAttrs['name'] = $field;
                    $radioAttrs['type'] = 'radio';
                    $radioAttrs['value'] = $optionValue;
                    $radioAttrs['class'] = trim(($radioAttrs['class'] ?? '') . ' form-radio-input');
                    $radioAttrs['data-field-type'] = 'radio';
                    $radioAttrs['data-required'] = $required ? '1' : '0';
                    $radioAttrs['data-rules'] = json_encode($rules, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                    $radioAttrs['data-messages'] = json_encode($messageMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

                    if ($optionChecked || (string) $value === (string) $optionValue) {
                        $radioAttrs['checked'] = true;
                    }

                    if ($optionDisabled) {
                        $radioAttrs['disabled'] = true;
                    }

                    $html .= '<label class="form-radio" for="' . self::escape($radioId) . '">'
                        . '<input' . self::buildAttributes($radioAttrs) . '>'
                        . '<span class="form-radio-control" aria-hidden="true"></span>'
                        . '<span class="form-radio-label">' . self::escape($optionLabel) . '</span>'
                        . '</label>';
                }

                $html .= '</div>';
            } elseif ($type === 'checkbox') {
                $fieldAttrs['type'] = 'checkbox';

                if ($value !== '') {
                    $fieldAttrs['value'] = $value;
                }

                if ($checked) {
                    $fieldAttrs['checked'] = true;
                }

                $html .= '<input' . self::buildAttributes($fieldAttrs) . '>';
                $html .= '<label for="' . self::escape($id) . '">' . self::escape($label) . '</label>';
            } elseif ($type === 'file') {
                $fieldAttrs['type'] = 'file';

                if ($multiple) {
                    $fieldAttrs['multiple'] = true;
                    $fieldAttrs['name'] = $field . '[]';
                }

                if (!isset($fieldAttrs['accept'])) {
                    $accept = [];

                    foreach ($rules as $rule) {
                        if (str_starts_with($rule, 'ext:')) {
                            foreach (self::parseList($rule, 'ext:') as $ext) {
                                $ext = ltrim(strtolower($ext), '.');

                                if ($ext !== '') {
                                    $accept[] = '.' . $ext;
                                }
                            }
                        }

                        if (str_starts_with($rule, 'mime:')) {
                            foreach (self::parseList($rule, 'mime:') as $mime) {
                                $mime = strtolower($mime);
                                $accept[] = self::MIME[$mime] ?? $mime;
                            }
                        }
                    }

                    if ($accept) {
                        $fieldAttrs['accept'] = implode(',', array_unique($accept));
                    }
                }

                $html .= '<input' . self::buildAttributes($fieldAttrs) . '>';
            } else {
                $fieldAttrs['type'] = $type;

                if ($value !== null && $value !== '' && !in_array($type, ['button', 'submit', 'reset', 'image'], true)) {
                    $fieldAttrs['value'] = $value;
                }

                if ($checked) {
                    $fieldAttrs['checked'] = true;
                }

                $html .= '<input' . self::buildAttributes($fieldAttrs) . '>';
            }

            $html .= '<small class="form-error" data-error-for="' . self::escape($field) . '" aria-live="polite"></small>';
            $html .= '</div>';
        }

        $html .= '<button type="submit">' . self::escape($buttonText) . '</button>';
        $html .= '</form>';

        return $html;
    }

    public static function validateFormValue(
        mixed $value,
        string $type,
        bool $required,
        array $rules,
        string $field = '',
        array $allValues = [],
        array $messages = []
    ): array {
        $errors = [];
        $type = strtolower($type);

        $ruleList = [];

        foreach ($rules as $rule) {
            if (is_string($rule) && $rule !== '') {
                $ruleList[] = $rule;
            }
        }

        $getError = static function (string $rule, string $default) use (&$errors, $messages): void {
            $errors[] = $messages[$rule] ?? $default;
        };

        $isEmpty = $value === null || $value === '' || $value === [];

        if ($required && $isEmpty) {
            $getError('required', 'Required field');
            return $errors;
        }

        if ($isEmpty) {
            return [];
        }

        if ($type === 'file') {
            return self::validateFileValue($value, $required, $ruleList, $messages);
        }

        if ($type === 'checkbox') {
            if (is_array($value)) {
                $value = !empty($value);
            } else {
                $value = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
            }

            if ($value === null) {
                $getError('boolean', 'Invalid boolean value');
            }

            return $errors;
        }

        $rawValue = $value;
        $stringValue = is_string($value) ? trim($value) : (string) $value;

        $strlen = static fn(string $v): int => function_exists('mb_strlen') ? mb_strlen($v) : strlen($v);

        $isNumber = static fn(mixed $v): bool =>
            is_int($v) || is_float($v) || (is_string($v) && $v !== '' && is_numeric($v));

        if (in_array('trim', $ruleList, true) && is_string($value)) {
            $stringValue = trim($stringValue);
        }

        if (in_array('strip_tags', $ruleList, true) && is_string($value)) {
            $stringValue = strip_tags($stringValue);
        }

        if ($type === 'email' || in_array('email', $ruleList, true)) {
            if (!filter_var($stringValue, FILTER_VALIDATE_EMAIL)) {
                $getError('email', 'Invalid email');
            }
        }

        if ($type === 'url' || in_array('url', $ruleList, true)) {
            if (!filter_var($stringValue, FILTER_VALIDATE_URL)) {
                $getError('url', 'Invalid URL');
            }
        }

        if ($type === 'ip' || in_array('ip', $ruleList, true)) {
            if (!filter_var($stringValue, FILTER_VALIDATE_IP)) {
                $getError('ip', 'Invalid IP address');
            }
        }

        if ($type === 'ipv4' || in_array('ipv4', $ruleList, true)) {
            if (!filter_var($stringValue, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $getError('ipv4', 'Invalid IPv4 address');
            }
        }

        if ($type === 'ipv6' || in_array('ipv6', $ruleList, true)) {
            if (!filter_var($stringValue, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                $getError('ipv6', 'Invalid IPv6 address');
            }
        }

        if ($type === 'boolean' || in_array('boolean', $ruleList, true)) {
            if (filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) === null) {
                $getError('boolean', 'Invalid boolean value');
            }
        }

        $numeric = $type === 'number'
            || $type === 'integer'
            || $type === 'float'
            || $type === 'range'
            || in_array('number', $ruleList, true)
            || in_array('integer', $ruleList, true)
            || in_array('float', $ruleList, true);

        if ($numeric) {
            if (!$isNumber($rawValue)) {
                $getError($type === 'integer' ? 'integer' : 'number', 'Must be numeric');
            } else {
                $numericValue = $rawValue + 0;

                if (($type === 'integer' || in_array('integer', $ruleList, true)) &&
                    filter_var($rawValue, FILTER_VALIDATE_INT) === false) {
                    $getError('integer', 'Must be an integer');
                }

                foreach ($ruleList as $rule) {
                    if (str_starts_with($rule, 'min:')) {
                        $min = (float) substr($rule, 4);

                        if ($numericValue < $min) {
                            $getError($rule, "Must be at least $min");
                        }
                    }

                    if (str_starts_with($rule, 'max:')) {
                        $max = (float) substr($rule, 4);

                        if ($numericValue > $max) {
                            $getError($rule, "Must be at most $max");
                        }
                    }

                    if (str_starts_with($rule, 'between:')) {
                        $parts = array_map('floatval', self::parseList($rule, 'between:'));
                        $min = $parts[0] ?? 0;
                        $max = $parts[1] ?? 0;

                        if ($numericValue < $min || $numericValue > $max) {
                            $getError($rule, "Must be between $min and $max");
                        }
                    }
                }
            }
        } else {
            $length = $strlen($stringValue);

            foreach ($ruleList as $rule) {
                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);

                    if ($length < $min) {
                        $getError($rule, "Minimum length $min");
                    }
                }

                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);

                    if ($length > $max) {
                        $getError($rule, "Maximum length $max");
                    }
                }

                if (str_starts_with($rule, 'len:')) {
                    $parts = array_map('intval', self::parseList($rule, 'len:'));
                    $min = $parts[0] ?? 0;
                    $max = $parts[1] ?? $min;

                    if ($length < $min || $length > $max) {
                        $getError($rule, "Length must be between $min and $max");
                    }
                }

                if (str_starts_with($rule, 'regex:')) {
                    $pattern = substr($rule, 6);

                    if (@preg_match($pattern, '') === false ||
                        preg_match($pattern, $stringValue) !== 1) {
                        $getError($rule, 'Invalid format');
                    }
                }

                if (str_starts_with($rule, 'in:')) {
                    $allowed = self::parseList($rule, 'in:');

                    if (!in_array($stringValue, $allowed, true)) {
                        $getError($rule, 'Invalid choice');
                    }
                }

                if (str_starts_with($rule, 'not_in:')) {
                    $blocked = self::parseList($rule, 'not_in:');

                    if (in_array($stringValue, $blocked, true)) {
                        $getError($rule, 'Invalid choice');
                    }
                }

                if (str_starts_with($rule, 'starts_with:')) {
                    $prefixes = self::parseList($rule, 'starts_with:');
                    $valid = false;

                    foreach ($prefixes as $prefix) {
                        if (str_starts_with($stringValue, $prefix)) {
                            $valid = true;
                            break;
                        }
                    }

                    if (!$valid) {
                        $getError($rule, 'Invalid prefix');
                    }
                }

                if (str_starts_with($rule, 'ends_with:')) {
                    $suffixes = self::parseList($rule, 'ends_with:');
                    $valid = false;

                    foreach ($suffixes as $suffix) {
                        if (str_ends_with($stringValue, $suffix)) {
                            $valid = true;
                            break;
                        }
                    }

                    if (!$valid) {
                        $getError($rule, 'Invalid suffix');
                    }
                }

                if (str_starts_with($rule, 'same:')) {
                    $other = substr($rule, 5);

                    if (!array_key_exists($other, $allValues) ||
                        (string) $allValues[$other] !== (string) $rawValue) {
                        $getError($rule, "Must match $other");
                    }
                }

                if (str_starts_with($rule, 'different:')) {
                    $other = substr($rule, 10);

                    if (array_key_exists($other, $allValues) &&
                        (string) $allValues[$other] === (string) $rawValue) {
                        $getError($rule, "Must be different from $other");
                    }
                }

                if ($rule === 'alpha' &&
                    !preg_match('/^[\p{L}\s]+$/u', $stringValue)) {
                    $getError($rule, 'Only letters allowed');
                }

                if ($rule === 'alnum' &&
                    !preg_match('/^[\p{L}\p{N}\s]+$/u', $stringValue)) {
                    $getError($rule, 'Only letters and numbers allowed');
                }

                if ($rule === 'slug' &&
                    !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $stringValue)) {
                    $getError($rule, 'Invalid slug');
                }

                if ($rule === 'uuid' &&
                    !preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[1-8][0-9a-fA-F]{3}-[89abAB][0-9a-fA-F]{3}-[0-9a-fA-F]{12}$/', $stringValue)) {
                    $getError($rule, 'Invalid UUID');
                }

                if ($rule === 'lowercase') {
                    $lower = function_exists('mb_strtolower')
                        ? mb_strtolower($stringValue)
                        : strtolower($stringValue);

                    if ($stringValue !== $lower) {
                        $getError($rule, 'Must be lowercase');
                    }
                }

                if ($rule === 'uppercase') {
                    $upper = function_exists('mb_strtoupper')
                        ? mb_strtoupper($stringValue)
                        : strtoupper($stringValue);

                    if ($stringValue !== $upper) {
                        $getError($rule, 'Must be uppercase');
                    }
                }
            }
        }

        if ($type === 'date') {
            $date = DateTime::createFromFormat('Y-m-d', $stringValue);

            if (!$date || $date->format('Y-m-d') !== $stringValue) {
                $getError('date', 'Invalid date');
            }
        }

        if ($type === 'datetime-local') {
            $date = DateTime::createFromFormat('Y-m-d\TH:i', $stringValue)
                ?: DateTime::createFromFormat('Y-m-d\TH:i:s', $stringValue);

            if (!$date) {
                $getError('datetime-local', 'Invalid date/time');
            }
        }

        if ($type === 'month' &&
            !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $stringValue)) {
            $getError('month', 'Invalid month');
        }

        if ($type === 'week' &&
            !preg_match('/^\d{4}-W(0[1-9]|[1-4]\d|5[0-3])$/', $stringValue)) {
            $getError('week', 'Invalid week');
        }

        if ($type === 'time' &&
            !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $stringValue)) {
            $getError('time', 'Invalid time');
        }

        return array_values(array_unique($errors));
    }

    private static function validateFileValue(
        mixed $value,
        bool $required,
        array $rules,
        array $messages = []
    ): array {
        $errors = [];

        $addError = static function (string $rule, string $default) use (&$errors, $messages): void {
            $errors[] = $messages[$rule] ?? $default;
        };

        if (!is_array($value) || !isset($value['error'])) {
            $addError('file', 'Invalid file upload');
            return $errors;
        }

        if (is_array($value['error'])) {
            foreach ($value['error'] as $index => $errorCode) {
                $single = [
                    'name' => $value['name'][$index] ?? '',
                    'type' => $value['type'][$index] ?? '',
                    'tmp_name' => $value['tmp_name'][$index] ?? '',
                    'error' => $errorCode,
                    'size' => $value['size'][$index] ?? 0,
                ];

                $errors = array_merge(
                    $errors,
                    self::validateFileValue($single, $required, $rules, $messages)
                );
            }

            return array_values(array_unique($errors));
        }

        if ($value['error'] !== UPLOAD_ERR_OK) {
            $rule = match ($value['error']) {
                UPLOAD_ERR_INI_SIZE,
                UPLOAD_ERR_FORM_SIZE => 'max_bytes',
                UPLOAD_ERR_PARTIAL => 'partial',
                UPLOAD_ERR_NO_FILE => $required ? 'required' : 'file',
                default => 'file',
            };

            $default = match ($value['error']) {
                UPLOAD_ERR_INI_SIZE,
                UPLOAD_ERR_FORM_SIZE => 'File too large',
                UPLOAD_ERR_PARTIAL => 'Partial upload',
                UPLOAD_ERR_NO_FILE => $required ? 'File is required' : 'No file uploaded',
                default => 'Upload failed',
            };

            $addError($rule, $default);
            return $errors;
        }

        $size = (int) ($value['size'] ?? 0);
        $tmp = (string) ($value['tmp_name'] ?? '');
        $name = (string) ($value['name'] ?? '');

        foreach ($rules as $rule) {
            if (str_starts_with($rule, 'min_bytes:')) {
                $min = (int) substr($rule, 10);

                if ($size < $min) {
                    $addError($rule, "File must be at least {$min} bytes");
                }
            }

            if (str_starts_with($rule, 'max_bytes:')) {
                $max = (int) substr($rule, 10);

                if ($size > $max) {
                    $addError($rule, "File must be at most {$max} bytes");
                }
            }

            if (str_starts_with($rule, 'ext:')) {
                $allowed = array_map(
                    static fn($item) => strtolower(ltrim(trim($item), '.')),
                    self::parseList($rule, 'ext:')
                );

                $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

                if ($extension === '' || !in_array($extension, $allowed, true)) {
                    $addError($rule, 'Invalid file extension');
                }
            }

            if (str_starts_with($rule, 'mime:')) {
                $allowedMimes = [];

                foreach (self::parseList($rule, 'mime:') as $mime) {
                    $mime = strtolower($mime);
                    $allowedMimes[] = self::MIME[$mime] ?? $mime;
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
                    $addError($rule, 'Invalid file type');
                }
            }

            if (str_starts_with($rule, 'regex:')) {
                $pattern = substr($rule, 6);

                if (@preg_match($pattern, '') === false ||
                    preg_match($pattern, $name) !== 1) {
                    $addError($rule, 'Invalid file name format');
                }
            }
        }

        return array_values(array_unique($errors));
    }

    public static function processForm(array $fields, bool $csrf = true): array
    {
        Session::start();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return [
                'ok' => false,
                'data' => [],
                'errors' => ['_form' => ['Invalid method']]
            ];
        }

        $formId = $_POST['__form_id'] ?? null;

        if (!$formId) {
            return [
                'ok' => false,
                'data' => [],
                'errors' => ['_form' => ['Missing form ID']]
            ];
        }

        if ($csrf) {
            $token = $_POST['_csrf'] ?? null;

            if (!CSRF::validate((string) $formId, $token)) {
                return [
                    'ok' => false,
                    'data' => [],
                    'errors' => ['_form' => ['CSRF validation failed']]
                ];
            }
        }

        $errors = [];
        $clean = [];

        foreach ($fields as $field => $config) {
            $normalized = self::normalizeField((string) $field, $config);

            $type = strtolower((string) $normalized['type']);
            $required = (bool) $normalized['required'];
            $rules = (array) $normalized['rules'];
            $messages = (array) $normalized['messages'];

            if ($type === 'file') {
                $value = $_FILES[$field] ?? null;
            } elseif ($type === 'checkbox') {
                $value = $_POST[$field] ?? false;
            } else {
                $value = $_POST[$field] ?? null;
            }

            $fieldErrors = self::validateFormValue(
                $value,
                $type,
                $required,
                $rules,
                (string) $field,
                $_POST,
                $messages
            );

            if ($fieldErrors) {
                $errors[$field] = $fieldErrors;
                continue;
            }

            if ($type === 'file') {
                $clean[$field] = $value;
            } elseif ($type === 'checkbox') {
                $clean[$field] = (bool) filter_var(
                    $value,
                    FILTER_VALIDATE_BOOL,
                    FILTER_NULL_ON_FAILURE
                );
            } elseif (is_array($value)) {
                $clean[$field] = array_map(
                    static fn($item) => is_string($item) ? trim($item) : $item,
                    $value
                );
            } elseif (is_string($value)) {
                $clean[$field] = trim($value);
            } else {
                $clean[$field] = $value;
            }
        }

        return [
            'ok' => empty($errors),
            'data' => $clean,
            'errors' => $errors,
        ];
    }
}