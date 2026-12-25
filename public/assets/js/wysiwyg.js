/* ==========================================================================
   ZYURA01 WYSIWYG — editor ringan berbasis contenteditable
   Dipakai untuk deskripsi produk, profil usaha, dan konten statis.
   Nilai HTML disimpan ke <textarea> tersembunyi dan disanitasi di server.
   ========================================================================== */
(function () {
    'use strict';

    var TOOLS = [
        { cmd: 'bold', icon: 'fa-bold', label: 'Tebal' },
        { cmd: 'italic', icon: 'fa-italic', label: 'Miring' },
        { cmd: 'underline', icon: 'fa-underline', label: 'Garis bawah' },
        { cmd: 'formatBlock', value: 'H2', icon: 'fa-heading', label: 'Judul bagian' },
        { cmd: 'formatBlock', value: 'H3', icon: 'fa-h3', label: 'Sub judul' },
        { cmd: 'insertUnorderedList', icon: 'fa-list-ul', label: 'Daftar poin' },
        { cmd: 'insertOrderedList', icon: 'fa-list-ol', label: 'Daftar nomor' },
        { cmd: 'formatBlock', value: 'blockquote', icon: 'fa-quote-left', label: 'Kutipan' },
        { cmd: 'createLink', icon: 'fa-link', label: 'Tautan' },
        { cmd: 'removeFormat', icon: 'fa-eraser', label: 'Hapus format' },
        { cmd: 'undo', icon: 'fa-rotate-left', label: 'Urungkan' }
    ];

    function build(container) {
        if (container.dataset.wysiwygReady) return;
        container.dataset.wysiwygReady = '1';

        var textarea = container.querySelector('textarea');
        var area = container.querySelector('[data-wysiwyg-area]');
        var bar = container.querySelector('[data-wysiwyg-bar]');

        if (!textarea || !area || !bar) return;

        if (!area.innerHTML.trim() && textarea.value) {
            area.innerHTML = textarea.value;
        }

        TOOLS.forEach(function (tool) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.title = tool.label;
            btn.setAttribute('aria-label', tool.label);
            btn.innerHTML = '<i class="fa-solid ' + tool.icon + '"></i>';

            btn.addEventListener('mousedown', function (event) {
                event.preventDefault();
            });

            btn.addEventListener('click', function () {
                area.focus();

                if (tool.cmd === 'createLink') {
                    var url = window.prompt('URL tautan:', 'https://');
                    if (!url) return;
                    document.execCommand('createLink', false, url);
                    Array.prototype.forEach.call(area.querySelectorAll('a'), function (a) {
                        a.rel = 'noopener noreferrer nofollow';
                        a.target = '_blank';
                    });
                } else if (tool.cmd === 'formatBlock') {
                    document.execCommand('formatBlock', false, tool.value);
                } else {
                    document.execCommand(tool.cmd, false, null);
                }

                sync();
                markActive();
            });

            bar.appendChild(btn);
        });

        function sync() {
            textarea.value = area.innerHTML.trim();
        }

        function markActive() {
            Array.prototype.forEach.call(bar.querySelectorAll('button'), function (btn, index) {
                var tool = TOOLS[index];
                try {
                    var state = tool.cmd === 'formatBlock' ? null : document.queryCommandState(tool.cmd);
                    btn.classList.toggle('is-on', !!state);
                } catch (e) {
                    btn.classList.remove('is-on');
                }
            });
        }

        area.addEventListener('input', sync);
        area.addEventListener('blur', sync);

        area.addEventListener('paste', function (event) {
            event.preventDefault();
            var text = (event.clipboardData || window.clipboardData).getData('text/plain');
            document.execCommand('insertText', false, text);
            sync();
        });

        area.addEventListener('keyup', markActive);
        area.addEventListener('mouseup', markActive);

        // Enter di judul/blockquote keluar ke paragraf baru.
        area.addEventListener('keydown', function (event) {
            if (event.key === 'Tab') {
                event.preventDefault();
                document.execCommand('insertUnorderedList', false, null);
            }
        });

        var form = container.closest('form');
        if (form) {
            form.addEventListener('submit', sync);
        }

        sync();
    }

    window.ZyuraWysiwyg = {
        init: function (root) {
            Array.prototype.forEach.call((root || document).querySelectorAll('[data-wysiwyg]'), build);
        }
    };
})();
