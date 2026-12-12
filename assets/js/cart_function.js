// Calculate total price of selected cart items
function updateCartTotal() {

    let total = 0;

    document.querySelectorAll('.cart-checkbox:checked').forEach(function (checkbox) {
        total += parseFloat(checkbox.dataset.price) || 0;
    });

    document.getElementById('cartTotal').textContent =
        'RM ' + total.toFixed(2);
}


// Escape HTML values before inserting them into the page
// Make text safe to display on a webpage 
// by converting special HTML characters into harmless text codes
function escapeHtml(value) {

    return String(value ?? '').replace(/[&<>"']/g, function (character) {

        const entities = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };

        return entities[character];
    });
}


// Format service date
function formatServiceDate(dateValue) {

    if (!dateValue) {
        return '-';
    }

    const date = new Date(dateValue + 'T00:00:00');

    if (isNaN(date.getTime())) {
        return '-';
    }

    return date.toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
}


// Display time slot
function formatServiceTime(timeValue) {

    const timeSlots = {
        '0800-1200': '08:00 AM - 12:00 PM',
        '1300-1700': '01:00 PM - 05:00 PM'
    };

    return timeSlots[timeValue] || '-';
}


// Generate individual booking rows
function generateBookingRows(items, serviceId) {

    const bookingList = document.getElementById('bookingList_' + serviceId);

    if (!bookingList) {
        return;
    }

    // Remember previously selected booking items
    const selectedItems = new Set();

    document.querySelectorAll('.cart-checkbox:checked').forEach(function (checkbox) {
        selectedItems.add(checkbox.value);
    });

    let html = '';

    items.forEach(function (item, index) {

        const cartKey = String(item.cart_key);
        const itemId = item.item_id;
        const isSelected = selectedItems.has(cartKey);

        const checkboxId = 'cartItem_' + cartKey.replace(/[^a-zA-Z0-9_-]/g, '_');

        html += `
            <div class="border rounded p-3 mb-3">

                <div class="d-flex flex-wrap align-items-start gap-3">

                    <!-- SELECT CART ITEM -->
                    <div class="d-flex align-items-center pt-1">

                        <input
                            class="form-check-input cart-checkbox"
                            type="checkbox"
                            name="selected_items[]"
                            value="${escapeHtml(cartKey)}"
                            id="${escapeHtml(checkboxId)}"
                            form="checkoutForm"
                            data-price="${Number(item.price)}"
                            ${isSelected ? 'checked' : ''}
                            style="width: 22px; height: 22px; cursor: pointer;"
                        >

                    </div>

                    <!-- SERVICE INFORMATION -->
                    <div class="flex-grow-1">

                        <div class="fw-semibold mb-1">
                            Booking ${index + 1}
                        </div>

                        <div class="small mb-1">
                            RM ${Number(item.price).toFixed(2)}
                        </div>

                        <div class="small text-muted mb-1">
                            ${escapeHtml(formatServiceDate(item.service_date))},
                            ${escapeHtml(formatServiceTime(item.service_time))}
                        </div>

                        <div class="small text-muted mb-1">
                            Address:
                            ${escapeHtml(item.service_address)}
                        </div>

                        ${item.additional_notes ? `
                            <div class="small text-muted">
                                Notes:
                                ${escapeHtml(item.additional_notes)}
                            </div>
                        ` : ''}

                    </div>

                    <!-- EDIT AND REMOVE BUTTONS -->
                    <div class="d-flex gap-2">

                        <form method="POST" action="index.php?page=cart"
                              class="d-flex gap-2">

                            <input
                                type="hidden"
                                name="cart_key"
                                value="${escapeHtml(cartKey)}"
                            >

                            ${itemId !== null ? `
                                <input
                                    type="hidden"
                                    name="item_id"
                                    value="${Number(itemId)}"
                                >
                            ` : ''}

                            <button
                                type="submit"
                                name="action"
                                value="edit"
                                class="btn btn-secondary btn-sm"
                            >
                                Edit
                            </button>

                            <button
                                type="submit"
                                name="action"
                                value="remove"
                                class="btn btn-secondary btn-sm"
                                onclick="return confirm('Remove this booking from your cart?');"
                            >
                                Remove
                            </button>

                        </form>

                    </div>

                </div>

            </div>
        `;
    });

    bookingList.innerHTML = html;

    // Recalculate selected total
    updateCartTotal();
}


// Handle quantity buttons
document.addEventListener('click', async function (event) {

    const button = event.target.closest('.qty-btn');

    if (!button) {
        return;
    }

    const action = button.dataset.action;
    const serviceId = button.dataset.serviceId;

    if (!action || !serviceId) {
        return;
    }

    // Prevent repeated clicks while the request is processing
    const card = button.closest('.card');

    if (!card) {
        return;
    }

    const quantityButtons = card.querySelectorAll('.qty-btn');

    quantityButtons.forEach(function (btn) {
        btn.disabled = true;
    });

    try {

        // Send AJAX request to cart_action.php
        const response = await fetch('shared/cart_action.php', {

            method: 'POST',

            headers: {
                'Content-Type': 'application/json'
            },

            body: JSON.stringify({
                action: action,
                service_id: serviceId
            })

        });

        const data = await response.json();

        if (!data.success) {

            alert(data.message || 'Unable to update your cart.');

            return;
        }

        // Update quantity display
        const quantityDisplay = document.getElementById(
            'quantity_' + serviceId
        );

        if (quantityDisplay) {
            quantityDisplay.textContent = data.quantity;
        }

        // Update the booking rows without refreshing the page
        generateBookingRows(data.items, serviceId);

        // Update plus and minus button states
        const minusButton = card.querySelector(
            '.qty-btn[data-action="minus"]'
        );

        const plusButton = card.querySelector(
            '.qty-btn[data-action="plus"]'
        );

        if (minusButton) {
            minusButton.disabled = data.quantity <= 1;
        }

        if (plusButton) {
            plusButton.disabled = data.quantity >= 10;
        }

    } catch (error) {

        console.error('Cart update error:', error);

        alert('An error occurred while updating your cart. Please try again.');

    } finally {

        // Re-enable buttons according to the latest quantity
        const quantityDisplay = document.getElementById(
            'quantity_' + serviceId
        );

        if (quantityDisplay) {

            const currentQuantity = parseInt(
                quantityDisplay.textContent
            ) || 0;

            const minusButton = card.querySelector(
                '.qty-btn[data-action="minus"]'
            );

            const plusButton = card.querySelector(
                '.qty-btn[data-action="plus"]'
            );

            if (minusButton) {
                minusButton.disabled = currentQuantity <= 1;
            }

            if (plusButton) {
                plusButton.disabled = currentQuantity >= 10;
            }
        }
    }
});


// Update total price when users select or deselect a booking
document.addEventListener('change', function (event) {

    if (event.target.classList.contains('cart-checkbox')) {
        updateCartTotal();
    }
});


// Calculate the initial selected total  price when the page loads
document.addEventListener('DOMContentLoaded', function () {
    updateCartTotal();
});
