<?php

//UI-05

// Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cart Items From booking.php
if (!isset($_SESSION['booking_cart'])) {
    $_SESSION['booking_cart'] = [];
}

// Available Timeslots
$timeSlots = [
    '0800-1200' => '08:00 AM - 12:00 PM',
    '1300-1700' => '01:00 PM - 05:00 PM'
];

// Redirect Link (index.php already printed the header, so JavaScript is used)
$redirect = '';

// Process Cart Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve Form Data
    $action = $_POST['action'] ?? '';
    $index = $_POST['index'] ?? '';

    // Validate Cart Item
    if (isset($_SESSION['booking_cart'][$index])) {

        // Quantity Starts At 1 (booking.php does not set it)
        $qty = $_SESSION['booking_cart'][$index]['qty'] ?? 1;

        // Increase Quantity
        if ($action === 'plus' && $qty < 10) {
            $_SESSION['booking_cart'][$index]['qty'] = $qty + 1;
        }

        // Decrease Quantity
        if ($action === 'minus' && $qty > 1) {
            $_SESSION['booking_cart'][$index]['qty'] = $qty - 1;
        }

        // Remove or Edit Item
        if ($action === 'remove' || $action === 'edit') {

            $serviceId = (int) $_SESSION['booking_cart'][$index]['service_id'];

            // Remove Item From Cart
            unset($_SESSION['booking_cart'][$index]);
            $_SESSION['booking_cart'] = array_values($_SESSION['booking_cart']);

            // Edit Goes Back To Booking Page
            if ($action === 'edit') {
                $redirect = 'index.php?page=booking&service_id=' . $serviceId;
            }
        }
    }
}

// Calculate Total
$total = 0;

foreach ($_SESSION['booking_cart'] as $item) {
    $qty = $item['qty'] ?? 1;
    $total = $total + ((float) $item['service_price'] * $qty);
}
?>

<?php if ($redirect !== ''): ?>

    <!-- REDIRECT TO BOOKING PAGE -->
    <script>
        window.location.href = "<?php echo $redirect; ?>";
    </script>

<?php else: ?>

<!-- SHOPPING CART PAGE -->
<div class="container py-4">

    <!-- PAGE TITLE -->
    <h2 class="fw-bold mb-4">Your Shopping Cart</h2>

    <?php if (count($_SESSION['booking_cart']) === 0): ?>

        <!-- EMPTY CART -->
        <div class="card p-5 text-center" style="max-width: 100%; margin: 0;">
            <h5 class="fw-bold">Your cart is empty</h5>
            <p class="text-muted">You have not added any housekeeping service yet.</p>
            <div>
                <a href="index.php?page=services" class="btn btn-primary px-4">Browse Services</a>
            </div>
        </div>

    <?php else: ?>

        <div class="row g-4">

            <!-- LEFT COLUMN -->
            <div class="col-md-7">

                <!-- CART ITEMS -->
                <?php foreach ($_SESSION['booking_cart'] as $i => $item): ?>

                    <?php $qty = $item['qty'] ?? 1; ?>

                    <div class="card p-3 mb-3" style="max-width: 100%; margin: 0 0 16px 0;">

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                            <!-- SERVICE INFORMATION -->
                            <div class="flex-grow-1">
                                <div class="fw-bold">
                                    <?php echo htmlspecialchars($item['service_name']); ?>
                                </div>
                                <div class="small">
                                    RM <?php echo number_format((float) $item['service_price'], 2); ?> each
                                </div>
                                <div class="small text-muted">
                                    <?php echo date('d M Y', strtotime($item['service_date'])); ?>,
                                    <?php echo htmlspecialchars($timeSlots[$item['service_time']] ?? '-'); ?>
                                </div>
                            </div>

                            <!-- QUANTITY -->
                            <form method="POST" action="index.php?page=cart"
                                  class="d-flex align-items-center gap-1">

                                <input type="hidden" name="index" value="<?php echo $i; ?>">

                                <span class="small me-1">Qty</span>

                                <button type="submit" name="action" value="minus"
                                        class="btn btn-outline-secondary btn-sm">-</button>

                                <span class="border rounded px-2"><?php echo $qty; ?></span>

                                <button type="submit" name="action" value="plus"
                                        class="btn btn-outline-secondary btn-sm">+</button>

                            </form>

                            <!-- EDIT AND REMOVE BUTTONS -->
                            <form method="POST" action="index.php?page=cart"
                                  class="d-flex gap-2">

                                <input type="hidden" name="index" value="<?php echo $i; ?>">

                                <button type="submit" name="action" value="edit"
                                        class="btn btn-secondary btn-sm">
                                    Edit
                                </button>

                                <button type="submit" name="action" value="remove"
                                        class="btn btn-secondary btn-sm"
                                        onclick="return confirm('Remove this service from your cart?');">
                                    Remove
                                </button>

                            </form>

                        </div>
                    </div>

                <?php endforeach; ?>

            </div>

            <!-- RIGHT COLUMN -->
            <div class="col-md-5">

                <!-- ORDER SUMMARY -->
                <div class="card p-4" style="max-width: 100%; margin: 0;">

                    <h4 class="fw-bold mb-3">Order Summary</h4>

                    <div class="d-flex justify-content-between mb-4">
                        <span>Total</span>
                        <span class="fw-bold">RM <?php echo number_format($total, 2); ?></span>
                    </div>

                    <!-- CHECKOUT BUTTONS -->
                    <a href="index.php?page=checkout" class="btn btn-secondary w-100 mb-2">
                        Proceed to Checkout
                    </a>

                    <a href="index.php?page=services" class="btn btn-secondary w-100">
                        Continue Browsing
                    </a>

                </div>

            </div>

        </div>

    <?php endif; ?>

</div>

<?php endif; ?>
