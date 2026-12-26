/* ==========================================================================
   ZYURA01 Store — pemutar Reels vertikal (ala TikTok/Instagram)
   - Video tampil otomatis tanpa suara (aturan autoplay browser), lalu
     tombol suara menyalakan suara dengan sekali ketuk.
   - Gulir snap per layar, video di luar layar dijeda agar hemat kuota.
   ========================================================================== */
(function () {
    'use strict';

    var feed = document.querySelector('[data-reels-feed]');
    if (!feed) return;

    var videos = Array.prototype.slice.call(feed.querySelectorAll('video[data-reel-video]'));
    if (!videos.length) return;

    var muted = true;
    var active = null;

    function paintMuteButtons() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-reel-mute]'), function (btn) {
            var icon = btn.querySelector('i');
            if (icon) icon.className = muted ? 'fa-solid fa-volume-xmark' : 'fa-solid fa-volume-high';
            btn.setAttribute('aria-label', muted ? 'Nyalakan suara' : 'Matikan suara');
            btn.setAttribute('title', muted ? 'Nyalakan suara' : 'Matikan suara');
        });

        Array.prototype.forEach.call(document.querySelectorAll('[data-reel-mute-hint]'), function (hint) {
            hint.hidden = !muted;
        });
    }

    function applyMute() {
        videos.forEach(function (video) { video.muted = muted; });
        paintMuteButtons();
    }

    function playVideo(video) {
        if (!video) return;
        active = video;
        video.muted = muted;
        var attempt = video.play();
        if (attempt && attempt.catch) attempt.catch(function () {});
    }

    function toggleMute() {
        muted = !muted;
        applyMute();
        if (active) {
            active.muted = muted;
            if (active.paused) {
                var attempt = active.play();
                if (attempt && attempt.catch) attempt.catch(function () {});
            }
        }
    }

    // Semua video mulai tanpa suara agar autoplay diizinkan browser.
    videos.forEach(function (video) { video.muted = true; });
    paintMuteButtons();

    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                var video = entry.target;
                if (entry.isIntersecting && entry.intersectionRatio >= 0.6) {
                    playVideo(video);
                } else if (!video.paused) {
                    video.pause();
                }
            });
        }, { root: feed, threshold: [0, 0.6, 1] });

        videos.forEach(function (video) { observer.observe(video); });
    } else {
        playVideo(videos[0]);
    }

    document.addEventListener('click', function (event) {
        var target = event.target instanceof Element ? event.target : null;
        if (!target) return;

        if (target.closest('[data-reel-mute]')) {
            event.preventDefault();
            toggleMute();
            return;
        }

        if (target.closest('[data-reel-mute-hint]')) {
            event.preventDefault();
            toggleMute();
            return;
        }

        if (target.closest('[data-reel-tap]')) {
            var article = target.closest('[data-reel]');
            var video = article ? article.querySelector('video[data-reel-video]') : null;
            if (!video) return;

            if (video.paused) {
                playVideo(video);
            } else {
                video.pause();
            }
        }
    });

    // Tombol panah atas/bawah untuk pindah reels di komputer.
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
        var slides = Array.prototype.slice.call(feed.querySelectorAll('.reel'));
        if (!slides.length) return;

        var current = 0;
        var closest = Infinity;
        slides.forEach(function (slide, index) {
            var distance = Math.abs(slide.offsetTop - feed.scrollTop);
            if (distance < closest) {
                closest = distance;
                current = index;
            }
        });

        var next = event.key === 'ArrowDown' ? current + 1 : current - 1;
        if (next >= 0 && next < slides.length) {
            event.preventDefault();
            feed.scrollTo({ top: slides[next].offsetTop, behavior: 'smooth' });
        }
    });

    // Jeda video saat tab tidak terlihat.
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            videos.forEach(function (video) { video.pause(); });
        } else if (active) {
            playVideo(active);
        }
    });

    // Buka reels tertentu lewat tautan #reel-ID.
    if (window.location.hash && /^#reel-\d+$/.test(window.location.hash)) {
        var target = document.querySelector(window.location.hash);
        if (target && typeof target.offsetTop === 'number') {
            feed.scrollTop = target.offsetTop;
            setTimeout(function () {
                var video = target.querySelector('video[data-reel-video]');
                if (video) playVideo(video);
            }, 120);
        }
    }
})();
