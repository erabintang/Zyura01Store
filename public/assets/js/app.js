/* ==========================================================================
   SMEXPO — interaksi ringan tanpa dependency build tool.
   Semua perilaku ditulis dengan vanilla JS agar tidak butuh NPM/Vite.
   ========================================================================== */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initHeroSlider();
        initHScroll();
        initQty();
        initGallery();
        initCopy();
        initAutoClose();
        initMobileSearchToggle();
        initAccountMenuScroll();
        initLoadMore();
        initSearchScope();
        initConfirmForms();
    });

    /* ------------------------------------------- Konfirmasi form berbahaya */
    function initConfirmForms() {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (! window.confirm(form.getAttribute('data-confirm'))) {
                    event.preventDefault();
                }
            });
        });
    }

    /* ------------------------------------------------ Muat lebih banyak */
    function initLoadMore() {
        var grid = document.querySelector('[data-load-more-grid]');
        var button = document.querySelector('[data-load-more]');
        if (!grid || !button) return;

        var step = parseInt(button.getAttribute('data-step') || '6', 10);

        button.addEventListener('click', function () {
            var hidden = grid.querySelectorAll('.product-card.is-hidden');
            for (var i = 0; i < step && i < hidden.length; i++) {
                hidden[i].classList.remove('is-hidden');
            }

            if (!grid.querySelector('.product-card.is-hidden')) {
                button.parentNode.style.display = 'none';
            }
        });
    }

    /* -------------------------------------- Cari produk atau cari toko */
    function initSearchScope() {
        var select = document.querySelector('[data-search-filter]');
        if (!select) return;

        var form = select.closest('form');
        var productAction = form.getAttribute('data-product-action');
        var storeAction = form.getAttribute('data-store-action');

        select.addEventListener('change', function () {
            form.action = select.value === 'toko' ? storeAction : productAction;
            var input = form.querySelector('input[name="q"]');
            if (input) {
                input.placeholder = select.value === 'toko' ? 'Cari nama toko' : 'Beras organik murah';
            }
        });
    }

    /* ------------------------------------- Pastikan menu aktif terlihat */
    function initAccountMenuScroll() {
        var menu = document.querySelector('.account-menu');
        var active = menu && menu.querySelector('a.active');
        if (!menu || !active) return;

        if (menu.scrollWidth > menu.clientWidth) {
            menu.scrollLeft = Math.max(0, active.offsetLeft - menu.clientWidth / 2 + active.offsetWidth / 2);
        }
    }

    /* ------------------------------------------------------- Hero slider */
    function initHeroSlider() {
        var slider = document.querySelector('[data-hero-slider]');
        if (!slider) return;

        var track = slider.querySelector('.hero-track');
        var slides = slider.querySelectorAll('.hero-slide');
        var dots = slider.querySelectorAll('.hero-dots button');
        var index = 0;
        var timer = null;

        function show(next) {
            index = (next + slides.length) % slides.length;
            track.style.transform = 'translateX(-' + index * 100 + '%)';
            dots.forEach(function (dot, i) {
                dot.classList.toggle('active', i === index);
            });
        }

        function start() {
            stop();
            timer = setInterval(function () { show(index + 1); }, 5500);
        }

        function stop() {
            if (timer) clearInterval(timer);
        }

        var prev = slider.querySelector('.hero-prev');
        var next = slider.querySelector('.hero-next');
        if (prev) prev.addEventListener('click', function () { show(index - 1); start(); });
        if (next) next.addEventListener('click', function () { show(index + 1); start(); });
        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () { show(i); start(); });
        });

        slider.addEventListener('mouseenter', stop);
        slider.addEventListener('mouseleave', start);

        var startX = null;
        slider.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
        slider.addEventListener('touchend', function (e) {
            if (startX === null) return;
            var delta = e.changedTouches[0].clientX - startX;
            if (Math.abs(delta) > 40) show(index + (delta < 0 ? 1 : -1));
            startX = null;
            start();
        });

        show(0);
        start();
    }

    /* ------------------------------------------- Horizontal scroll rows */
    function initHScroll() {
        document.querySelectorAll('[data-hscroll]').forEach(function (wrap) {
            var row = wrap.querySelector('.hscroll, .reels-row');
            if (!row) return;

            var prev = wrap.querySelector('.hscroll-arrow.prev');
            var next = wrap.querySelector('.hscroll-arrow.next');

            function step() {
                return Math.max(220, row.clientWidth * 0.8);
            }

            if (prev) prev.addEventListener('click', function () { row.scrollBy({ left: -step(), behavior: 'smooth' }); });
            if (next) next.addEventListener('click', function () { row.scrollBy({ left: step(), behavior: 'smooth' }); });

            function sync() {
                if (prev) prev.style.opacity = row.scrollLeft <= 4 ? '0' : '1';
                if (next) next.style.opacity = row.scrollLeft + row.clientWidth >= row.scrollWidth - 4 ? '0' : '1';
            }
            row.addEventListener('scroll', sync);
            sync();
        });
    }

    /* ------------------------------------------------- Quantity steppers */
    function initQty() {
        document.querySelectorAll('[data-qty]').forEach(function (box) {
            var input = box.querySelector('input');
            if (!input) return;
            var min = parseInt(input.min || '1', 10);
            var max = parseInt(input.max || '999', 10);
            var decrease = box.querySelector('[data-qty-dec]');
            var increase = box.querySelector('[data-qty-inc]');

            function set(value) {
                var next = Math.min(max, Math.max(min, value));
                input.value = next;
            }

            if (decrease) decrease.addEventListener('click', function () { set(parseInt(input.value || '1', 10) - 1); });
            if (increase) increase.addEventListener('click', function () { set(parseInt(input.value || '1', 10) + 1); });
            input.addEventListener('change', function () { set(parseInt(input.value || '1', 10)); });
        });
    }

    /* -------------------------------------------------- Product gallery */
    function initGallery() {
        var main = document.querySelector('[data-gallery-main]');
        if (!main) return;
        document.querySelectorAll('[data-gallery-thumb]').forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                main.src = thumb.getAttribute('data-gallery-thumb');
                document.querySelectorAll('[data-gallery-thumb]').forEach(function (t) { t.classList.remove('active'); });
                thumb.classList.add('active');
            });
        });
    }

    /* ------------------------------------------------------ Copy to clip */
    function initCopy() {
        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var value = btn.getAttribute('data-copy');
                var done = function () {
                    var original = btn.innerHTML;
                    btn.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';
                    setTimeout(function () { btn.innerHTML = original; }, 1600);
                };
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(value).then(done).catch(done);
                } else {
                    done();
                }
            });
        });
    }

    /* ------------------------------------------- Auto close flash alerts */
    function initAutoClose() {
        document.querySelectorAll('[data-auto-dismiss]').forEach(function (el) {
            setTimeout(function () {
                el.style.transition = 'opacity .4s';
                el.style.opacity = '0';
                setTimeout(function () { el.remove(); }, 420);
            }, 5000);
        });
    }

    /* ----------------------------------------- Mobile search toggle badge */
    function initMobileSearchToggle() {
        var toggle = document.querySelector('[data-search-toggle]');
        var panel = document.querySelector('.mobile-search');
        if (!toggle || !panel) return;
        toggle.addEventListener('click', function (event) {
            event.preventDefault();
            var input = panel.querySelector('input');
            panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            if (input) input.focus();
        });
    }
})();
