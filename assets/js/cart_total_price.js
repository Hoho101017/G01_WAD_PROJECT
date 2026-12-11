//Calculate total price

document.addEventListener('DOMContentLoaded', function () {

    const checkboxes = document.querySelectorAll('.cart-checkbox');
    const totalDisplay = document.getElementById('cartTotal');

    function updateTotal() {

        let total = 0;

        checkboxes.forEach(function (checkbox) {

            if (checkbox.checked) {

                const price = parseFloat(checkbox.dataset.price) || 0;
                const qty = parseInt(checkbox.dataset.qty) || 1;

                total += price * qty;
            }

        });

        if (totalDisplay) {
            totalDisplay.textContent = 'RM ' + total.toFixed(2);
        }
    }

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', updateTotal);
    });

    updateTotal();

});
