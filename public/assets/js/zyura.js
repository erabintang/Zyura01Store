/* ==========================================================================
   ZYURA01 Store — interaksi tanpa build tool
   - Navigasi instan (prefetch + swap DOM, ala Turbo) => pindah halaman tanpa reload
   - Submit form async (fetch) + refresh halus tanpa kehilangan posisi
   - Accordion pembayaran, QRIS dinamis, copy, qty, dialog, polling notifikasi
   ========================================================================== */
(function () {
    'use strict';

    var prefetchCache = new Map();
    var MAX_CACHE = 20;
    var currentController = null;

    /* ------------------------------------------------------------- helpers */
    function $(sel, root) { return (root || document).querySelector(sel); }
    function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    function csrf() {
        var meta = $('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function toast(message, tone) {
        if (!message) return;

        // Semua notifikasi memakai SweetAlert (bukan alert() bawaan browser).
        if (window.Swal) {
            var icons = { success: 'success', error: 'error', warning: 'warning', info: 'info' };
            window.Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icons[tone] || 'info',
                title: String(message),
                showConfirmButton: false,
                timer: 3200,
                timerProgressBar: true
            });
            return;
        }

        var el = $('.flyout');
        if (!el) {
            el = document.createElement('div');
            el.className = 'flyout';
            el.setAttribute('role', 'status');
            el.setAttribute('aria-live', 'polite');
            document.body.appendChild(el);
        }
        el.textContent = message;
        el.style.background = tone === 'error' ? '#A1332F' : (tone === 'success' ? '#3F6B22' : '#3E2415');
        el.classList.add('show');
        clearTimeout(el._timer);
        el._timer = setTimeout(function () { el.classList.remove('show'); }, 3200);
    }

    /* ------------------------------------------- konfirmasi & flash (Swal) */
    var confirmedForms = new WeakSet();

    function askConfirm(text, options) {
        if (!window.Swal) return Promise.resolve(true);

        var opts = options || {};

        return window.Swal.fire({
            icon: opts.icon || 'warning',
            title: opts.title || 'Konfirmasi',
            text: text || 'Lanjutkan tindakan ini?',
            showCancelButton: true,
            confirmButtonText: opts.confirmText || 'Ya, lanjutkan',
            cancelButtonText: opts.cancelText || 'Batal',
            confirmButtonColor: opts.danger === false ? '#3F6B22' : '#A1332F',
            cancelButtonColor: '#6B5A4E',
            reverseButtons: true,
            focusCancel: true
        }).then(function (result) { return !!result.isConfirmed; });
    }

    /**
     * Form dengan atribut data-confirm tidak langsung dikirim: tampilkan
     * dialog SweetAlert lebih dulu, lalu kirim setelah pembeli menekan
     * "Ya, lanjutkan". Setelah dikonfirmasi, form ditandai agar tidak
     * memunculkan dialog dua kali.
     */
    function bindConfirm() {
        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (!form.hasAttribute('data-confirm')) return;

            if (confirmedForms.has(form)) {
                confirmedForms.delete(form);
                return;
            }

            // Tanpa SweetAlert jangan memakai confirm() bawaan browser:
            // biarkan form terkirim seperti biasa.
            if (!window.Swal) return;

            event.preventDefault();
            event.stopPropagation();

            askConfirm(form.getAttribute('data-confirm')).then(function (ok) {
                if (!ok) return;

                confirmedForms.add(form);

                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        }, true);
    }

    /** Ubah flash server-rendered + error validasi menjadi SweetAlert. */
    function initFlash() {
        $$('.flash').forEach(function (el) {
            var tone = 'info';
            ['success', 'error', 'warning', 'info'].forEach(function (name) {
                if (el.classList.contains('flash--' + name)) tone = name;
            });

            var list = el.querySelector('ul');
            var items = list ? $$('li', list).map(function (li) { return li.textContent.trim(); }) : [];
            var heading = el.querySelector('strong');
            var message = (heading ? heading.textContent : el.textContent).trim();

            el.remove();

            if (items.length) {
                var rows = items.map(function (item) {
                    var safe = item
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;');
                    return '<li style="margin:4px 0;">' + safe + '</li>';
                }).join('');

                if (window.Swal) {
                    window.Swal.fire({
                        icon: tone === 'success' ? 'success' : 'error',
                        title: message || 'Periksa kembali isian berikut:',
                        html: '<ul style="text-align:left;padding-left:18px;margin:0;">' + rows + '</ul>',
                        confirmButtonText: 'Mengerti',
                        confirmButtonColor: '#3E2415'
                    });
                    return;
                }
            }

            toast(message, tone);
        });
    }

    function progress(show) {
        var bar = $('#nav-progress');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'nav-progress';
            bar.style.cssText = 'position:fixed;top:0;left:0;height:3px;width:0;background:#F7941D;z-index:9999;transition:width .25s ease,opacity .3s ease;box-shadow:0 0 8px rgba(247,148,29,.7)';
            document.body.appendChild(bar);
        }
        bar.style.opacity = '1';
        bar.style.width = show === 'done' ? '100%' : '55%';
        if (show === 'done') {
            setTimeout(function () { bar.style.opacity = '0'; bar.style.width = '0'; }, 260);
        }
    }

    /* --------------------------------------------------- instant navigation */
    function isNavigable(anchor, event) {
        if (!anchor || anchor.target === '_blank' || anchor.hasAttribute('download')) return false;
        if (event && (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0)) return false;
        if (anchor.dataset.noInstant !== undefined) return false;

        var href = anchor.getAttribute('href');
        if (!href || href.charAt(0) === '#') return false;
        if (/^(mailto:|tel:|javascript:)/i.test(href)) return false;
        if (anchor.origin !== window.location.origin) return false;

        var url = new URL(anchor.href);
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return false;

        return true;
    }

    function prefetch(url) {
        if (prefetchCache.has(url) || prefetchCache.size >= MAX_CACHE) return;
        fetch(url, { headers: { 'X-Prefetch': '1', 'Accept': 'text/html' }, credentials: 'same-origin' })
            .then(function (res) {
                if (!res.ok) return null;
                var type = res.headers.get('content-type') || '';
                return type.indexOf('text/html') > -1 ? res.text() : null;
            })
            .then(function (html) { if (html) prefetchCache.set(url, html); })
            .catch(function () {});
    }

    function applyHtml(html, url, push) {
        // Tutup dialog SweetAlert yang masih terbuka sebelum DOM diganti,
        // supaya kontainer dialog tidak tertinggal dalam keadaan setengah jadi.
        if (window.Swal && window.Swal.isVisible && window.Swal.isVisible()) {
            window.Swal.close();
        }

        var doc = new DOMParser().parseFromString(html, 'text/html');
        if (!doc.body || !doc.querySelector('main, .panel-main, .auth-shell')) {
            window.location.href = url;
            return;
        }

        document.title = doc.title;
        var meta = doc.querySelector('meta[name="csrf-token"]');
        if (meta) {
            var current = $('meta[name="csrf-token"]');
            if (current) current.setAttribute('content', meta.getAttribute('content'));
        }

        document.body.className = doc.body.className;
        document.body.innerHTML = doc.body.innerHTML;
        runInlineScripts(document.body);

        if (push) {
            history.pushState({ url: url, scrollY: 0 }, '', url);
        }

        window.scrollTo({ top: 0, behavior: 'instant' in document.documentElement.style ? 'instant' : 'auto' });
        initAll(document);
    }

    function runInlineScripts(root) {
        $$('script:not([src])', root).forEach(function (original) {
            var type = original.getAttribute('type') || '';
            if (type && !/^(text|application)\/(javascript|ecmascript)$/i.test(type)) return;

            var script = document.createElement('script');
            Array.prototype.forEach.call(original.attributes, function (attribute) {
                script.setAttribute(attribute.name, attribute.value);
            });
            script.textContent = original.textContent;
            original.parentNode.replaceChild(script, original);
        });
    }

    function navigate(url, push) {
        if (push === undefined) push = true;

        if (currentController) currentController.abort();
        currentController = new AbortController();
        progress(true);

        var cached = prefetchCache.get(url);

        var loader = cached
            ? Promise.resolve(cached)
            : fetch(url, { headers: { 'X-Async': '1', 'Accept': 'text/html' }, credentials: 'same-origin', signal: currentController.signal })
                .then(function (res) {
                    if (res.redirected) return { redirected: res.url, html: null };
                    return res.text().then(function (html) { return { html: html }; });
                });

        loader.then(function (result) {
            if (result && result.redirected) {
                window.location.href = result.redirected;
                return;
            }

            var html = result && result.html ? result.html : result;
            var doSwap = function () { applyHtml(html, url, push); progress('done'); };

            if (document.startViewTransition && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.startViewTransition(doSwap);
            } else {
                doSwap();
            }
        }).catch(function (err) {
            if (err && err.name === 'AbortError') return;
            window.location.href = url;
        });
    }

    function bindNavigation() {
        document.addEventListener('click', function (event) {
            var anchor = event.target.closest('a');
            if (!isNavigable(anchor, event)) return;
            event.preventDefault();
            navigate(anchor.href, true);
        });

        document.addEventListener('mouseover', function (event) {
            var anchor = event.target.closest('a');
            if (!anchor || !isNavigable(anchor, null)) return;
            prefetch(anchor.href);
        }, { passive: true });

        document.addEventListener('touchstart', function (event) {
            var anchor = event.target.closest('a');
            if (!anchor || !isNavigable(anchor, null)) return;
            prefetch(anchor.href);
        }, { passive: true });

        window.addEventListener('popstate', function (event) {
            if (event.state && event.state.url) {
                navigate(event.state.url, false);
            }
        });
    }

    /* --------------------------------------------------------- async forms */
    function bindAsyncForms() {
        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (!form.hasAttribute('data-async')) return;

            event.preventDefault();

            var button = form.querySelector('[type="submit"]');
            if (button) {
                if (button.disabled) return;
                button.classList.add('is-loading');
                button.disabled = true;
            }

            var isMultipart = form.enctype === 'multipart/form-data';
            var succeeded = false;

            fetch(form.action || window.location.href, {
                method: (form.getAttribute('method') || 'POST').toUpperCase(),
                body: new FormData(form),
                headers: {
                    'X-Async': '1',
                    'X-CSRF-TOKEN': csrf(),
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            })
                .then(function (res) {
                    var type = res.headers.get('content-type') || '';
                    if (type.indexOf('application/json') === -1) {
                        return res.text().then(function (html) {
                            return { html: html, url: res.url, ok: res.ok };
                        });
                    }
                    return res.json().then(function (json) { return { json: json, ok: res.ok }; });
                })
                .then(function (result) {
                    if (result.json) {
                        var payload = result.json;
                        if (payload.message) toast(payload.message, payload.ok === false || result.ok === false ? 'error' : 'success');
                        if (payload.ok === false || result.ok === false) {
                            if (payload.errors) {
                                var first = Object.values(payload.errors)[0];
                                if (first) toast(Array.isArray(first) ? first[0] : first, 'error');
                            }
                            return;
                        }
                        succeeded = true;
                        if (payload.redirect) { navigate(payload.redirect, true); return; }
                        if (typeof payload.count === 'number') updateCartBadge(payload.count);
                        refreshInPlace();
                        return;
                    }

                    if (result.html) {
                        succeeded = result.ok;
                        var finalUrl = result.url || window.location.href;
                        applyHtml(result.html, finalUrl, false);
                    }
                })
                .catch(function () { toast('Koneksi bermasalah. Coba lagi.', 'error'); })
                .finally(function () {
                    if (button) { button.classList.remove('is-loading'); button.disabled = false; }
                    if (isMultipart && succeeded) form.reset();
                });
        });
    }

    function refreshInPlace() {
        var url = window.location.href;
        prefetchCache.delete(url);
        navigate(url, false);
    }

    /* ------------------------------------------------------------ accordion */
    var accordionDelegated = false;

    function bindAccordion() {
        // Listener dipasang sekali saja. Sebelumnya listener terpasang ulang
        // setiap navigasi instan sehingga akordeon terbuka lalu langsung
        // tertutup lagi (tampak seperti glitch).
        if (!accordionDelegated) {
            accordionDelegated = true;
            document.addEventListener('click', function (event) {
                var head = event.target.closest('[data-acc-toggle]');
                if (!head) return;

                var item = head.closest('.acc-item');
                if (!item) return;
                var group = head.closest('.accordion');
                var open = item.classList.contains('open');

                if (group && group.hasAttribute('data-acc-single')) {
                    Array.prototype.forEach.call(group.querySelectorAll('.acc-item'), function (el) { el.classList.remove('open'); });
                }

                item.classList.toggle('open', !open);
                head.setAttribute('aria-expanded', String(!open));
            });
        }

        $$('.acc-item').forEach(function (item, index) {
            var head = item.querySelector('[data-acc-toggle]');
            if (head && !head.hasAttribute('aria-expanded')) head.setAttribute('aria-expanded', item.classList.contains('open') ? 'true' : 'false');
            if (head && !head.id) head.id = 'acc-head-' + index;
        });
    }

    /* ---------------------------------------------------------------- copy */
    function bindCopy() {
        document.addEventListener('click', function (event) {
            var btn = event.target.closest('[data-copy]');
            if (!btn) return;

            var value = btn.getAttribute('data-copy');
            var done = function () {
                var original = btn.innerHTML;
                btn.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';
                setTimeout(function () { btn.innerHTML = original; }, 1500);
            };
            var fallback = function () {
                var input = document.createElement('textarea');
                input.value = value;
                input.setAttribute('readonly', '');
                input.style.position = 'fixed';
                input.style.opacity = '0';
                document.body.appendChild(input);
                input.select();

                var copied = false;
                try {
                    copied = document.execCommand('copy');
                } catch (error) {
                    copied = false;
                }
                input.remove();

                if (copied) done();
                else toast('Tidak dapat menyalin. Salin teks secara manual.', 'error');
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(value).then(done).catch(fallback);
            } else {
                fallback();
            }
        });
    }

    /* ----------------------------------------------------------------- qty */
    function bindQty() {
        document.addEventListener('click', function (event) {
            var btn = event.target.closest('[data-qty-inc], [data-qty-dec]');
            if (!btn) return;

            var box = btn.closest('[data-qty]');
            var input = box && box.querySelector('input');
            if (!input) return;

            var min = parseInt(input.min || '1', 10);
            var max = parseInt(input.max || '99', 10);
            var value = parseInt(input.value || '1', 10);

            value = btn.hasAttribute('data-qty-inc') ? value + 1 : value - 1;
            input.value = Math.min(max, Math.max(min, value));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    /* -------------------------------------------------------- gallery / dialog */
    function bindGallery() {
        document.addEventListener('click', function (event) {
            var thumb = event.target.closest('[data-gallery-thumb]');
            if (!thumb) return;

            var main = $('[data-gallery-main]');
            if (!main) return;

            main.src = thumb.getAttribute('data-gallery-thumb');
            $$('[data-gallery-thumb]').forEach(function (t) { t.classList.remove('active'); });
            thumb.classList.add('active');
        });
    }

    function bindDialogs() {
        document.addEventListener('click', function (event) {
            var opener = event.target.closest('[data-open-dialog]');
            if (opener) {
                var dlg = document.getElementById(opener.getAttribute('data-open-dialog'));
                if (dlg && dlg.showModal) dlg.showModal();
                return;
            }

            var closer = event.target.closest('[data-close-dialog]');
            if (closer) {
                var target = closer.closest('dialog');
                if (target) target.close();
            }
        });
    }

    /* ------------------------------------------------------- mobile nav/side */
    function bindToggles() {
        document.addEventListener('click', function (event) {
            var navToggle = event.target.closest('[data-nav-toggle]');
            if (navToggle) {
                var nav = navToggle.closest('.nav');
                if (nav) nav.classList.toggle('is-open');
            }

            var sideToggle = event.target.closest('[data-side-toggle]');
            if (sideToggle) {
                var shell = $('.panel-shell');
                if (shell) shell.classList.toggle('side-open');
            }

            var scrim = event.target.closest('.side-scrim');
            if (scrim) {
                var panel = $('.panel-shell');
                if (panel) panel.classList.remove('side-open');
            }
        });
    }

    /* ------------------------------------------------------------- QRIS */
    function bindQris() {
        $$('[data-qris]').forEach(function (box) {
            if (box.dataset.ready) return;
            box.dataset.ready = '1';

            var payload = box.getAttribute('data-qris');
            var target = box.querySelector('[data-qris-canvas]');

            if (!payload || !target) {
                var fallback = box.querySelector('[data-qris-fallback]');
                if (fallback) fallback.hidden = false;
                return;
            }

            if (typeof window.QRCode === 'undefined') {
                var img = box.querySelector('[data-qris-fallback]');
                if (img) img.hidden = false;
                return;
            }

            target.innerHTML = '';
            new window.QRCode(target, {
                text: payload,
                width: 200,
                height: 200,
                correctLevel: window.QRCode.CorrectLevel.M
            });

            var download = box.querySelector('[data-qris-download]');
            if (download) {
                download.addEventListener('click', function () {
                    var canvas = target.querySelector('canvas');
                    var image = target.querySelector('img');

                    if (canvas) {
                        var link = document.createElement('a');
                        link.href = canvas.toDataURL('image/png');
                        link.download = download.getAttribute('data-name') || 'qris-zyura01.png';
                        link.click();
                        return;
                    }

                    if (image) {
                        var a = document.createElement('a');
                        a.href = image.src;
                        a.download = download.getAttribute('data-name') || 'qris-zyura01.png';
                        a.click();
                    }
                });
            }
        });
    }

    /* ------------------------------------------------------ method switcher */
    function bindMethodSwitch() {
        document.addEventListener('change', function (event) {
            var radio = event.target.closest('[data-method-radio]');
            if (!radio) return;

            var form = radio.closest('form');
            if (!form) return;

            $$('[data-method-panel]', form).forEach(function (panel) {
                panel.hidden = panel.getAttribute('data-method-panel') !== radio.value;
            });
        });
    }

    /* --------------------------------------------------- notification polling */
    var pollTimer = null;

    function initPolling() {
        if (!document.querySelector('meta[name="user-id"]')) return;
        if (pollTimer) return;

        pollTimer = setInterval(function () {
            fetch('/akun/notifikasi/jumlah', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) {
                    if (!data) return;
                    var badge = $('[data-notif-count]');
                    if (!badge) return;
                    badge.textContent = data.unread;
                    badge.style.display = data.unread > 0 ? 'grid' : 'none';
                })
                .catch(function () {});
        }, 25000);
    }

    /* --------------------------------------------------------- auto dismiss */
    function initAutoDismiss() {
        $$('[data-auto-dismiss]').forEach(function (el) {
            setTimeout(function () {
                el.style.transition = 'opacity .4s ease';
                el.style.opacity = '0';
                setTimeout(function () { el.remove(); }, 420);
            }, 6000);
        });
    }

    /* ------------------------------------------------------ price options async */
    function bindAsyncSelect() {
        document.addEventListener('change', function (event) {
            var select = event.target.closest('[data-price-product]');
            if (!select) return;

            var target = document.querySelector('[data-price-target]');
            if (!target) return;

            target.innerHTML = '<option value="">Memuat opsi harga…</option>';

            var base = select.getAttribute('data-price-product').replace(/\/$/, '');

            fetch(base + '/' + encodeURIComponent(select.value), {
                headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    target.innerHTML = '';
                    (data.options || []).forEach(function (option) {
                        var opt = document.createElement('option');
                        opt.value = option.id;
                        opt.textContent = option.label + ' — ' + option.price_label;
                        target.appendChild(opt);
                    });

                    var hint = document.querySelector('[data-price-stock]');
                    if (hint) hint.textContent = 'Stok Mitra tersedia: ' + (data.stock || 0);
                })
                .catch(function () { target.innerHTML = '<option value="">Gagal memuat opsi harga</option>'; });
        });
    }

    /* -------------------------------------------------------- cart badge */
    function updateCartBadge(count) {
        var link = document.querySelector('a[href$="/keranjang"]');
        if (!link) return;

        var badge = link.querySelector('[data-cart-count]');

        if (count <= 0) {
            if (badge) badge.remove();
            return;
        }

        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'bubble';
            badge.setAttribute('data-cart-count', '');
            link.appendChild(badge);
        }

        badge.textContent = count;
    }

    /* --------------------------------------------------- ongkir & total */
    function formatRupiah(value) {
        return 'Rp ' + Math.round(value).toLocaleString('id-ID');
    }

    function bindCourierTotals() {
        var form = document.querySelector('form[data-subtotal]');
        if (!form) return;

        var subtotal = parseInt(form.getAttribute('data-subtotal') || '0', 10);
        var fee = parseInt(form.getAttribute('data-fee') || '0', 10);
        var feeMin = parseInt(form.getAttribute('data-fee-min') || '500', 10);
        var feeMax = parseInt(form.getAttribute('data-fee-max') || '5000', 10);
        var feeThreshold = parseInt(form.getAttribute('data-fee-threshold') || '500000', 10);
        var shippingEl = document.querySelector('[data-shipping]');
        var feeEl = document.querySelector('[data-fee-display]');
        var grandEl = document.querySelector('[data-grand]');

        function platformFee(base) {
            var ratio = Math.min(Math.max(base, 0) / Math.max(feeThreshold, 1), 1);
            return Math.round(feeMin + (feeMax - feeMin) * ratio);
        }

        function apply() {
            var checked = form.querySelector('input[data-courier]:checked');
            var cost = checked ? parseInt(checked.getAttribute('data-cost') || '0', 10) : 0;
            var currentFee = platformFee(subtotal + cost);

            if (shippingEl) shippingEl.textContent = cost > 0 ? formatRupiah(cost) : 'Gratis';
            if (feeEl) feeEl.textContent = formatRupiah(currentFee);
            if (grandEl) grandEl.textContent = formatRupiah(subtotal + currentFee + cost);
        }

        form.addEventListener('change', function (event) {
            if (event.target.matches('input[data-courier]')) apply();
        });

        apply();
    }

    /* ------------------------------------------------------------ wishlist */
    function bindWishlist() {
        document.addEventListener('click', function (event) {
            var btn = event.target.closest('[data-wishlist]');
            if (!btn) return;

            event.preventDefault();

            fetch(btn.getAttribute('data-wishlist'), {
                method: 'POST',
                headers: { 'X-Async': '1', 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    toast(data.message);
                    btn.classList.toggle('is-active', !!data.added);
                    var icon = btn.querySelector('i');
                    if (icon) {
                        icon.className = data.added ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
                    }
                })
                .catch(function () { toast('Gagal menyimpan wishlist.', 'error'); });
        });
    }

    function initAssistant(root) {
        var scope = root || document;
        var fab = $('#zyura-ai-fab', scope);
        var panel = $('#zyura-ai-panel', scope);
        var closeBtn = $('#zyura-ai-close', scope);
        var messages = $('#zyura-ai-messages', scope);
        var input = $('#zyura-ai-text', scope);
        var sendBtn = $('#zyura-ai-send', scope);
        var micBtn = $('#zyura-ai-mic', scope);
        var ttsToggle = $('#zyura-ai-tts', scope);

        if (fab && panel && closeBtn && messages && input && sendBtn && micBtn && ttsToggle && !fab.dataset.ready) {
            fab.dataset.ready = '1';

            function formatBot(text) {
                var safe = String(text || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;');
                safe = safe.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
                return safe.replace(/\n/g, '<br>');
            }

            function addMsg(text, who) {
                var div = document.createElement('div');
                div.className = 'zyura-ai__msg ' + who;
                if (who === 'bot') {
                    div.innerHTML = formatBot(text);
                } else {
                    div.textContent = text;
                }
                messages.appendChild(div);
                messages.scrollTop = messages.scrollHeight;
            }

            // Suara jawaban: coba layanan TTS server (ElevenLabs). Bila belum
            // diatur atau gagal, pakai suara bawaan browser (Web Speech API)
            // supaya fitur "Dengarkan jawaban" tetap berbunyi.
            function speakWithBrowser(text) {
                if (!text) return;
                if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') {
                    toast('Browser ini belum mendukung suara otomatis.', 'warning');
                    return;
                }

                try {
                    window.speechSynthesis.cancel();
                    var clean = String(text).replace(/https?:\/\/\S+/g, '').replace(/[•*#`]/g, ' ').trim();
                    var utter = new SpeechSynthesisUtterance(clean.slice(0, 600));
                    utter.lang = 'id-ID';
                    utter.rate = 1;
                    utter.pitch = 1;

                    var voices = window.speechSynthesis.getVoices ? window.speechSynthesis.getVoices() : [];
                    var voice = voices.find(function (v) { return /^id[-_]/i.test(v.lang); });
                    if (voice) utter.voice = voice;

                    window.speechSynthesis.speak(utter);
                } catch (error) {
                    toast('Suara tidak dapat diputar di perangkat ini.', 'warning');
                }
            }

            function speakReply(reply) {
                return fetch('/api/ai/tts', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'Accept': 'audio/mpeg' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ text: reply })
                })
                    .then(function (res) {
                        var type = res.headers.get('content-type') || '';
                        if (!res.ok || type.indexOf('audio') === -1) return null;
                        return res.blob();
                    })
                    .then(function (blob) {
                        if (!blob || blob.size < 100) {
                            speakWithBrowser(reply);
                            return;
                        }

                        var audio = new Audio(URL.createObjectURL(blob));
                        var played = audio.play();
                        if (played && played.catch) {
                            played.catch(function () { speakWithBrowser(reply); });
                        }
                    })
                    .catch(function () { speakWithBrowser(reply); });
            }

            function send() {
                var text = (input.value || '').trim();
                if (!text) return;

                addMsg(text, 'user');
                input.value = '';
                fetch('/api/ai/chat', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ message: text })
                })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        var reply = data.reply || 'Tidak ada jawaban.';
                        addMsg(reply, 'bot');
                        if (!ttsToggle.checked) return;

                        return speakReply(reply);
                    })
                    .catch(function () { addMsg('Koneksi bermasalah.', 'bot'); });
            }

            fab.addEventListener('click', function () {
                panel.hidden = !panel.hidden;
                if (!panel.hidden && messages.childElementCount === 0) {
                    addMsg('Halo! Saya asisten ZYURA01. Ada yang bisa dibantu?', 'bot');
                }
            });
            closeBtn.addEventListener('click', function () { panel.hidden = true; });
            sendBtn.addEventListener('click', send);
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') send();
            });

            var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (SpeechRecognition) {
                var recognition = new SpeechRecognition();
                recognition.lang = 'id-ID';
                recognition.continuous = false;
                recognition.onresult = function (event) {
                    input.value = event.results[0][0].transcript;
                    send();
                };
                micBtn.addEventListener('click', function () {
                    try { recognition.start(); } catch (error) {}
                });
            } else {
                micBtn.style.display = 'none';
            }
        }

    }

    /* ------------------------------------------------ tur panduan (tutorial) */
    var TOUR_STEPS = {
        pembeli: [
            { slug: 'dasbor', title: 'Dasbor Pembeli', text: 'Ringkasan pesanan, status pembayaran, dan rekomendasi produk untukmu.' },
            { slug: 'pesanan', title: 'Pesanan Saya', text: 'Pantau status pesanan, batalkan sebelum diproses, dan beri ulasan setelah selesai.' },
            { slug: 'wishlist', title: 'Wishlist', text: 'Simpan produk favorit supaya mudah ditemukan lagi.' },
            { slug: 'alamat', title: 'Alamat Pengiriman', text: 'Tambahkan alamat dan nomor WhatsApp. Alamat wajib diisi sebelum checkout.' },
            { slug: 'notifikasi', title: 'Notifikasi', text: 'Kabar pembayaran dan pengiriman terbaru muncul di sini.' },
            { slug: 'profil', title: 'Profil Akun', text: 'Ubah data akun dan password kapan saja.' }
        ],
        mitra: [
            { slug: 'dasbor', title: 'Dasbor Mitra', text: 'Pantau penjualan, stok, dan aktivitas kemitraan UMKM kamu.' },
            { slug: 'produk', title: 'Produk & Opsi Harga', text: 'Buat produk master, unggah gambar, dan atur opsi harga untuk Bakul.' },
            { slug: 'kemitraan', title: 'Kemitraan', text: 'Setujui atau tolak permohonan Bakul, lalu pantau perjanjiannya.' },
            { slug: 'permintaan-restock', title: 'Permintaan Restock', text: 'Tinjau permintaan stok dari Bakul. Menyetujui berarti stok langsung dikirim (model titip jual).' },
            { slug: 'retur-barang', title: 'Retur Barang', text: 'Setujui pengembalian barang titip jual dari Bakul agar stok masuk kembali ke gudang.' },
            { slug: 'kirim-stok', title: 'Kirim Stok', text: 'Distribusikan stok langsung ke toko Bakul yang sudah aktif.' },
            { slug: 'pesanan', title: 'Pesanan', text: 'Lihat pesanan yang memakai produkmu dan teruskan statusnya.' },
            { slug: 'setoran-bakul', title: 'Setoran Bakul', text: 'Verifikasi setoran harga dasar dari Bakul di halaman ini.' },
            { slug: 'profil-toko', title: 'Profil Toko', text: 'Lengkapi identitas usaha, rekening bank, dan QRIS tokomu.' }
        ],
        bakul: [
            { slug: 'dasbor', title: 'Dasbor Bakul', text: 'Ringkasan penjualan, stok etalase, dan tagihan setoranmu.' },
            { slug: 'reels-promosi', title: 'Reels Promosi', text: 'Unggah video pendek berisi deskripsi dan tandai beberapa produkmu untuk menarik pembeli.' },
            { slug: 'etalase', title: 'Etalase', text: 'Pilih opsi harga dari Mitra lalu tampilkan produk di toko online kamu.' },
            { slug: 'restock-stok', title: 'Restock Stok', text: 'Ajukan tambahan stok ke Mitra. Model titip jual: stok dikirim setelah Mitra menyetujui tanpa pembayaran di muka.' },
            { slug: 'penjualan-luar', title: 'Penjualan Luar', text: 'Catat penjualan WhatsApp atau tunai. Stok berkurang dan kewajiban setoran ke Mitra bertambah.' },
            { slug: 'retur-barang', title: 'Retur Barang', text: 'Ajukan pengembalian barang yang tidak laku atau rusak ke Mitra.' },
            { slug: 'kemitraan', title: 'Kemitraan', text: 'Ajukan kerja sama dengan Mitra UMKM dan tanda tangani perjanjian.' },
            { slug: 'pesanan', title: 'Pesanan', text: 'Proses pesanan pembeli dan perbarui status pengiriman.' },
            { slug: 'konfirmasi-bayar', title: 'Konfirmasi Bayar', text: 'Verifikasi bukti transfer pembeli dengan satu klik.' },
            { slug: 'setoran', title: 'Setoran', text: 'Bayar kewajiban harga dasar ke Mitra dan pantau sisanya.' },
            { slug: 'profil-toko', title: 'Profil Toko', text: 'Atur nama toko, alamat, rekening, dan QRIS.' }
        ],
        super_admin: [
            { slug: 'dasbor', title: 'Dasbor Admin', text: 'Ringkasan seluruh aktivitas platform ZYURA01 Store.' },
            { slug: 'konfirmasi-bayar', title: 'Konfirmasi Bayar', text: 'Verifikasi atau tolak bukti pembayaran dari pembeli.' },
            { slug: 'pesanan', title: 'Pesanan', text: 'Awasi semua pesanan lintas Mitra dan Bakul.' },
            { slug: 'pengguna', title: 'Pengguna', text: 'Kelola akun semua peran, status, dan password.' },
            { slug: 'mitra-umkm', title: 'Mitra UMKM', text: 'Verifikasi dan kelola profil Mitra UMKM.' },
            { slug: 'bakul-ingser', title: 'Bakul Ingser', text: 'Kelola akun Bakul dan hubungan kemitraannya.' },
            { slug: 'setoran', title: 'Setoran', text: 'Pantau tagihan dan setoran harga dasar ke Mitra.' },
            { slug: 'pengaturan', title: 'Pengaturan', text: 'Atur informasi toko, rekening, QRIS, dan form pembayaran.' }
        ]
    };

    var tourState = { index: 0, steps: [] };
    var tourDelegated = false;

    function tourRoot() { return document.getElementById('zyura-tour'); }

    function tourStorageKey() {
        var el = tourRoot();
        return 'zyura_tour_done_v2_' + (el ? (el.getAttribute('data-user') || '0') : '0');
    }

    function tourTarget(slug) {
        var el = document.querySelector('[data-tour="' + slug + '"]');
        if (!el) return null;
        var rect = el.getBoundingClientRect();
        return rect.width === 0 && rect.height === 0 ? null : el;
    }

    function tourPosition() {
        var root = tourRoot();
        if (!root || root.hidden) return;

        var step = tourState.steps[tourState.index];
        var card = root.querySelector('[data-tour-card]');
        var spot = root.querySelector('[data-tour-spot]');
        if (!step || !card || !spot) return;

        var vw = window.innerWidth;
        var vh = window.innerHeight;
        var target = tourTarget(step.slug);

        if (!target) {
            spot.style.display = 'none';
            card.style.left = Math.max(12, (vw - card.offsetWidth) / 2) + 'px';
            card.style.top = Math.max(12, (vh - card.offsetHeight) / 2) + 'px';
            return;
        }

        var rect = target.getBoundingClientRect();
        var pad = 6;

        spot.style.display = 'block';
        spot.style.left = (rect.left - pad) + 'px';
        spot.style.top = (rect.top - pad) + 'px';
        spot.style.width = (rect.width + pad * 2) + 'px';
        spot.style.height = (rect.height + pad * 2) + 'px';

        var cardW = card.offsetWidth;
        var cardH = card.offsetHeight;
        var left = Math.min(Math.max(12, rect.left), Math.max(12, vw - cardW - 12));
        var top = rect.bottom + 10;

        if (top + cardH > vh - 12) {
            top = rect.top - cardH - 10;
        }
        if (top < 12) top = Math.max(12, (vh - cardH) / 2);

        card.style.left = left + 'px';
        card.style.top = top + 'px';
    }

    function tourRender() {
        var root = tourRoot();
        if (!root) return;

        var step = tourState.steps[tourState.index];
        if (!step) return;

        var title = root.querySelector('[data-tour-title]');
        var text = root.querySelector('[data-tour-text]');
        var counter = root.querySelector('[data-tour-step]');
        var prev = root.querySelector('[data-tour-prev]');
        var next = root.querySelector('[data-tour-next]');

        if (title) title.textContent = step.title;
        if (text) text.textContent = step.text;
        if (counter) counter.textContent = 'Langkah ' + (tourState.index + 1) + ' dari ' + tourState.steps.length;
        if (prev) prev.disabled = tourState.index === 0;
        if (next) next.textContent = tourState.index === tourState.steps.length - 1 ? 'Selesai' : 'Lanjut';

        var target = tourTarget(step.slug);
        if (target) {
            target.scrollIntoView({ block: 'center', inline: 'nearest' });
        }

        tourPosition();
        window.requestAnimationFrame(tourPosition);
    }

    function tourClose(completed) {
        var root = tourRoot();
        if (!root) return;

        root.hidden = true;
        root.setAttribute('aria-hidden', 'true');
        document.documentElement.style.overflow = '';

        if (completed) {
            try { localStorage.setItem(tourStorageKey(), '1'); } catch (error) {}
        }
    }

    function startTour() {
        var root = tourRoot();
        if (!root) return;

        var role = root.getAttribute('data-role') || 'pembeli';
        var steps = TOUR_STEPS[role] || TOUR_STEPS.pembeli;
        if (!steps || !steps.length) return;

        tourState = { index: 0, steps: steps };
        root.hidden = false;
        root.removeAttribute('aria-hidden');
        document.documentElement.style.overflow = 'hidden';

        try { sessionStorage.setItem('zyura_tour_prompted', '1'); } catch (error) {}

        tourRender();
    }

    function bindTour() {
        if (tourDelegated) return;
        tourDelegated = true;

        document.addEventListener('click', function (event) {
            var el = event.target instanceof Element ? event.target : null;
            if (!el) return;

            var start = el.closest('[data-tour-start]');
            if (start) {
                event.preventDefault();
                startTour();
                return;
            }

            var root = tourRoot();
            if (!root || root.hidden) return;

            if (el === root || el.closest('[data-tour-skip]')) {
                tourClose(true);
                return;
            }

            if (el.closest('[data-tour-next]')) {
                if (tourState.index >= tourState.steps.length - 1) {
                    tourClose(true);
                    return;
                }
                tourState.index += 1;
                tourRender();
                return;
            }

            if (el.closest('[data-tour-prev]') && tourState.index > 0) {
                tourState.index -= 1;
                tourRender();
            }
        }, true);

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            var root = tourRoot();
            if (root && !root.hidden) tourClose(true);
        });

        window.addEventListener('resize', function () {
            var root = tourRoot();
            if (root && !root.hidden) tourPosition();
        });

        window.addEventListener('scroll', function () {
            var root = tourRoot();
            if (root && !root.hidden) tourPosition();
        }, { passive: true });
    }

    function initTour(root) {
        var scope = root || document;
        var tour = scope.querySelector('#zyura-tour');
        if (!tour) return;

        // Jangan tinggalkan halaman terkunci bila overlay hilang saat navigasi.
        if (tour.hidden) document.documentElement.style.overflow = '';

        if (tour.dataset.auto) return;

        tour.dataset.auto = '1';

        var done = false;
        var prompted = false;

        try {
            done = !!localStorage.getItem(tourStorageKey());
            prompted = sessionStorage.getItem('zyura_tour_prompted') === '1';
        } catch (error) {
            done = false;
        }

        // Tampilkan otomatis sekali untuk pengguna baru di dalam panel.
        if (!done && !prompted && document.querySelector('.side__nav')) {
            setTimeout(function () {
                var el = tourRoot();
                if (el && el.hidden) startTour();
            }, 700);
        }
    }

    /* --------------------------------------------------------------- init */
    function initAll(root) {
        bindAccordion();
        bindQris();
        initAutoDismiss();
        initFlash();
        initPolling();
        bindCourierTotals();
        initAssistant(root);
        initTour(root);
        if (window.ZyuraWysiwyg) window.ZyuraWysiwyg.init(root || document);
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindNavigation();
        bindAsyncForms();
        bindConfirm();
        bindCopy();
        bindQty();
        bindGallery();
        bindDialogs();
        bindToggles();
        bindMethodSwitch();
        bindAsyncSelect();
        bindWishlist();
        bindTour();
        initAll(document);

        if (!history.state) {
            history.replaceState({ url: window.location.href, scrollY: window.scrollY }, '', window.location.href);
        }
    });

    window.Zyura = { toast: toast, navigate: navigate, refresh: refreshInPlace, confirm: askConfirm, alert: askConfirm };
})();
