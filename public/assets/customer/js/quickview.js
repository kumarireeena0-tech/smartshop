
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('quickView');
    if (!modalEl || !window.bootstrap) { return; }

    var modal = new bootstrap.Modal(modalEl);
    var el = function (id) { return document.getElementById(id); };

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-quickview]');
        if (!btn) { return; }
        e.preventDefault();

        fetch(btn.getAttribute('data-quickview'), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) { throw new Error('x'); } return r.json(); })
            .then(function (p) { fill(p); modal.show(); })
            .catch(function () { window.location = btn.getAttribute('data-link') || '/'; });
    });

    function fill(p) {
        el('qvName').textContent = p.name;
        el('qvRating').textContent = p.rating;
        el('qvPrice').textContent = p.price;
        el('qvOld').textContent = p.old;
        el('qvShort').textContent = p.short;
        el('qvStock').textContent = p.stock;
        el('qvId').value = p.id;
        el('qvLink').href = p.link;

        var qty = el('qvQty');
        qty.max = p.max;
        qty.value = 1;
        qty.disabled = !p.canBuy;
        el('qvAdd').disabled = !p.canBuy;

        el('qvMain').src = p.images[0];
        var thumbs = el('qvThumbs');
        thumbs.textContent = '';
        if (p.images.length > 1) {
            p.images.forEach(function (src, i) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'gallery-thumb' + (i === 0 ? ' active' : '');
                var im = document.createElement('img');
                im.src = src;
                im.alt = '';
                b.appendChild(im);
                b.addEventListener('click', function () {
                    el('qvMain').src = src;
                    thumbs.querySelectorAll('.gallery-thumb').forEach(function (t) { t.classList.remove('active'); });
                    b.classList.add('active');
                });
                thumbs.appendChild(b);
            });
        }
    }

    document.querySelectorAll('[data-qv-qty]').forEach(function (b) {
        b.addEventListener('click', function () {
            var q = el('qvQty');
            if (q.disabled) { return; }
            var next = (parseInt(q.value, 10) || 1) + parseInt(b.getAttribute('data-qv-qty'), 10);
            q.value = Math.max(1, Math.min(parseInt(q.max, 10) || 1, next));
        });
    });
});