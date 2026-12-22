(function () {

    // Precompiled patterns for the couple of rules whose regex is too
    // unwieldy to read inline. Both aim for "good enough" coverage of
    // common, real-world formats rather than exhaustive RFC compliance.
    const IPV6_RE = /^(([0-9a-fA-F]{1,4}:){7}[0-9a-fA-F]{1,4}|([0-9a-fA-F]{1,4}:){1,7}:|([0-9a-fA-F]{1,4}:){1,6}:[0-9a-fA-F]{1,4}|([0-9a-fA-F]{1,4}:){1,5}(:[0-9a-fA-F]{1,4}){1,2}|([0-9a-fA-F]{1,4}:){1,4}(:[0-9a-fA-F]{1,4}){1,3}|([0-9a-fA-F]{1,4}:){1,3}(:[0-9a-fA-F]{1,4}){1,4}|([0-9a-fA-F]{1,4}:){1,2}(:[0-9a-fA-F]{1,4}){1,5}|[0-9a-fA-F]{1,4}:((:[0-9a-fA-F]{1,4}){1,6})|:((:[0-9a-fA-F]{1,4}){1,7}|:))$/;
    const DOMAIN_RE = /^(?!-)[A-Za-z0-9-]{1,63}(?:\.[A-Za-z0-9-]{1,63})*\.[A-Za-z]{2,}$/;

    // Get the value from a field
    function getValue(field) {
        if (field.type === 'file')
            return field.files;

        if (field.type === 'checkbox')
            return field.checked ? field.value : '';

        if (field.type === 'radio') {
            const group =
                field.form?.querySelectorAll(
                    `input[name="${CSS.escape(field.name)}"]`
                ) || [];

            for (const item of group) {
                if (item.checked)
                    return item.value;
            }

            return '';
        }

        return field.value ?? '';
    }

    // Set an error to a field with a given message
    function setError(field, msg) {
        const wrapper = field.closest('[data-field-wrapper]');
        const errorEl = wrapper?.querySelector('[data-error-for]');

        if (errorEl)
            errorEl.textContent = msg || '';

        field.setAttribute('aria-invalid', msg ? 'true' : 'false');

        if (wrapper)
            wrapper.classList.toggle('has-error', !!msg);
    }

    // Parse JSON from a data attribute
    function parseJSON(field, key, fallback) {
        try {
            return JSON.parse(field.dataset[key] || 'null') ?? fallback;
        } catch {
            return fallback;
        }
    }

    // Get the configured message for a failed rule
    function fail(field, key) {
        const messages = parseJSON(field, 'messages', {});

        return (
            messages[key] ||
            messages.required ||
            'Invalid value.'
        );
    }

    // Parse a number from an input field value
    function parseNumber(raw) {
        const value = raw.trim();

        if (value === '')
            return NaN;

        return Number(value);
    }

    /*
     * Compile a regex received from PHP.
     *
     * Supported:
     *     /pattern/
     *     /pattern/i
     *     /pattern/ims
     *     pattern
     *
     * This is necessary because PHP-style regex definitions contain
     * delimiters that JavaScript RegExp() does not expect when passed
     * as a string.
     */
    function compileRegex(definition) {
        let source = String(definition ?? '').trim();
        let flags = '';

        if (source.startsWith('/')) {
            let closingSlash = -1;

            // Find the final unescaped slash.
            for (let i = source.length - 1; i > 0; i--) {
                if (source[i] !== '/')
                    continue;

                let backslashes = 0;

                for (
                    let j = i - 1;
                    j >= 0 && source[j] === '\\';
                    j--
                ) {
                    backslashes++;
                }

                // Even number of backslashes means the slash is
                // not escaped.
                if (backslashes % 2 === 0) {
                    closingSlash = i;
                    break;
                }
            }

            if (closingSlash > 0) {
                flags = source.slice(closingSlash + 1);
                source = source.slice(1, closingSlash);
            }
        }

        return new RegExp(source, flags);
    }

    // Validate one field against all configured rules
    function validateField(field) {
        const type = field.dataset.fieldType || field.type || 'text';
        const required = field.dataset.required === '1';
        const rules = parseJSON(field, 'rules', []);

        const value = getValue(field);

        const isEmpty =
            value === null ||
            value === undefined ||
            (
                typeof value === 'string' &&
                value.trim() === ''
            ) ||
            (
                value instanceof FileList &&
                value.length === 0
            );

        // Required fields must fail when empty.
        if (required && isEmpty)
            return fail(field, 'required');

        // Optional empty fields pass.
        if (isEmpty)
            return '';

        const rawStringValue =
            typeof value === 'string'
                ? value
                : String(value);

        const stringValue =
            typeof value === 'string'
                ? value.trim()
                : String(value);

        // ------------------------------------------------------------
        // Email
        // ------------------------------------------------------------

        if (type === 'email' || rules.includes('email')) {
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(stringValue))
                return fail(field, 'email');
        }

        // ------------------------------------------------------------
        // URL
        // ------------------------------------------------------------

        if (type === 'url' || rules.includes('url')) {
            try {
                new URL(stringValue);
            } catch {
                return fail(field, 'url');
            }
        }

        // ------------------------------------------------------------
        // Number
        // ------------------------------------------------------------

        const isNumberField =
            type === 'number' ||
            type === 'range' ||
            rules.includes('number') ||
            rules.includes('integer');

        let numericValue = null;

        if (isNumberField) {
            numericValue = parseNumber(stringValue);

            if (!Number.isFinite(numericValue))
                return fail(field, 'number');

            if (
                rules.includes('integer') &&
                !Number.isInteger(numericValue)
            ) {
                return fail(field, 'integer');
            }

            for (const rule of rules) {

                if (rule.startsWith('min:')) {
                    const min = Number(rule.slice(4));

                    if (
                        Number.isFinite(min) &&
                        numericValue < min
                    ) {
                        return fail(field, rule);
                    }
                }

                if (rule.startsWith('max:')) {
                    const max = Number(rule.slice(4));

                    if (
                        Number.isFinite(max) &&
                        numericValue > max
                    ) {
                        return fail(field, rule);
                    }
                }

                if (rule.startsWith('between:')) {
                    const [min, max] = rule
                        .slice(8)
                        .split(',')
                        .map(v => Number(v.trim()));

                    if (
                        Number.isFinite(min) &&
                        Number.isFinite(max) &&
                        (
                            numericValue < min ||
                            numericValue > max
                        )
                    ) {
                        return fail(field, rule);
                    }
                }

                if (rule.startsWith('multiple_of:')) {
                    const n = Number(rule.slice(12));

                    if (
                        Number.isFinite(n) &&
                        n !== 0 &&
                        numericValue % n !== 0
                    ) {
                        return fail(field, rule);
                    }
                }
            }
        }

        // ------------------------------------------------------------
        // Date
        // ------------------------------------------------------------

        if (type === 'date' || rules.includes('date')) {
            if (Number.isNaN(Date.parse(stringValue)))
                return fail(field, 'date');
        }

        // ------------------------------------------------------------
        // Datetime
        // ------------------------------------------------------------

        if (
            type === 'datetime-local' ||
            rules.includes('datetime-local')
        ) {
            if (Number.isNaN(Date.parse(stringValue)))
                return fail(field, 'datetime-local');
        }

        // ------------------------------------------------------------
        // Time
        // ------------------------------------------------------------

        if (type === 'time' || rules.includes('time')) {
            if (!/^\d{2}:\d{2}(:\d{2})?$/.test(stringValue))
                return fail(field, 'time');
        }

        // ------------------------------------------------------------
        // Boolean
        // ------------------------------------------------------------

        if (
            type === 'boolean' ||
            rules.includes('boolean')
        ) {
            const v = String(value).toLowerCase();

            if (
                ![
                    'true',
                    'false',
                    '1',
                    '0',
                    'yes',
                    'no',
                    'on',
                    'off'
                ].includes(v)
            ) {
                return fail(field, 'boolean');
            }
        }

        // ------------------------------------------------------------
        // Character rules
        // ------------------------------------------------------------

        if (
            rules.includes('alpha') &&
            !/^[\p{L}\s]+$/u.test(stringValue)
        ) {
            return fail(field, 'alpha');
        }

        if (
            rules.includes('alnum') &&
            !/^[\p{L}\p{N}\s]+$/u.test(stringValue)
        ) {
            return fail(field, 'alnum');
        }

        if (
            rules.includes('slug') &&
            !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(stringValue)
        ) {
            return fail(field, 'slug');
        }

        if (
            rules.includes('uuid') &&
            !/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[1-8][0-9a-fA-F]{3}-[89abAB][0-9a-fA-F]{3}-[0-9a-fA-F]{12}$/.test(stringValue)
        ) {
            return fail(field, 'uuid');
        }

        if (
            rules.includes('lowercase') &&
            stringValue !== stringValue.toLowerCase()
        ) {
            return fail(field, 'lowercase');
        }

        if (
            rules.includes('uppercase') &&
            stringValue !== stringValue.toUpperCase()
        ) {
            return fail(field, 'uppercase');
        }

        if (
            rules.includes('alpha_dash') &&
            !/^[\p{L}\p{N}_-]+$/u.test(stringValue)
        ) {
            return fail(field, 'alpha_dash');
        }

        if (
            rules.includes('no_whitespace') &&
            /\s/.test(stringValue)
        ) {
            return fail(field, 'no_whitespace');
        }

        if (
            rules.includes('trimmed') &&
            rawStringValue !== rawStringValue.trim()
        ) {
            return fail(field, 'trimmed');
        }

        if (
            rules.includes('ascii') &&
            !/^[\x00-\x7F]*$/.test(stringValue)
        ) {
            return fail(field, 'ascii');
        }

        // ------------------------------------------------------------
        // JSON
        // ------------------------------------------------------------

        if (rules.includes('json')) {
            try {
                JSON.parse(stringValue);
            } catch {
                return fail(field, 'json');
            }
        }

        // ------------------------------------------------------------
        // Hex color
        // ------------------------------------------------------------

        if (
            rules.includes('hex_color') &&
            !/^#(?:[0-9a-fA-F]{3}){1,2}$/.test(stringValue)
        ) {
            return fail(field, 'hex_color');
        }

        // ------------------------------------------------------------
        // IPv4
        // ------------------------------------------------------------

        if (
            rules.includes('ipv4') &&
            !/^(25[0-5]|2[0-4]\d|1?\d?\d)(\.(25[0-5]|2[0-4]\d|1?\d?\d)){3}$/.test(stringValue)
        ) {
            return fail(field, 'ipv4');
        }

        // ------------------------------------------------------------
        // IPv6
        // ------------------------------------------------------------

        if (
            rules.includes('ipv6') &&
            !IPV6_RE.test(stringValue)
        ) {
            return fail(field, 'ipv6');
        }

        // ------------------------------------------------------------
        // Domain
        // ------------------------------------------------------------

        if (
            rules.includes('domain') &&
            !DOMAIN_RE.test(stringValue)
        ) {
            return fail(field, 'domain');
        }

        // ------------------------------------------------------------
        // Character existence rules
        // ------------------------------------------------------------

        if (
            rules.includes('has_upper') &&
            !/\p{Lu}/u.test(stringValue)
        ) {
            return fail(field, 'has_upper');
        }

        if (
            rules.includes('has_lower') &&
            !/\p{Ll}/u.test(stringValue)
        ) {
            return fail(field, 'has_lower');
        }

        if (
            rules.includes('has_digit') &&
            !/\p{N}/u.test(stringValue)
        ) {
            return fail(field, 'has_digit');
        }

        if (
            rules.includes('has_symbol') &&
            !/[^\p{L}\p{N}\s]/u.test(stringValue)
        ) {
            return fail(field, 'has_symbol');
        }

        // ------------------------------------------------------------
        // Confirmed
        // ------------------------------------------------------------

        if (rules.includes('confirmed')) {
            const other =
                field.form?.querySelector(
                    `[name="${CSS.escape(field.name + '_confirmation')}"]`
                );

            if (
                other &&
                String(getValue(other)).trim() !==
                String(value).trim()
            ) {
                return fail(field, 'confirmed');
            }
        }

        // ------------------------------------------------------------
        // Parameterized rules
        // ------------------------------------------------------------

        for (const rule of rules) {

            // ----------------------------------------
            // String min
            // ----------------------------------------

            if (
                rule.startsWith('min:') &&
                !isNumberField
            ) {
                const n = Number(rule.slice(4));

                if (
                    Number.isFinite(n) &&
                    stringValue.length < n
                ) {
                    return fail(field, rule);
                }
            }

            // ----------------------------------------
            // String max
            // ----------------------------------------

            if (
                rule.startsWith('max:') &&
                !isNumberField
            ) {
                const n = Number(rule.slice(4));

                if (
                    Number.isFinite(n) &&
                    stringValue.length > n
                ) {
                    return fail(field, rule);
                }
            }

            // ----------------------------------------
            // Exact/range length
            // ----------------------------------------

            if (rule.startsWith('len:')) {
                const [min, max] = rule
                    .slice(4)
                    .split(',')
                    .map(v => Number(v.trim()));

                const len = stringValue.length;

                if (
                    Number.isFinite(min) &&
                    Number.isFinite(max) &&
                    (
                        len < min ||
                        len > max
                    )
                ) {
                    return fail(field, rule);
                }
            }

            // ----------------------------------------
            // In
            // ----------------------------------------

            if (rule.startsWith('in:')) {
                const allowed = rule
                    .slice(3)
                    .split(',')
                    .map(s => s.trim());

                if (!allowed.includes(stringValue))
                    return fail(field, rule);
            }

            // ----------------------------------------
            // Not in
            // ----------------------------------------

            if (rule.startsWith('not_in:')) {
                const blocked = rule
                    .slice(7)
                    .split(',')
                    .map(s => s.trim());

                if (blocked.includes(stringValue))
                    return fail(field, rule);
            }

            // ----------------------------------------
            // Starts with
            // ----------------------------------------

            if (rule.startsWith('starts_with:')) {
                const list = rule
                    .slice(12)
                    .split(',')
                    .map(s => s.trim());

                if (
                    !list.some(p =>
                        stringValue.startsWith(p)
                    )
                ) {
                    return fail(field, rule);
                }
            }

            // ----------------------------------------
            // Ends with
            // ----------------------------------------

            if (rule.startsWith('ends_with:')) {
                const list = rule
                    .slice(10)
                    .split(',')
                    .map(s => s.trim());

                if (
                    !list.some(p =>
                        stringValue.endsWith(p)
                    )
                ) {
                    return fail(field, rule);
                }
            }

            // ----------------------------------------
            // Contains
            // ----------------------------------------

            if (rule.startsWith('contains:')) {
                const list = rule
                    .slice(9)
                    .split(',')
                    .map(s => s.trim());

                if (
                    !list.some(s =>
                        stringValue.includes(s)
                    )
                ) {
                    return fail(field, rule);
                }
            }

            // ----------------------------------------
            // Not contains
            // ----------------------------------------

            if (rule.startsWith('not_contains:')) {
                const list = rule
                    .slice(13)
                    .split(',')
                    .map(s => s.trim());

                if (
                    list.some(s =>
                        stringValue.includes(s)
                    )
                ) {
                    return fail(field, rule);
                }
            }

            // ----------------------------------------
            // Minimum words
            // ----------------------------------------

            if (rule.startsWith('min_words:')) {
                const n = Number(rule.slice(10));

                const words = stringValue
                    .split(/\s+/)
                    .filter(Boolean)
                    .length;

                if (
                    Number.isFinite(n) &&
                    words < n
                ) {
                    return fail(field, rule);
                }
            }

            // ----------------------------------------
            // Maximum words
            // ----------------------------------------

            if (rule.startsWith('max_words:')) {
                const n = Number(rule.slice(10));

                const words = stringValue
                    .split(/\s+/)
                    .filter(Boolean)
                    .length;

                if (
                    Number.isFinite(n) &&
                    words > n
                ) {
                    return fail(field, rule);
                }
            }

            // ----------------------------------------
            // Same
            // ----------------------------------------

            if (rule.startsWith('same:')) {
                const otherName = rule.slice(5);

                const other =
                    field.form?.querySelector(
                        `[name="${CSS.escape(otherName)}"]`
                    );

                if (
                    other &&
                    String(getValue(other)).trim() !==
                    String(value).trim()
                ) {
                    return fail(field, rule);
                }
            }

            // ----------------------------------------
            // Regex
            // ----------------------------------------

            if (rule.startsWith('regex:')) {
                const definition = rule.slice(6);

                try {
                    const regex = compileRegex(definition);

                    if (!regex.test(stringValue))
                        return fail(field, rule);

                } catch (error) {
                    /*
                     * A malformed server-side regex should not
                     * break validation for the whole form.
                     */
                    console.error(
                        'Invalid validation regex:',
                        definition,
                        error
                    );
                }
            }

            // ----------------------------------------
            // After / Before
            // ----------------------------------------

            if (
                rule.startsWith('after:') ||
                rule.startsWith('before:')
            ) {
                const isAfter = rule.startsWith('after:');

                const target = rule.slice(
                    isAfter ? 6 : 7
                );

                const thisDate = Date.parse(stringValue);

                if (Number.isNaN(thisDate))
                    continue;

                const otherField =
                    field.form?.querySelector(
                        `[name="${CSS.escape(target)}"]`
                    );

                const targetRaw = otherField
                    ? String(getValue(otherField)).trim()
                    : target;

                const targetDate = Date.parse(targetRaw);

                if (Number.isNaN(targetDate))
                    continue;

                if (
                    isAfter &&
                    thisDate <= targetDate
                ) {
                    return fail(field, rule);
                }

                if (
                    !isAfter &&
                    thisDate >= targetDate
                ) {
                    return fail(field, rule);
                }
            }

            // ----------------------------------------
            // Minimum age
            // ----------------------------------------

            if (rule.startsWith('min_age:')) {
                const years = Number(rule.slice(8));
                const dob = new Date(stringValue);

                if (
                    Number.isNaN(dob.getTime()) ||
                    !Number.isFinite(years)
                ) {
                    continue;
                }

                const today = new Date();

                let age =
                    today.getFullYear() -
                    dob.getFullYear();

                const hadBirthdayThisYear =
                    today.getMonth() > dob.getMonth() ||
                    (
                        today.getMonth() === dob.getMonth() &&
                        today.getDate() >= dob.getDate()
                    );

                if (!hadBirthdayThisYear)
                    age--;

                if (age < years)
                    return fail(field, rule);
            }
        }

        // ------------------------------------------------------------
        // File validation
        // ------------------------------------------------------------

        if (field.type === 'file') {
            const files =
                value instanceof FileList
                    ? Array.from(value)
                    : [];

            if (files.length === 0)
                return '';

            for (const rule of rules) {

                // ----------------------------------------
                // Extension
                // ----------------------------------------

                if (rule.startsWith('ext:')) {
                    const allowed = rule
                        .slice(4)
                        .split(',')
                        .map(s => s.trim().toLowerCase());

                    const bad = files.find(file => {
                        const extension =
                            (
                                file.name
                                    .split('.')
                                    .pop() || ''
                            ).toLowerCase();

                        return !allowed.includes(extension);
                    });

                    if (bad)
                        return fail(field, rule);
                }

                // ----------------------------------------
                // MIME
                // ----------------------------------------

                if (rule.startsWith('mime:')) {
                    const allowed = rule
                        .slice(5)
                        .split(',')
                        .map(s => s.trim().toLowerCase());

                    const bad = files.find(file =>
                        file.type &&
                        !allowed.includes(
                            file.type.toLowerCase()
                        )
                    );

                    if (bad)
                        return fail(field, rule);
                }

                // ----------------------------------------
                // Minimum bytes
                // ----------------------------------------

                if (rule.startsWith('min_bytes:')) {
                    const min = Number(rule.slice(10));

                    const bad = files.find(file =>
                        Number.isFinite(min) &&
                        file.size < min
                    );

                    if (bad)
                        return fail(field, rule);
                }

                // ----------------------------------------
                // Maximum bytes
                // ----------------------------------------

                if (rule.startsWith('max_bytes:')) {
                    const max = Number(rule.slice(10));

                    const bad = files.find(file =>
                        Number.isFinite(max) &&
                        file.size > max
                    );

                    if (bad)
                        return fail(field, rule);
                }

                // ----------------------------------------
                // Minimum files
                // ----------------------------------------

                if (rule.startsWith('min_files:')) {
                    const min = Number(rule.slice(10));

                    if (
                        Number.isFinite(min) &&
                        files.length < min
                    ) {
                        return fail(field, rule);
                    }
                }

                // ----------------------------------------
                // Maximum files
                // ----------------------------------------

                if (rule.startsWith('max_files:')) {
                    const max = Number(rule.slice(10));

                    if (
                        Number.isFinite(max) &&
                        files.length > max
                    ) {
                        return fail(field, rule);
                    }
                }
            }
        }

        return '';
    }

    // Validate the entire form
    function validateForm(form) {
        let first = null;

        const fields =
            form.querySelectorAll('[data-rules]');

        for (const field of fields) {
            // On submit every field becomes touched.
            field.dataset.validationTouched = '1';

            const err = validateField(field);

            setError(field, err);

            if (err && !first)
                first = field;
        }

        if (first) {
            first.focus();
            return false;
        }

        return true;
    }

    // Start validation
    document.addEventListener('DOMContentLoaded', () => {

        document
            .querySelectorAll('form[data-advanced-form="1"]')
            .forEach(form => {

                const fields =
                    form.querySelectorAll('[data-rules]');

                // ----------------------------------------------------
                // Form submit
                // ----------------------------------------------------

                form.addEventListener('submit', event => {
                    if (!validateForm(form))
                        event.preventDefault();
                });

                // ----------------------------------------------------
                // Individual fields
                // ----------------------------------------------------

                fields.forEach(field => {

                    /*
                     * Focus:
                     *
                     * Mark the field as touched, but do not show
                     * an error immediately.
                     */
                    field.addEventListener('focus', () => {
                        field.dataset.validationTouched = '1';
                    });

                    /*
                     * Blur:
                     *
                     * The user has left the field, so validate it.
                     *
                     * This is what makes:
                     *
                     *   required + empty
                     *
                     * display the configured "required" message.
                     */
                    field.addEventListener('blur', () => {
                        field.dataset.validationTouched = '1';

                        const error = validateField(field);

                        setError(field, error);
                    });

                    /*
                     * File inputs:
                     *
                     * Validate immediately after selecting a file.
                     */
                    if (field.type === 'file') {
                        field.addEventListener('change', () => {
                            field.dataset.validationTouched = '1';

                            const error =
                                validateField(field);

                            setError(field, error);
                        });

                        return;
                    }

                    /*
                     * Radio / checkbox inputs:
                     *
                     * Validate when their checked state changes,
                     * but only after the field has been touched.
                     */
                    if (
                        field.type === 'radio' ||
                        field.type === 'checkbox'
                    ) {
                        field.addEventListener('change', () => {
                            if (
                                field.dataset.validationTouched !== '1'
                            ) {
                                return;
                            }

                            const error =
                                validateField(field);

                            setError(field, error);
                        });

                        return;
                    }

                    /*
                     * Normal inputs:
                     *
                     * Do not show validation messages on page load.
                     *
                     * After the field has been touched, validate live
                     * as the user types so a fixed value removes its
                     * error immediately.
                     */
                    field.addEventListener('input', () => {

                        if (
                            field.dataset.validationTouched !== '1'
                        ) {
                            return;
                        }

                        const error =
                            validateField(field);

                        setError(field, error);
                    });
                });
            });
    });

})();