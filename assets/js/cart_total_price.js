//Calculate total price

document.addEventListener('DOMContentLoaded', function () {

    const checkboxes = document.querySelectorAll('.cart-checkbox');
    const cartTotal = document.getElementById('cartTotal');

    function updateCartTotal() {

        let total = 0;

        checkboxes.forEach(function (checkbox) {

            if (checkbox.checked) {

                const price = parseFloat(checkbox.dataset.price) || 0;

                // Each selected booking is calculated individually
                total += price;
            }
        });

        if (cartTotal) {
            cartTotal.textContent = 'RM ' + total.toFixed(2);
        }
    }

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', updateCartTotal);
    });

    updateCartTotal();

});