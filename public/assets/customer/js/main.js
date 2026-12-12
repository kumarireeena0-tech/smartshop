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
});