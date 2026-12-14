// AI use: approach discussed with AI; implemented and modified by me.
(function () {
    'use strict';

    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = tokenMeta ? tokenMeta.getAttribute('content') : '';
    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text) node.textContent = text;
        return node;
    }

    var toastIcons = {
        success: '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        error: '<path d="M12 7v6M12 16.5v.5"/><circle cx="12" cy="12" r="9"/>',
        warning: '<path d="M12 8v5M12 16.5v.5"/><path d="M10.3 4.3L2.6 18a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 4.3a2 2 0 0 0-3.4 0z"/>',
        info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.5v.5"/>'
    };
    var toastBox = null;

    window.hmNotify = function (message, type) {
        if (!message) return;
        type = toastIcons[type] ? type : 'success';
        if (!toastBox) {
            toastBox = el('div', 'hm-toasts');
            toastBox.setAttribute('aria-live', 'polite');
            document.body.appendChild(toastBox);
        }

        var card = el('div', 'hm-toast hm-toast--' + type);
        card.setAttribute('role', type === 'error' ? 'alert' : 'status');
        var icon = el('span', 'hm-toast-icon');
        icon.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true">' + toastIcons[type] + '</svg>';
        var close = el('button', 'hm-toast-close', '×');
        close.type = 'button';
        close.setAttribute('aria-label', 'Close notice');
        card.appendChild(icon);
        card.appendChild(el('p', 'hm-toast-text', message));
        card.appendChild(close);
        toastBox.appendChild(card);

        var timer;
        function remove() {
            clearTimeout(timer);
            card.classList.add('is-leaving');
            setTimeout(function () { card.remove(); }, 200);
        }
        function start() { timer = setTimeout(remove, type === 'error' ? 8000 : 4500); }
        close.addEventListener('click', remove);
        card.addEventListener('mouseenter', function () { clearTimeout(timer); });
        card.addEventListener('mouseleave', start);
        start();
    };

    function openDialog(options) {
        if (typeof HTMLDialogElement === 'undefined') {
            return Promise.resolve(options.cancelText
                ? window.confirm(options.text || options.title)
                : (window.alert(options.text || options.title), true));
        }
        return new Promise(function (resolve) {
            var box = el('dialog', 'hm-dialog hm-dialog--' + (options.icon || 'warning'));
            box.setAttribute('aria-labelledby', 'hm-dialog-title');
            var title = el('h2', 'hm-dialog-title', options.title || 'Are you sure?');
            title.id = 'hm-dialog-title';
            box.appendChild(title);
            if (options.text) box.appendChild(el('p', 'hm-dialog-text', options.text));

            var actions = el('div', 'hm-dialog-actions');
            var cancel = null;
            if (options.cancelText) {
                cancel = el('button', 'hm-button hm-button--outline', options.cancelText);
                cancel.type = 'button';
                cancel.addEventListener('click', function () { box.close('cancel'); });
                actions.appendChild(cancel);
            }
            var ok = el('button', 'hm-button' + (options.icon === 'warning' ? ' hm-button--danger' : ''), options.confirmText || 'OK');
            ok.type = 'button';
            ok.addEventListener('click', function () { box.close('ok'); });
            actions.appendChild(ok);
            box.appendChild(actions);

            box.addEventListener('close', function () {
                resolve(box.returnValue === 'ok');
                box.remove();
            });
            box.addEventListener('click', function (event) {
                if (event.target === box) box.close('cancel');
            });

            document.body.appendChild(box);
            box.showModal();
            (cancel || ok).focus();
        });
    }

    window.hmAlert = function (message, title, type) {
        return openDialog({ title: title || message, text: title ? message : '', icon: type || 'info', confirmText: 'OK' });
    };

    window.hmConfirm = function (options) {
        options = options || {};
        return openDialog({
            title: options.title || 'Are you sure?',
            text: options.text || '',
            icon: options.icon || 'warning',
            confirmText: options.confirmText || 'Yes, continue',
            cancelText: options.cancelText || 'Cancel'
        });
    };

    function addToken(form) {
        if (!csrfToken || (form.getAttribute('method') || '').toUpperCase() !== 'POST') return;
        if (form.querySelector('input[name="csrf_token"]')) return;
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'csrf_token';
        input.value = csrfToken;
        form.appendChild(input);
    }

    document.querySelectorAll('form').forEach(addToken);
    document.addEventListener('submit', function (event) { addToken(event.target); }, true);

    window.hmFetch = function (url, options) {
        options = options || {};
        options.headers = Object.assign({
            'X-CSRF-Token': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }, options.headers || {});
        options.credentials = 'same-origin';
        return fetch(url, options);
    };

    var eyeOpen = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>';
    var eyeShut = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';

    document.querySelectorAll('input[type="password"]').forEach(function (input) {
        if (input.dataset.noToggle !== undefined || input.closest('.hm-password')) return;

        var wrap = document.createElement('div');
        wrap.className = 'hm-password';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'hm-password-toggle';
        button.setAttribute('aria-label', 'Show password');
        button.setAttribute('aria-pressed', 'false');
        button.innerHTML = eyeOpen;
        wrap.appendChild(button);

        button.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.innerHTML = show ? eyeShut : eyeOpen;
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            button.setAttribute('aria-pressed', show ? 'true' : 'false');
            input.focus();
        });
    });

    function confirmOptions(el) {
        return {
            title: el.dataset.confirmTitle || el.dataset.confirm || 'Are you sure?',
            text: el.dataset.confirmText || '',
            confirmText: el.dataset.confirmButton || 'Yes, continue',
            icon: el.dataset.confirmIcon || 'warning'
        };
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.dataset || form.dataset.confirm === undefined || form.dataset.confirmed === '1') return;
        event.preventDefault();
        var submitter = event.submitter;
        hmConfirm(confirmOptions(form)).then(function (ok) {
            if (!ok) return;
            form.dataset.confirmed = '1';
            if (submitter && submitter.name) {
                var hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = submitter.name;
                hidden.value = submitter.value;
                form.appendChild(hidden);
            }
            if (form.dataset.ajax !== undefined) {
                form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
            } else {
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    });

    document.addEventListener('click', function (event) {
        var link = event.target.closest('a[data-confirm]');
        if (!link) return;
        event.preventDefault();
        hmConfirm(confirmOptions(link)).then(function (ok) {
            if (ok) window.location.href = link.href;
        });
    });

    document.addEventListener('click', function (event) {
        var link = event.target.closest('[data-back]');
        if (!link) return;
        var ref = document.referrer;
        var sameSite = ref && ref.indexOf(window.location.origin) === 0 && ref !== window.location.href;
        if (sameSite && window.history.length > 1) {
            event.preventDefault();
            window.history.back();
        }
    });

    function clearErrors(form) {
        form.querySelectorAll('.hm-field-error').forEach(function (el) { el.textContent = ''; });
        form.querySelectorAll('[aria-invalid="true"]').forEach(function (el) { el.removeAttribute('aria-invalid'); });
        var box = form.querySelector('.hm-form-alert');
        if (box) { box.hidden = true; box.textContent = ''; }
    }

    function showErrors(form, data) {
        var first = null;
        Object.keys(data.errors || {}).forEach(function (name) {
            var field = form.querySelector('[name="' + name + '"]');
            var holder = form.querySelector('[data-error-for="' + name + '"]');
            if (field) {
                field.setAttribute('aria-invalid', 'true');
                first = first || field;
            }
            if (holder) holder.textContent = data.errors[name];
        });
        if (data.message) {
            var box = form.querySelector('.hm-form-alert');
            if (box) {
                box.textContent = data.message;
                box.hidden = false;
            } else {
                hmNotify(data.message, 'error');
            }
        }
        if (first) first.focus();
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.dataset || form.dataset.ajax === undefined || event.defaultPrevented) return;
        event.preventDefault();

        if (!form.noValidate && typeof form.reportValidity === 'function' && !form.reportValidity()) return;

        var button = form.querySelector('[type="submit"]');
        var label = button ? button.innerHTML : '';
        if (button) {
            button.disabled = true;
            button.innerHTML = button.dataset.busy || 'Please wait...';
        }
        clearErrors(form);

        hmFetch(form.action, { method: 'POST', body: new FormData(form) })
            .then(function (response) {
                return response.json().catch(function () {
                    return { ok: false, message: 'Something went wrong. Please try again.' };
                });
            })
            .then(function (data) {
                if (data.ok) {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                        return;
                    }
                    if (data.message) hmNotify(data.message, 'success');
                    if (form.dataset.resetOnSuccess !== undefined) form.reset();
                } else {
                    showErrors(form, data);
                }
                form.dataset.confirmed = '';
                if (button) { button.disabled = false; button.innerHTML = label; }
            })
            .catch(function () {
                showErrors(form, { message: 'We could not reach the store. Check your connection and try again.' });
                form.dataset.confirmed = '';
                if (button) { button.disabled = false; button.innerHTML = label; }
            });
    });

    var flash = document.getElementById('hm-flash');
    if (flash) {
        if (flash.dataset.success) hmNotify(flash.dataset.success, 'success');
        if (flash.dataset.error) hmNotify(flash.dataset.error, 'error');
        if (flash.dataset.info) hmNotify(flash.dataset.info, 'info');
    }

    if (!document.getElementById('main-content')) {
        var main = document.querySelector('main') || document.querySelector('.admin-content');
        if (main) {
            main.id = 'main-content';
            main.setAttribute('tabindex', '-1');
        }
    }

    var menuButton = document.querySelector('[data-hm-menu-toggle]');
    if (menuButton) {
        menuButton.addEventListener('click', function () {
            var open = document.body.classList.toggle('hm-menu-open');
            menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    var dropdowns = Array.prototype.slice.call(document.querySelectorAll('[data-hm-dropdown]'));

    function closeDropdowns(except) {
        dropdowns.forEach(function (group) {
            if (group !== except) {
                group.querySelector('.hm-nav-trigger').setAttribute('aria-expanded', 'false');
            }
        });
    }

    dropdowns.forEach(function (group) {
        var trigger = group.querySelector('.hm-nav-trigger');

        trigger.addEventListener('click', function () {
            var open = trigger.getAttribute('aria-expanded') !== 'true';
            closeDropdowns(group);
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        group.addEventListener('focusout', function (event) {
            if (!group.contains(event.relatedTarget)) {
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    });

    if (dropdowns.length || menuButton) {
        document.addEventListener('click', function (event) {
            if (!event.target.closest('[data-hm-dropdown]')) {
                closeDropdowns(null);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;

            var openTrigger = document.querySelector('.hm-nav-trigger[aria-expanded="true"]');
            if (openTrigger) {
                closeDropdowns(null);
                openTrigger.focus();
            } else if (menuButton && document.body.classList.contains('hm-menu-open')) {
                document.body.classList.remove('hm-menu-open');
                menuButton.setAttribute('aria-expanded', 'false');
                menuButton.focus();
            }
        });
    }

    function setWishState(productId, saved) {
        document.querySelectorAll('form[data-wishlist]').forEach(function (form) {
            if (form.querySelector('input[name="product_id"]').value !== productId) return;
            var btn = form.querySelector('.hm-wish-btn');
            btn.classList.toggle('is-saved', saved);
            btn.setAttribute('aria-pressed', saved ? 'true' : 'false');
            btn.setAttribute('aria-label', saved ? 'Remove from wishlist' : 'Save to wishlist');
            btn.title = saved ? 'Saved to your wishlist' : 'Save to wishlist';
            var text = btn.querySelector('[data-wish-text]');
            if (text) text.textContent = saved ? 'Saved' : 'Save';
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.matches || !form.matches('form[data-wishlist]')) return;
        event.preventDefault();
        var btn = form.querySelector('.hm-wish-btn');
        if (btn.disabled) return;
        btn.disabled = true;

        hmFetch(form.action, { method: 'POST', body: new FormData(form) })
            .then(function (response) {
                return response.json().then(function (data) { data.status = response.status; return data; });
            })
            .then(function (data) {
                if (data.status === 401 && data.redirect) {
                    hmNotify(data.message, 'info');
                    setTimeout(function () { window.location.href = data.redirect; }, 1200);
                    return;
                }
                if (!data.ok) { hmNotify(data.message || 'Please try again.', 'error'); return; }
                setWishState(form.querySelector('input[name="product_id"]').value, data.saved);
                document.querySelectorAll('[data-wish-count]').forEach(function (el) {
                    el.textContent = data.count;
                    el.toggleAttribute('data-empty', !data.count);
                });
                hmNotify(data.message, 'success');
                var card = form.closest('[data-wish-item]');
                if (card && !data.saved) {
                    card.remove();
                    if (!document.querySelector('[data-wish-item]')) window.location.reload();
                }
            })
            .catch(function () { hmNotify('We could not reach the store. Please try again.', 'error'); })
            .then(function () { btn.disabled = false; });
    });

    document.querySelectorAll('[data-star-picker]').forEach(function (picker) {
        var output = picker.querySelector('[data-star-label]');
        var words = ['', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'];
        function show() {
            var checked = picker.querySelector('input:checked');
            if (output) output.textContent = checked ? words[checked.value] : 'Choose a rating';
        }
        picker.addEventListener('change', show);
        show();
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.matches || !form.matches('form[data-newsletter]')) return;
        event.preventDefault();
        var btn = form.querySelector('[type="submit"]');
        btn.disabled = true;
        hmFetch(form.action, { method: 'POST', body: new FormData(form) })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                hmNotify(data.message || (data.ok ? 'Thank you for subscribing.' : 'Please check your email address.'), data.ok ? 'success' : 'error');
                if (data.ok) form.reset();
            })
            .catch(function () { hmNotify('We could not reach the store. Please try again.', 'error'); })
            .then(function () { btn.disabled = false; });
    });

    var suggestForm = document.querySelector('form[data-suggest]');
    if (suggestForm) {
        var suggestInput = suggestForm.querySelector('input[type="search"]');
        var suggestBox = suggestForm.querySelector('.lx-suggest');
        var suggestTimer = null;
        var suggestLast = '';
        var suggestActive = -1;

        var closeSuggest = function () {
            suggestBox.hidden = true;
            suggestInput.setAttribute('aria-expanded', 'false');
            suggestInput.removeAttribute('aria-activedescendant');
            suggestActive = -1;
        };
        var suggestOptions = function () { return suggestBox.querySelectorAll('[role="option"]'); };
        var highlight = function (index) {
            var options = suggestOptions();
            if (!options.length) return;
            suggestActive = (index + options.length) % options.length;
            options.forEach(function (o, i) { o.classList.toggle('is-active', i === suggestActive); });
            suggestInput.setAttribute('aria-activedescendant', options[suggestActive].id);
        };
        var option = function (href, i, build) {
            var a = el('a', 'lx-suggest-item');
            a.href = href;
            a.id = 'lx-suggest-' + i;
            a.setAttribute('role', 'option');
            build(a);
            return a;
        };

        var renderSuggest = function (data) {
            suggestBox.innerHTML = '';
            var i = 0;
            (data.categories || []).forEach(function (c) {
                suggestBox.appendChild(option(c.url, i++, function (a) {
                    a.classList.add('is-category');
                    a.appendChild(el('span', 'lx-suggest-kind', 'Category'));
                    a.appendChild(el('strong', '', c.name));
                }));
            });
            (data.products || []).forEach(function (p) {
                suggestBox.appendChild(option(p.url, i++, function (a) {
                    var pic = el('span', 'lx-suggest-pic');
                    if (p.image) { var img = el('img'); img.src = p.image; img.alt = ''; pic.appendChild(img); }
                    a.appendChild(pic);
                    var text = el('span', 'lx-suggest-text');
                    text.appendChild(el('strong', '', p.title));
                    text.appendChild(el('small', '', p.category));
                    a.appendChild(text);
                    a.appendChild(el('span', 'lx-suggest-price', p.price));
                }));
            });
            if (!i) {
                suggestBox.appendChild(el('p', 'lx-suggest-none', 'No matches yet. Press Enter to search the whole shop.'));
            } else if (data.all) {
                suggestBox.appendChild(option(data.all, i, function (a) {
                    a.classList.add('is-all');
                    a.textContent = 'See all results for "' + suggestInput.value.trim() + '"';
                }));
            }
            suggestBox.hidden = false;
            suggestInput.setAttribute('aria-expanded', 'true');
            suggestActive = -1;
        };

        suggestInput.addEventListener('input', function () {
            var q = suggestInput.value.trim();
            clearTimeout(suggestTimer);
            if (q.length < 2) { closeSuggest(); suggestLast = ''; return; }
            suggestTimer = setTimeout(function () {
                if (q === suggestLast) { suggestBox.hidden = false; return; }
                suggestLast = q;
                fetch(suggestForm.dataset.suggest + '?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (data) { if (suggestInput.value.trim() === q) renderSuggest(data); })
                    .catch(closeSuggest);
            }, 200);
        });
        suggestInput.addEventListener('keydown', function (e) {
            if (suggestBox.hidden) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); highlight(suggestActive + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(suggestActive - 1); }
            else if (e.key === 'Escape') { closeSuggest(); }
            else if (e.key === 'Enter' && suggestActive >= 0) {
                e.preventDefault();
                window.location.href = suggestOptions()[suggestActive].href;
            }
        });
        document.addEventListener('click', function (e) {
            if (!suggestForm.contains(e.target)) closeSuggest();
        });
    }

    var compareKey = 'hm-compare';
    var compareMax = 3;
    var compareUrl = document.body.dataset.compareUrl;
    var readCompare = function () {
        try { return JSON.parse(localStorage.getItem(compareKey)) || []; } catch (e) { return []; }
    };
    var saveCompare = function (list) {
        try { localStorage.setItem(compareKey, JSON.stringify(list)); } catch (e) { }
    };

    var compareBar = null;
    var drawCompare = function () {
        var list = readCompare();
        document.querySelectorAll('[data-compare-id]').forEach(function (btn) {
            var on = list.some(function (p) { return p.id === btn.dataset.compareId; });
            btn.classList.toggle('is-on', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            var label = btn.querySelector('[data-compare-label]');
            if (label) label.textContent = on ? 'Comparing' : 'Compare';
        });
        if (!compareUrl || document.querySelector('[data-compare-page]')) return;
        if (!list.length) { if (compareBar) { compareBar.remove(); compareBar = null; } return; }
        if (!compareBar) {
            compareBar = el('aside', 'hm-compare-bar');
            compareBar.setAttribute('aria-label', 'Pieces to compare');
            document.body.appendChild(compareBar);
        }
        compareBar.innerHTML = '';
        var names = el('p', 'hm-compare-names');
        names.appendChild(el('strong', '', 'Compare (' + list.length + '/' + compareMax + '): '));
        names.appendChild(document.createTextNode(list.map(function (p) { return p.title; }).join(', ')));
        compareBar.appendChild(names);
        var go = el('a', 'hm-compare-go', list.length > 1 ? 'Compare now' : 'Add one more to compare');
        go.href = compareUrl + '?ids=' + list.map(function (p) { return p.id; }).join(',');
        if (list.length < 2) { go.setAttribute('aria-disabled', 'true'); go.addEventListener('click', function (e) { e.preventDefault(); }); }
        compareBar.appendChild(go);
        var clear = el('button', 'hm-compare-clear', 'Clear');
        clear.type = 'button';
        clear.addEventListener('click', function () { saveCompare([]); drawCompare(); });
        compareBar.appendChild(clear);
    };

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-compare-id]');
        if (!btn) return;
        e.preventDefault();
        var list = readCompare();
        var id = btn.dataset.compareId;
        var at = list.findIndex(function (p) { return p.id === id; });
        if (at >= 0) {
            list.splice(at, 1);
        } else if (list.length >= compareMax) {
            hmNotify('You can compare up to ' + compareMax + ' pieces. Remove one first.', 'info');
            return;
        } else {
            list.push({ id: id, title: btn.dataset.compareTitle || 'Piece' });
        }
        saveCompare(list);
        drawCompare();
    });

    var shown = document.querySelector('[data-compare-page]');
    if (shown) {
        saveCompare(JSON.parse(shown.dataset.compareItems || '[]'));
    }
    drawCompare();
})();

(function () {
    var notice = document.querySelector('[data-cookie-notice]');
    if (!notice) return;
    notice.hidden = false;
    notice.querySelector('[data-cookie-ok]').addEventListener('click', function () {
        document.cookie = 'hm_cookies_ok=1; max-age=31536000; path=' + notice.getAttribute('data-cookie-path')
            + '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        notice.hidden = true;
    });
})();
