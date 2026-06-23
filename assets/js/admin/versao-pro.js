/**
 * GEO Rank Optimizer — versao-pro admin script (FREE).
 *
 * Static JS for the upsell page (countdown timer + coupon copy).
 *
 * @package GeoRankOpt
 */
( function() {
    'use strict';

(function() {
    var el = document.getElementById('geo-countdown');
    if (!el) return;
    var expires = parseInt(el.dataset.expires, 10) * 1000;
    var dEl = document.getElementById('geo-cd-days');
    var hEl = document.getElementById('geo-cd-hrs');
    var mEl = document.getElementById('geo-cd-min');
    var sEl = document.getElementById('geo-cd-sec');
    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function tick() {
        var diff = Math.max(0, expires - Date.now());
        dEl.textContent = pad(Math.floor(diff / 86400000));
        hEl.textContent = pad(Math.floor((diff % 86400000) / 3600000));
        mEl.textContent = pad(Math.floor((diff % 3600000) / 60000));
        sEl.textContent = pad(Math.floor((diff % 60000) / 1000));
        if (diff === 0) clearInterval(timer);
    }
    tick();
    var timer = setInterval(tick, 1000);

    var btn = document.getElementById('geo-coupon-copy');
    if (btn) {
        btn.addEventListener('click', function() {
            navigator.clipboard.writeText(btn.dataset.code).then(function() {
                var label = document.getElementById('geo-coupon-copy-label');
                var orig  = label.textContent;
                btn.querySelector('.dashicons').className = 'dashicons dashicons-yes';
                label.textContent = btn.dataset.copied || 'Copied!';
                setTimeout(function() {
                    btn.querySelector('.dashicons').className = 'dashicons dashicons-clipboard';
                    label.textContent = orig;
                }, 2000);
            });
        });
    }
})();

} )();
