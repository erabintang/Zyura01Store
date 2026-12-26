/* ==========================================================================
   ZYURA01 Store — unggah berkas berpotongan (chunk upload)
   - Input file dengan atribut data-chunk-upload dipecah menjadi potongan
     kecil (512 KB) lalu dikirim ke /unggah/potongan dan digabung di
     /unggah/gabung. Hasilnya token yang ditempel sebagai input tersembunyi.
   - Tujuan: unggahan gambar/video besar tetap ringan dan tidak memutus
     koneksi. Bila JavaScript mati, formulir tetap terkirim biasa.
   ========================================================================== */
(function () {
    'use strict';

    var CHUNK_SIZE = 512 * 1024; // 512 KB per potongan
    var CHUNK_URL = '/unggah/potongan';
    var MERGE_URL = '/unggah/gabung';

    function csrf() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function toast(message, tone) {
        if (window.Zyura && window.Zyura.toast) {
            window.Zyura.toast(message, tone);
            return;
        }
        if (window.Swal) {
            window.Swal.fire({
                toast: true, position: 'top-end', icon: tone || 'info',
                title: String(message), showConfirmButton: false, timer: 3200
            });
            return;
        }
        console.log(message);
    }

    function formatSize(bytes) {
        if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + ' MB';
        if (bytes >= 1024) return Math.round(bytes / 1024) + ' KB';
        return bytes + ' B';
    }

    function randomId() {
        var id = 'u';
        while (id.length < 32) {
            id += Math.random().toString(36).slice(2);
        }
        return id.slice(0, 32);
    }

    function statusBox(input) {
        var field = input.closest('.field') || input.parentNode;
        var box = field ? field.querySelector('[data-upload-status]') : null;
        if (!box) {
            box = document.createElement('div');
            box.setAttribute('data-upload-status', '');
            if (field) field.appendChild(box);
        }
        return box;
    }

    function render(input, files, percent, message, tone) {
        var box = statusBox(input);
        if (!box) return;

        var list = (files || []).map(function (file) {
            return '<div class="upload-item"><i class="fa-solid fa-file-arrow-up"></i> ' +
                '<span class="truncate">' + String(file.name).replace(/</g, '&lt;') + '</span>' +
                '<span class="tiny muted">' + formatSize(file.size) + '</span></div>';
        }).join('');

        box.innerHTML =
            '<div class="upload-status' + (tone ? ' upload-status--' + tone : '') + '">' +
                (list ? '<div class="upload-items">' + list + '</div>' : '') +
                '<div class="upload-bar"><span style="width:' + Math.max(0, Math.min(100, percent || 0)) + '%"></span></div>' +
                '<div class="upload-msg">' + (message || '') + '</div>' +
            '</div>';
    }

    function clearHidden(input) {
        var form = input.closest('form');
        if (!form) return;
        Array.prototype.forEach.call(form.querySelectorAll('[data-upload-token]'), function (el) {
            el.remove();
        });
    }

    async function uploadOne(input, file, onProgress) {
        var purpose = input.getAttribute('data-upload-purpose') || 'image';
        var uploadId = randomId();
        var totalChunks = Math.max(1, Math.ceil(file.size / CHUNK_SIZE));

        for (var index = 0; index < totalChunks; index++) {
            var start = index * CHUNK_SIZE;
            var blob = file.slice(start, Math.min(file.size, start + CHUNK_SIZE));
            var body = new FormData();
            body.append('upload_id', uploadId);
            body.append('chunk_index', String(index));
            body.append('total_chunks', String(totalChunks));
            body.append('file_name', file.name);
            body.append('file_size', String(file.size));
            body.append('purpose', purpose);
            body.append('chunk', blob, 'blob');

            var res = await fetch(CHUNK_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
                credentials: 'same-origin',
                body: body
            });

            var data = await res.json().catch(function () { return {}; });
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Potongan gagal diunggah. Periksa koneksi lalu coba lagi.');
            }
            onProgress((index + 1) / totalChunks);
        }

        var merge = new FormData();
        merge.append('upload_id', uploadId);
        merge.append('purpose', purpose);

        var res2 = await fetch(MERGE_URL, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
            credentials: 'same-origin',
            body: merge
        });
        var data2 = await res2.json().catch(function () { return {}; });
        if (!res2.ok || !data2.ok || !data2.token) {
            throw new Error(data2.message || 'Berkas gagal digabung. Coba lagi.');
        }

        return data2.token;
    }

    async function handleFiles(input) {
        var files = Array.prototype.slice.call(input.files || []);
        var state = input._chunkUpload || (input._chunkUpload = { uploading: false, tokens: [] });

        clearHidden(input);
        state.tokens = [];

        if (!files.length) {
            statusBox(input).innerHTML = '';
            return;
        }

        var maxFiles = parseInt(input.getAttribute('data-upload-max-files') || '1', 10);
        var maxKb = parseInt(input.getAttribute('data-upload-max-kb') || '5120', 10);
        var purpose = input.getAttribute('data-upload-purpose') || 'image';

        if (files.length > maxFiles) {
            toast('Maksimal ' + maxFiles + ' berkas untuk kolom ini.', 'error');
            input.value = '';
            statusBox(input).innerHTML = '';
            return;
        }

        for (var i = 0; i < files.length; i++) {
            if (files[i].size > maxKb * 1024) {
                toast('Berkas "' + files[i].name + '" terlalu besar. Maksimal ' + Math.round(maxKb / 1024) + ' MB.', 'error');
                input.value = '';
                statusBox(input).innerHTML = '';
                return;
            }
            if (files[i].size < 1) {
                toast('Berkas "' + files[i].name + '" kosong.', 'error');
                input.value = '';
                statusBox(input).innerHTML = '';
                return;
            }
        }

        if (purpose === 'video' && files.length !== 1) {
            toast('Pilih satu video saja.', 'error');
            input.value = '';
            statusBox(input).innerHTML = '';
            return;
        }

        state.uploading = true;
        input.disabled = true;

        var tokens = [];
        try {
            for (var f = 0; f < files.length; f++) {
                var label = 'Mengunggah ' + (purpose === 'video' ? 'video' : 'gambar') +
                    ' ' + (f + 1) + '/' + files.length + ' — ';

                render(input, files, Math.round((f / files.length) * 100), label + '0%');

                /* eslint-disable no-await-in-loop */
                var token = await uploadOne(input, files[f], function (ratio) {
                    var percent = Math.round(((f + ratio) / files.length) * 100);
                    render(input, files, percent, label + percent + '%');
                });
                tokens.push(token);
            }

            state.tokens = tokens;

            var form = input.closest('form');
            var name = input.getAttribute('data-upload-name') || (input.name + '[]');
            if (form) {
                var single = name.slice(-2) !== '[]';
                (single ? [tokens[0]] : tokens).forEach(function (value) {
                    var hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = single ? name : name;
                    hidden.value = value;
                    hidden.setAttribute('data-upload-token', '1');
                    form.appendChild(hidden);
                });
            }

            state.uploading = false;
            render(input, files, 100,
                (purpose === 'video' ? 'Video' : files.length + ' gambar') + ' siap disimpan. Tekan tombol simpan.',
                'done');
        } catch (error) {
            state.uploading = false;
            state.tokens = [];
            tokens.forEach(function () {});
            clearHidden(input);
            input.disabled = false;
            input.value = '';
            render(input, files, 0, (error && error.message) ? error.message : 'Unggahan gagal. Coba lagi.', 'error');
            toast((error && error.message) ? error.message : 'Unggahan gagal. Coba lagi.', 'error');
        }
    }

    // Delegasi sekali saja agar tetap bekerja setelah navigasi instan zyura.js.
    document.addEventListener('change', function (event) {
        var target = event.target;
        if (target && target.matches && target.matches('input[type="file"][data-chunk-upload]')) {
            handleFiles(target);
        }
    });

    // Cegah formulir terkirim saat unggahan masih berjalan (fase capture,
    // berjalan sebelum handler submit async milik zyura.js).
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        var busy = false;
        Array.prototype.forEach.call(form.querySelectorAll('input[type="file"][data-chunk-upload]'), function (input) {
            if (input._chunkUpload && input._chunkUpload.uploading) busy = true;
        });

        if (busy) {
            event.preventDefault();
            event.stopImmediatePropagation();
            toast('Unggahan masih berjalan. Tunggu sampai selesai.', 'info');
        }
    }, true);
})();
