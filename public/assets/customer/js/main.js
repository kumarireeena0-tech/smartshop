// SmartShop customer portal scripts
document.addEventListener('DOMContentLoaded', function () {

    // Product gallery: chhoti tasveer par click se bari tasveer badal jati hai
    var mainImage = document.getElementById('mainImage');
    var thumbs = document.querySelectorAll('[data-gallery-thumb]');

    thumbs.forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            if (mainImage) {
                mainImage.src = thumb.getAttribute('data-full');
            }
            thumbs.forEach(function (t) {
                t.classList.remove('active');
            });
            thumb.classList.add('active');
        });
    });

    // Quantity ke + aur - buttons (stock ki asli jaanch server par hoti hai)
    var qty = document.getElementById('qty');

    document.querySelectorAll('[data-qty]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!qty || qty.disabled) {
                return;
            }
            var min = parseInt(qty.min, 10) || 1;
            var max = parseInt(qty.max, 10) || 1;
            var next = (parseInt(qty.value, 10) || min) + parseInt(button.getAttribute('data-qty'), 10);
            qty.value = Math.max(min, Math.min(max, next));
        });
    });

    // Checkout: shehar likhte hi delivery aur total badalna (asli hisaab server par hota hai)
    var city = document.getElementById('city');

    if (city && city.dataset.deliveryUrl) {
        var timer = null;

        var refresh = function () {
            var url = city.dataset.deliveryUrl + '?city=' + encodeURIComponent(city.value.trim());

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (response) { return response.json(); })
                .then(function (d) {
                    document.getElementById('deliveryText').textContent = d.delivery;
                    document.getElementById('totalText').textContent = d.total;
                    document.getElementById('deliveryNote').textContent = d.note;
                })
                .catch(function () { /* network masla ho to purani qeemat rehne dein */ });
        };

        city.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(refresh, 400);
        });
        city.addEventListener('change', refresh);
    }
});