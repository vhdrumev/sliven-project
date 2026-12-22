(function () {

    // Get the value from a field
    function getValue(field) {
        if (field.type === 'file') return field.files;

        if (field.type === 'checkbox')
            return field.checked ? field.value : '';

        if (field.type === 'radio') {
            const group = field.form?.querySelectorAll(`input[name="${CSS.escape(field.name)}"]`) || [];
            for (const item of group)
                if (item.checked) return item.value;
            return '';
        }

        return field.value ?? '';
    }

    // Set an error to a field with a given message
    function setError(field, msg) {
        const wrapper = field.closest('[data-field-wrapper]');
        const errorEl = wrapper?.querySelector('[data-error-for]');

        if (errorEl) errorEl.textContent = msg || '';

        field.setAttribute('aria-invalid', msg ? 'true' : 'false');

        if (wrapper)
            wrapper.classList.toggle('has-error', !!msg);
    }

    // A function to try parse a JSON but can throw an exception if something unexpected happens
    function parseJSON(field, key, fallback) {
        try { return JSON.parse(field.dataset[key] || 'null') ?? fallback; }
        catch { return fallback; }
    }

    // Assert that a value is invalid when needed
    function fail(field, key) {
        const messages = parseJSON(field, 'messages', {});
        return messages[key] || messages.required || 'Invalid value.';
    }

    // Parse a number from an input field value
    function parseNumber(raw) {
        // NOTE: This line is commented because of a parsing problem:
        // - When using an input with a numeric value type, it does not parse the value as string as expected.
        // => So the if statement is true and the function then returns a NaN value.
        // => And this disallows the submitting of the form normally.

        // Please, if somebody is reading this and has an explanation, comment it under those lines. :)

        // if (typeof raw !== 'string') return NaN;

        const value = raw.trim();
        if (value === '') return NaN;
        return Number(value);
    }

    // A function following an input field's validation rules to confirm the correctness of the value in it
    function validateField(field) {
        const type = field.dataset.fieldType || field.type || 'text';
        const required = field.dataset.required === '1';
        const rules = parseJSON(field, 'rules', []);

        const value = getValue(field);

        const isEmpty = value === null || value === undefined || (typeof value === 'string' && value.trim() === '') || (value instanceof FileList && value.length === 0);

        if (required && isEmpty) return fail(field, 'required');
        if (isEmpty) return '';

        const stringValue = typeof value === 'string' ? value.trim() : String(value);

        if (type === 'email' || rules.includes('email'))
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(stringValue))
                return fail(field, 'email');

        if (type === 'url' || rules.includes('url')) {
            try { new URL(stringValue); }
            catch { return fail(field, 'url'); }
        }

        const isNumberField = type === 'number' || type === 'range' || rules.includes('number') || rules.includes('integer');

        let numericValue = null;

        if (isNumberField) {
            numericValue = parseNumber(stringValue);

            if (!Number.isFinite(numericValue))
                return fail(field, 'number');

            if (rules.includes('integer') && !Number.isInteger(numericValue))
                return fail(field, 'integer');

            for (const rule of rules) {
                if (rule.startsWith('min:')) {
                    const min = Number(rule.slice(4));
                    if (Number.isFinite(min) && numericValue < min) return fail(field, rule);
                }

                if (rule.startsWith('max:')) {
                    const max = Number(rule.slice(4));
                    if (Number.isFinite(max) && numericValue > max) return fail(field, rule);
                }

                if (rule.startsWith('between:')) {
                    const [min, max] = rule.slice(8).split(',').map(v => Number(v.trim()));
                    if (Number.isFinite(min) && Number.isFinite(max) && (numericValue < min || numericValue > max))
                        return fail(field, rule);
                }
            }
        }

        if (type === 'date' || rules.includes('date'))
            if (Number.isNaN(Date.parse(stringValue)))
                return fail(field, 'date');

        if (type === 'datetime-local' || rules.includes('datetime-local'))
            if (Number.isNaN(Date.parse(stringValue)))
                return fail(field, 'datetime-local');

        if (type === 'time' || rules.includes('time'))
            if (!/^\d{2}:\d{2}(:\d{2})?$/.test(stringValue))
                return fail(field, 'time');

        if (type === 'boolean' || rules.includes('boolean')) {
            const v = String(value).toLowerCase();
            if (!['true', 'false', '1', '0', 'yes', 'no', 'on', 'off'].includes(v))
                return fail(field, 'boolean');
        }

        if (rules.includes('alpha') && !/^[\p{L}\s]+$/u.test(stringValue))
            return fail(field, 'alpha');

        if (rules.includes('alnum') && !/^[\p{L}\p{N}\s]+$/u.test(stringValue))
            return fail(field, 'alnum');

        if (rules.includes('slug') && !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(stringValue))
            return fail(field, 'slug');

        if (rules.includes('uuid') && !/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[1-8][0-9a-fA-F]{3}-[89abAB][0-9a-fA-F]{3}-[0-9a-fA-F]{12}$/.test(stringValue))
            return fail(field, 'uuid');

        if (rules.includes('lowercase') && stringValue !== stringValue.toLowerCase())
            return fail(field, 'lowercase');

        if (rules.includes('uppercase') && stringValue !== stringValue.toUpperCase())
            return fail(field, 'uppercase');

        for (const rule of rules) {
            if (rule.startsWith('min:') && !isNumberField) {
                const n = Number(rule.slice(4));
                if (stringValue.length < n) return fail(field, rule);
            }

            if (rule.startsWith('max:') && !isNumberField) {
                const n = Number(rule.slice(4));
                if (stringValue.length > n) return fail(field, rule);
            }

            if (rule.startsWith('len:')) {
                const [min, max] = rule.slice(4).split(',').map(v => Number(v.trim()));
                const len = stringValue.length;
                if (Number.isFinite(min) && Number.isFinite(max) && (len < min || len > max))
                    return fail(field, rule);
            }

            if (rule.startsWith('in:')) {
                const allowed = rule.slice(3).split(',').map(s => s.trim());
                if (!allowed.includes(stringValue)) return fail(field, rule);
            }

            if (rule.startsWith('not_in:')) {
                const blocked = rule.slice(7).split(',').map(s => s.trim());
                if (blocked.includes(stringValue)) return fail(field, rule);
            }

            if (rule.startsWith('starts_with:')) {
                const list = rule.slice(12).split(',').map(s => s.trim());
                if (!list.some(p => stringValue.startsWith(p))) return fail(field, rule);
            }

            if (rule.startsWith('ends_with:')) {
                const list = rule.slice(10).split(',').map(s => s.trim());
                if (!list.some(p => stringValue.endsWith(p))) return fail(field, rule);
            }

            if (rule.startsWith('same:')) {
                const otherName = rule.slice(5);
                const other = field.form?.querySelector(`[name="${CSS.escape(otherName)}"]`);
                if (other && String(getValue(other)).trim() !== String(value).trim())
                    return fail(field, rule);
            }
        }

        if (field.type === 'file') {
            const file = value?.[0] || null;
            if (!file) return '';

            for (const rule of rules) {
                if (rule.startsWith('ext:')) {
                    const allowed = rule.slice(4).split(',').map(s => s.trim().toLowerCase());
                    const ext = (file.name.split('.').pop() || '').toLowerCase();
                    if (!allowed.includes(ext)) return fail(field, rule);
                }

                if (rule.startsWith('mime:')) {
                    const allowed = rule.slice(5).split(',').map(s => s.trim().toLowerCase());
                    const mime = (file.type || '').toLowerCase();
                    if (mime && !allowed.includes(mime)) return fail(field, rule);
                }

                if (rule.startsWith('min_bytes:')) {
                    const min = Number(rule.slice(10));
                    if (Number.isFinite(min) && file.size < min) return fail(field, rule);
                }

                if (rule.startsWith('max_bytes:')) {
                    const max = Number(rule.slice(10));
                    if (Number.isFinite(max) && file.size > max) return fail(field, rule);
                }
            }
        }

        return '';
    }

    // A function that loops through all fields in a form and validates each one of them.
    function validateForm(form) {
        let first = null;
        const fields = form.querySelectorAll('[data-rules]');

        for (const field of fields) {
            const err = validateField(field);
            setError(field, err);
            if (err && !first) first = field;
        }

        if (first) {
            first.focus();
            return false;
        }

        return true;
    }

    // Start the validation
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('form[data-advanced-form="1"]').forEach(form => {
            form.addEventListener('submit', e => {
                if (!validateForm(form)) e.preventDefault();
            });

            form.querySelectorAll('[data-rules]').forEach(field => {
                const evt = field.type === 'file' ? 'change' : 'input';
                field.addEventListener(evt, () => {
                    setError(field, validateField(field));
                });
            });
        });
    });

})();