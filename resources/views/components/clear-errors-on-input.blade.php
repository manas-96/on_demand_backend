{{--
    Included once at the end of every web layout. After a failed submit, editing a field removes that field's
    messages (inline or in a summary box) and its red border. Messages are found by their text, so forms need no
    extra markup; a box listing several messages needs `data-error-summary` to disappear with its last one.
    Messages about an action rather than a field (e.g. a failed payment) stay, unless shown inside the edited form.
--}}
@if ($errors->any())
    <script>
        (() => {
            const pending = {{ Js::from($errors->getMessages()) }};
            // Editing one of these also answers errors reported on the others.
            const related = {
                password_confirmation: ['password'],
                preferred_date: ['preferred_start_time', 'reschedule'],
                preferred_start_time: ['reschedule'],
                address_id: ['target_provider_id'],
            };
            const clean = (text) => text.replace(/\s+/g, ' ').replace(/^\s*•\s*/, '').trim();
            // "details[routing]" → "details.routing", "photos[]" → "photos"
            const keyOf = (name) => name.replace(/\]/g, '').replace(/\[/g, '.').replace(/\.+$/, '');
            const covers = (field, key) => key === field || key.startsWith(field + '.');
            const fieldsIn = (root) => [...root.querySelectorAll('input[name], select[name], textarea[name]')];

            const shown = [];
            const messages = new Set(Object.values(pending).flat().map(clean));
            document.querySelectorAll('body *:not(script):not(style):not(option):not(textarea)').forEach((element) => {
                if (!element.childElementCount && messages.has(clean(element.textContent))) {
                    shown.push({ element, message: clean(element.textContent) });
                }
            });

            const isSignIn = (form) => form.querySelector('[name="password"]')
                && !form.querySelector('[name="password_confirmation"], [name="name"]');

            const answeredKeys = (target, form) => {
                // Code boxes and address search have no name of their own: they fill hidden fields.
                const names = target.name
                    ? [target.name]
                    : fieldsIn(form).filter((field) => field.type === 'hidden').map((field) => field.name);
                const fields = names.map(keyOf).flatMap((field) => [field, ...(related[field] ?? [])]);
                const known = fieldsIn(document).map((field) => keyOf(field.name));

                return Object.keys(pending).filter((key) => {
                    if (fields.some((field) => covers(field, key))) {
                        return true;
                    }
                    if (isSignIn(form) && fieldsIn(form).some((field) => covers(keyOf(field.name), key))) {
                        return true;
                    }
                    return !known.some((field) => covers(field, key))
                        && shown.some(({ element, message }) => form.contains(element) && pending[key].map(clean).includes(message));
                });
            };

            const onEdit = (event) => {
                const form = event.target.closest?.('form');
                if (!form || form.getAttribute('method')?.toLowerCase() !== 'post') {
                    return;
                }
                const answered = answeredKeys(event.target, form);
                if (!answered.length) {
                    return;
                }
                answered.forEach((key) => delete pending[key]);

                fieldsIn(document).filter((field) => answered.some((key) => covers(keyOf(field.name), key))).forEach((field) => {
                    field.classList.remove('field-invalid');
                    field.removeAttribute('aria-invalid');
                    field.closest('.border-red-700')?.classList.replace('border-red-700', 'border-line-strong');
                });

                const left = new Set(Object.values(pending).flat().map(clean));
                for (let i = shown.length - 1; i >= 0; i--) {
                    if (left.has(shown[i].message)) {
                        continue;
                    }
                    const { element } = shown.splice(i, 1)[0];
                    const summary = element.closest('[data-error-summary]');
                    element.remove();
                    if (summary && !shown.some((other) => summary.contains(other.element))) {
                        summary.remove();
                    }
                }
            };

            document.addEventListener('input', onEdit);
            document.addEventListener('change', onEdit);
        })();
    </script>
@endif
