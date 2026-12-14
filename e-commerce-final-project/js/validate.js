// AI use: approach discussed with AI; implemented and modified by me.
(function () {
    'use strict';

    var MAX_FILE_BYTES = 5 * 1024 * 1024;

    var passwordRules = {
        length: function (v) { return v.length >= 8; },
        upper: function (v) { return /[A-Z]/.test(v); },
        lower: function (v) { return /[a-z]/.test(v); },
        number: function (v) { return /[0-9]/.test(v); },
        symbol: function (v) { return /[^A-Za-z0-9]/.test(v); }
    };

    var emailTypos = {
        'gmial.com': 'gmail.com', 'gamil.com': 'gmail.com', 'gmai.com': 'gmail.com', 'gmail.co': 'gmail.com',
        'gmail.con': 'gmail.com', 'gnail.com': 'gmail.com', 'yahoo.con': 'yahoo.com', 'yaho.com': 'yahoo.com',
        'hotmial.com': 'hotmail.com', 'outlook.con': 'outlook.com', 'icloud.con': 'icloud.com'
    };

    var namePattern;
    try {
        namePattern = new RegExp("^\\p{L}[\\p{L} .'\\-]*$", 'u');
    } catch (e) {
        namePattern = /^[A-Za-zÀ-ɏ][A-Za-zÀ-ɏ .'\-]*$/;
    }

    function checkEmail(value) {
        if (value.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@.]+$/.test(value)) {
            return 'Enter a valid email address.';
        }
        var at = value.lastIndexOf('@');
        var domain = value.slice(at + 1).toLowerCase();
        if (emailTypos[domain]) {
            return 'Did you mean ' + value.slice(0, at + 1) + emailTypos[domain] + '? Please check your email address.';
        }
        return '';
    }

    function checkPhone(value) {
        var digits = value.replace(/[\s\-().]/g, '');
        if (/^\+?233[2-5]\d{8}$/.test(digits) || /^0[2-5]\d{8}$/.test(digits)) return '';
        return 'Enter a Ghana number: 10 digits starting with 0 (for example 024 123 4567), or +233 and 9 digits.';
    }

    function checkName(value) {
        if (value.length < 2 || value.length > 100) return 'The name must be between 2 and 100 characters.';
        return namePattern.test(value) ? '' : 'Use letters, spaces, hyphens and apostrophes only.';
    }

    function checkPassword(value) {
        for (var rule in passwordRules) {
            if (!passwordRules[rule](value)) {
                return 'Use at least 8 characters with an uppercase letter, a lowercase letter, a number and a symbol.';
            }
        }
        return value.length > 72 ? 'Use 72 characters or fewer.' : '';
    }

    function checkFiles(field) {
        var files = field.files ? Array.prototype.slice.call(field.files) : [];
        var maxFiles = parseInt(field.dataset.maxFiles || '0', 10);
        if (maxFiles && files.length > maxFiles) return 'You can attach up to ' + maxFiles + ' files.';
        var allowed = (field.getAttribute('accept') || '').split(',').map(function (t) { return t.trim().toLowerCase(); }).filter(Boolean);
        for (var i = 0; i < files.length; i++) {
            if (allowed.length && allowed.indexOf((files[i].type || '').toLowerCase()) === -1) {
                return files[i].name + ' is not a supported file type.';
            }
            if (files[i].size > MAX_FILE_BYTES) return files[i].name + ' is larger than 5 MB.';
        }
        return '';
    }

    function isShown(field) {
        var box = (field.type === 'radio' || field.type === 'checkbox') ? (field.closest('label') || field) : field;
        return !!(box.offsetWidth || box.offsetHeight || box.getClientRects().length);
    }

    function isCheckable(field) {
        return field.name && !field.disabled && !field.readOnly
            && ['hidden', 'submit', 'button', 'reset', 'image'].indexOf(field.type) === -1
            && isShown(field);
    }

    function isNameField(field) {
        return field.dataset.rule === 'name' || field.getAttribute('autocomplete') === 'name';
    }

    function problemWith(field) {
        var type = field.type;

        if (type === 'radio') {
            if (!field.required) return '';
            var group = field.form ? field.form.querySelectorAll('input[type="radio"][name="' + CSS.escape(field.name) + '"]') : [field];
            for (var i = 0; i < group.length; i++) { if (group[i].checked) return ''; }
            return field.dataset.requiredMessage || 'Choose one of the options.';
        }
        if (type === 'checkbox') {
            return field.required && !field.checked ? (field.dataset.requiredMessage || 'Please tick this box to continue.') : '';
        }
        if (type === 'file') {
            if (field.required && !(field.files && field.files.length)) return 'Choose a file.';
            return checkFiles(field);
        }

        var raw = field.value || '';
        var value = type === 'password' ? raw : raw.trim();

        if (value === '') {
            if (!field.required) return '';
            if (field.dataset.requiredMessage) return field.dataset.requiredMessage;
            if (field.tagName === 'SELECT') return 'Please choose an option.';
            if (type === 'email') return 'Enter your email address.';
            if (type === 'tel') return 'Enter a phone number.';
            if (field.dataset.match) return 'Enter the password again.';
            if (type === 'password') return field.getAttribute('autocomplete') === 'current-password' ? 'Enter your password.' : 'Choose a password.';
            if (isNameField(field)) return 'Enter your full name.';
            return 'Please fill in this field.';
        }

        if (type === 'email') {
            var emailProblem = checkEmail(value);
            if (emailProblem) return emailProblem;
        }
        if (type === 'tel' && field.dataset.phone !== 'any') {
            var phoneProblem = checkPhone(value);
            if (phoneProblem) return phoneProblem;
        }
        if (isNameField(field)) {
            var nameProblem = checkName(value.replace(/\s+/g, ' '));
            if (nameProblem) return nameProblem;
        }
        if (field.dataset.passwordRules !== undefined) {
            var passwordProblem = checkPassword(value);
            if (passwordProblem) return passwordProblem;
        }
        if (field.dataset.match) {
            var other = document.getElementById(field.dataset.match);
            if (other && other.value !== raw) return 'The two passwords do not match.';
        }
        if (type === 'url' && !/^https?:\/\/\S+\.\S+$/i.test(value)) {
            return 'Enter a full web address starting with https://';
        }

        var min = field.getAttribute('minlength');
        var max = field.getAttribute('maxlength');
        if (min && value.length < +min) return 'Use at least ' + min + ' characters (' + value.length + ' so far).';
        if (max && max > 0 && value.length > +max) return 'Use ' + max + ' characters or fewer.';

        if (type === 'number') {
            var number = Number(value);
            if (!isFinite(number)) return 'Enter a number.';
            if (field.min !== '' && number < Number(field.min)) return 'Enter ' + field.min + ' or more.';
            if (field.max !== '' && number > Number(field.max)) return 'Enter ' + field.max + ' or less.';
            if (field.step && field.step !== 'any' && field.validity && field.validity.stepMismatch) {
                return Number(field.step) === 1 ? 'Enter a whole number.' : 'Enter a number in steps of ' + field.step + '.';
            }
        }
        if (type === 'date') {
            if (field.min && value < field.min) return 'Choose a date from ' + field.min + ' onwards.';
            if (field.max && value > field.max) return 'Choose a date up to ' + field.max + '.';
        }
        return '';
    }

    function holderFor(field) {
        var form = field.form;
        var name = field.name;
        var holder = form ? form.querySelector('[data-error-for="' + CSS.escape(name) + '"]') : null;
        if (!holder && /\[\]$/.test(name) && form) {
            holder = form.querySelector('[data-error-for="' + CSS.escape(name.slice(0, -2)) + '"]');
        }
        if (!holder) {
            var anchor = (field.type === 'radio' || field.type === 'checkbox')
                ? (field.closest('fieldset') || field.closest('label') || field)
                : field;
            holder = document.createElement('span');
            holder.className = 'hm-field-error';
            holder.setAttribute('data-error-for', name);
            holder.setAttribute('data-made-by-check', '');
            anchor.insertAdjacentElement('afterend', holder);
        }
        if (!holder.id) holder.id = 'err-' + Math.random().toString(36).slice(2, 9);
        if (!holder.hasAttribute('aria-live')) holder.setAttribute('aria-live', 'polite');
        return holder;
    }

    function show(field, message) {
        var holder = message ? holderFor(field) : (field.form && field.form.querySelector('[data-error-for="' + CSS.escape(field.name) + '"]'));
        if (message) {
            field.setAttribute('aria-invalid', 'true');
            var described = (field.getAttribute('aria-describedby') || '').split(' ').filter(Boolean);
            if (described.indexOf(holder.id) === -1) {
                described.push(holder.id);
                field.setAttribute('aria-describedby', described.join(' '));
            }
        } else {
            field.removeAttribute('aria-invalid');
        }
        if (holder) holder.textContent = message;
    }

    function check(field) {
        if (!isCheckable(field)) {
            if (field.getAttribute('aria-invalid') === 'true') show(field, '');
            return true;
        }
        var message = problemWith(field);
        if (field.type === 'radio' && field.form) {
            field.form.querySelectorAll('input[type="radio"][name="' + CSS.escape(field.name) + '"]').forEach(function (r) {
                if (message) { r.setAttribute('aria-invalid', 'true'); } else { r.removeAttribute('aria-invalid'); }
            });
        }
        show(field, message);
        return message === '';
    }

    function wantsChecking(form) {
        return form && form.tagName === 'FORM'
            && (form.getAttribute('method') || 'get').toLowerCase() === 'post'
            && form.dataset.skipCheck === undefined;
    }

    document.querySelectorAll('form').forEach(function (form) {
        if (wantsChecking(form)) form.noValidate = true;
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!wantsChecking(form)) return;

        var firstBad = null;
        var seenRadio = {};
        Array.prototype.forEach.call(form.elements, function (field) {
            if (!field.name || field.tagName === 'BUTTON' || field.tagName === 'FIELDSET') return;
            if (field.type === 'radio') {
                if (seenRadio[field.name]) return;
                seenRadio[field.name] = true;
            }
            if (!check(field) && !firstBad) firstBad = field;
        });

        if (firstBad) {
            event.preventDefault();
            event.stopPropagation();
            var alertBox = form.querySelector('.hm-form-alert');
            if (alertBox) {
                alertBox.textContent = 'Please check the highlighted fields.';
                alertBox.hidden = false;
            }
            firstBad.scrollIntoView({ block: 'center', behavior: 'smooth' });
            firstBad.focus({ preventScroll: true });
        }
    }, true);

    document.addEventListener('focusout', function (event) {
        var field = event.target;
        if (!field.form || !wantsChecking(field.form) || field.type === 'radio' || field.type === 'file') return;
        if ((field.value || '') === '' && field.getAttribute('aria-invalid') !== 'true') return;
        check(field);
    });

    function recheck(event) {
        var field = event.target;
        if (!field.form || !wantsChecking(field.form)) return;
        if (field.getAttribute('aria-invalid') === 'true' || field.type === 'file' || field.type === 'checkbox') check(field);
        if (field.id) {
            field.form.querySelectorAll('[data-match="' + CSS.escape(field.id) + '"]').forEach(function (confirmField) {
                if (confirmField.value !== '') check(confirmField);
            });
        }
        if (field.type === 'radio') check(field);
    }
    document.addEventListener('input', recheck);
    document.addEventListener('change', recheck);

    document.querySelectorAll('input[data-password-rules]').forEach(function (input) {
        var list = document.getElementById(input.dataset.passwordRules);
        if (!list) return;

        function update() {
            list.querySelectorAll('[data-rule]').forEach(function (item) {
                var rule = passwordRules[item.dataset.rule];
                item.classList.toggle('is-met', !!rule && rule(input.value));
            });
        }

        input.addEventListener('input', update);
        update();
    });
})();
