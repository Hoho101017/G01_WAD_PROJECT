
<?php

//UI-05

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
require_once __DIR__ . '/../includes/db_connect.php';

// Customer IDs are strings, including generated IDs such as C123ABC.
$isMember = isset($_SESSION['user_id']) &&
    ($_SESSION['role'] ?? '') === 'member';
$customerId = $isMember ? (string) $_SESSION['user_id'] : null;

// Cart Quantities
if (!isset($_SESSION['cart_quantities'])) {
    $_SESSION['cart_quantities'] = [];
}

// Guest Cart
if (!isset($_SESSION['booking_cart'])) {
    $_SESSION['booking_cart'] = [];
}

// Available Timeslots
$timeSlots = [
    '0800-1200' => '08:00 AM - 12:00 PM',
    '1300-1700' => '01:00 PM - 05:00 PM'
];

// Service Types
$serviceTypes = [
    'R' => 'Regular Cleaning',
    'D' => 'Deep Cleaning',
    'M' => 'Move-in / Move-out Cleaning'
];

// Redirect Link (index.php already printed the header, so JavaScript is used)
$redirect = '';

// Checkout Error Message
$checkoutError = '';

// Process Cart Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve Form Data
    $action = $_POST['action'] ?? '';

    // Select cart records to checkout (at least one item must be selected)
    if ($action === 'checkout') {

        $selectedItems = $_POST['selected_items'] ?? [];

        // Validate Selected Cart Items
        if (!is_array($selectedItems) || empty($selectedItems)) {

            $checkoutError = 'Please select at least one service to proceed to checkout.';

        } else {

            // Remove accidental duplicate and invalid item IDs
            $selectedItems = array_unique(
                array_filter($selectedItems, function ($item) {
                    return is_string($item) || is_numeric($item);
                })
            );

            // Member cart checkout
            // Only member can checkout their own cart items
            // Validate the selected item IDs against the database
            if ($isMember) {

                $selectedItems = array_unique(
                    array_filter(
                        array_map('intval', $selectedItems),
                        function ($id) {
                            return $id > 0;
                        }
                    )
                );

                $validItems = [];

                // Check whether selected items belong to the customer
                $checkStmt = $conn->prepare("
                    SELECT ITEM_ID
                    FROM member_cart
                    WHERE ITEM_ID = ? AND CUSTOMER_ID = ?
                ");

                if ($checkStmt) {

                    foreach ($selectedItems as $itemId) {

                        $checkStmt->bind_param("is", $itemId, $customerId);
                        $checkStmt->execute();

                        $result = $checkStmt->get_result();

                        if ($result->num_rows > 0) {
                            $validItems[] = $itemId;
                        }
                    }

                    $checkStmt->close();
                }

                // Save selected cart items for checkout
                if (count($validItems) === count($selectedItems) && !empty($validItems)) {

                    $_SESSION['checkout_item_ids'] = array_values($validItems);

                    // Each selected cart record represents one booking.
                    unset($_SESSION['checkout_item_quantities']);

                    // Redirect to checkout page
                    $redirect = 'index.php?page=checkout';

                } else {

                    $checkoutError = 'Some selected cart items are invalid. Please refresh your cart and try again.';
                }

            } else {

                // Public user cart checkout
                // Public user can select cart items but cannot make payment
                $guestCheckoutItems = [];
                $validGuestItems = true;

                foreach ($selectedItems as $cartKey) {

                    // Validate the cart key and stop if invalid
                    if (!preg_match('/^guest_(\d+)$/', (string) $cartKey, $matches)) {
                        $validGuestItems = false;
                        break;
                    }

                    // Extract the numeric index from the regex group
                    $index = (int) $matches[1];

                    // Verify the item exists in the session cart
                    if (!array_key_exists($index, $_SESSION['booking_cart'])) {
                        $validGuestItems = false;
                        break;
                    }

                    // Retrieve selected guest cart item
                    $bookingData = $_SESSION['booking_cart'][$index];

                    // Each selected cart record represents one booking.
                    unset($bookingData['qty']);

                    $guestCheckoutItems[] = $bookingData;
                }

                // Save selected public user's cart items for checkout
                if ($validGuestItems && !empty($guestCheckoutItems)) {

                    $_SESSION['guest_checkout_items'] = $guestCheckoutItems;

                    // Remember that public user wants to continue checkout
                    $_SESSION['continue_to_checkout'] = true;

                    // Redirect public users to login page
                    // Public users must log in first before proceeding to checkout
                    $redirect = 'index.php?page=login';

                } else {

                    $checkoutError = 'Some selected cart items are invalid. Please refresh your cart and try again.';
                }
            }
        }

    //If the action is not checkout, it will be plus, minus, remove, or edit
    } else {

        // Retrieve cart key
        $cartKey = $_POST['cart_key'] ?? '';

        // Member Cart Actions
        if ($isMember) {

            $itemId = isset($_POST['item_id']) ? (int) $_POST['item_id'] : 0;
            $serviceId = isset($_POST['service_id']) ? (int) $_POST['service_id'] : 0;

            // Increase or decrease the number of bookings for the same SERVICE_ID
            if ($action === 'plus' || $action === 'minus') {

                // Retrieve all bookings for the same service
                $groupStmt = $conn->prepare("
                    SELECT *
                    FROM member_cart
                    WHERE CUSTOMER_ID = ? AND SERVICE_ID = ?
                    ORDER BY TEMP_SERVICE_DATE DESC, ITEM_ID DESC
                ");

                if ($groupStmt) {

                    $groupStmt->bind_param("si", $customerId, $serviceId);
                    $groupStmt->execute();

                    $groupResult = $groupStmt->get_result();
                    $groupBookings = [];

                    while ($row = $groupResult->fetch_assoc()) {
                        $groupBookings[] = $row;
                    }

                    $groupStmt->close();

                    $qty = count($groupBookings);

                    // Increase quantity
                    if ($action === 'plus' && $qty < 10 && !empty($groupBookings)) { //max quantity is 10

                        // Use the latest booking as the reference
                        $latestBooking = $groupBookings[0];

                        // Set the new service date to seven days after the latest booking
                        $newServiceDate = new DateTime($latestBooking['TEMP_SERVICE_DATE']);
                        $newServiceDate->modify('+7 days');
                        $newServiceDate = $newServiceDate->format('Y-m-d');

                        // Insert another actual booking into the database
                        $insertStmt = $conn->prepare("
                            INSERT INTO member_cart (
                                CUSTOMER_ID,
                                SERVICE_ID,
                                TEMP_SERVICE_DATE,
                                TEMP_SERVICE_TIME,
                                TEMP_SERVICE_ADDRESS,
                                TEMP_ADDITIONAL_NOTES
                            )
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");

                        if ($insertStmt) {

                            $insertStmt->bind_param(
                                "sissss",
                                $customerId,
                                $serviceId,
                                $newServiceDate,
                                $latestBooking['TEMP_SERVICE_TIME'],
                                $latestBooking['TEMP_SERVICE_ADDRESS'],
                                $latestBooking['TEMP_ADDITIONAL_NOTES']
                            );

                            $insertStmt->execute();
                            $insertStmt->close();
                        }
                    }

                    // Decrease quantity
                    if ($action === 'minus' && $qty > 1) { //min quantity is 1

                        // Remove the latest booking record
                        $latestBookingId = (int) $groupBookings[0]['ITEM_ID'];

                        $deleteStmt = $conn->prepare("
                            DELETE FROM member_cart
                            WHERE ITEM_ID = ? AND CUSTOMER_ID = ?
                        ");

                        if ($deleteStmt) {

                            $deleteStmt->bind_param("is", $latestBookingId, $customerId);
                            $deleteStmt->execute();
                            $deleteStmt->close();
                        }

                        // Remove saved quantity
                        unset($_SESSION['cart_quantities'][$latestBookingId]);
                    }
                }

            } else {

                // Validate cart item
                $checkStmt = $conn->prepare("
                    SELECT *
                    FROM member_cart
                    WHERE ITEM_ID = ? AND CUSTOMER_ID = ?
                ");

                $cartItem = null;

                if ($checkStmt) {

                    $checkStmt->bind_param("is", $itemId, $customerId);
                    $checkStmt->execute();

                    $cartItem = $checkStmt->get_result()->fetch_assoc();
                    $checkStmt->close();
                }

                if ($cartItem) {

                    // Remove or edit item, and sync in the database (Database storage for members only)
                    if ($action === 'remove' || $action === 'edit') {

                        $serviceId = (int) $cartItem['SERVICE_ID'];

                        // Save existing booking details before editing the cart item
                        if ($action === 'edit') {

                            $_SESSION['edit_booking_data'] = [
                                'item_id' => $itemId,
                                'service_id' => $serviceId,
                                'service_date' => $cartItem['TEMP_SERVICE_DATE'],
                                'service_time' => $cartItem['TEMP_SERVICE_TIME'],
                                'service_address' => $cartItem['TEMP_SERVICE_ADDRESS'],
                                'additional_notes' => $cartItem['TEMP_ADDITIONAL_NOTES']
                            ];

                            $_SESSION['edit_cart_item_id'] = $itemId;

                            // Edit goes back to booking page with records saved
                            $redirect = 'index.php?page=booking&service_id=' . $serviceId;

                        } else {

                            // Remove item from cart
                            $deleteStmt = $conn->prepare("
                                DELETE FROM member_cart
                                WHERE ITEM_ID = ? AND CUSTOMER_ID = ?
                            ");

                            if ($deleteStmt) {

                                $deleteStmt->bind_param("is", $itemId, $customerId);
                                $deleteStmt->execute();
                                $deleteStmt->close();
                            }

                            // Remove saved quantity
                            unset($_SESSION['cart_quantities'][$itemId]);
                        }
                    }
                }
            }

        } else {

            // Guest Cart Actions
            if ($action === 'plus' || $action === 'minus') {

                $serviceId = isset($_POST['service_id']) ? (int) $_POST['service_id'] : 0;

                // Retrieve all guest bookings with the same SERVICE_ID
                $groupBookings = [];

                foreach ($_SESSION['booking_cart'] as $index => $bookingData) {

                    if ((int) ($bookingData['service_id'] ?? 0) === $serviceId) {

                        $groupBookings[] = [
                            'index' => $index,
                            'booking' => $bookingData
                        ];
                    }
                }

                // Sort bookings by service date, latest first
                usort($groupBookings, function ($a, $b) {

                    $dateComparison = strcmp(
                        $b['booking']['service_date'] ?? '',
                        $a['booking']['service_date'] ?? ''
                    );

                    if ($dateComparison === 0) {
                        return $b['index'] <=> $a['index'];
                    }

                    return $dateComparison;
                });

                $qty = count($groupBookings);

                // Increase Quantity
                if ($action === 'plus' && $qty < 10 && !empty($groupBookings)) {

                    // Use the latest booking as the reference
                    $latestBooking = $groupBookings[0]['booking'];

                    // Set the new service date to seven days after the latest booking
                    $newServiceDate = new DateTime($latestBooking['service_date']);
                    $newServiceDate->modify('+7 days');

                    // Copy the existing booking information
                    $newBooking = $latestBooking;
                    $newBooking['service_date'] = $newServiceDate->format('Y-m-d');

                    // Add another actual booking into the guest session cart
                    $nextIndex = empty($_SESSION['booking_cart'])
                        ? 0
                        : max(array_keys($_SESSION['booking_cart'])) + 1;

                    $_SESSION['booking_cart'][$nextIndex] = $newBooking;
                }

                // Decrease Quantity
                if ($action === 'minus' && $qty > 1) {

                    // Remove the latest booking record
                    $latestIndex = $groupBookings[0]['index'];

                    unset($_SESSION['booking_cart'][$latestIndex]);

                    // Remove Saved Quantity
                    unset($_SESSION['cart_quantities']['guest_' . $latestIndex]);
                }

            } else {

                // Retrieve guest cart item
                if (preg_match('/^guest_(\d+)$/', (string) $cartKey, $matches)) {

                    $index = (int) $matches[1];

                    if (array_key_exists($index, $_SESSION['booking_cart'])) {

                        // Remove or Edit Item
                        if ($action === 'remove' || $action === 'edit') {

                            $bookingData = $_SESSION['booking_cart'][$index];
                            $serviceId = (int) $bookingData['service_id'];

                            // Save existing booking details
                            if ($action === 'edit') {

                                $_SESSION['edit_booking_data'] = $bookingData;
                                $_SESSION['edit_booking_data']['cart_key'] = $index;

                                $_SESSION['edit_cart_key'] = $index;

                                // Edit Goes Back To Booking Page
                                $redirect = 'index.php?page=booking&service_id=' . $serviceId;

                            } else {

                                // Remove Item From Cart
                                unset($_SESSION['booking_cart'][$index]);

                                // Remove Saved Quantity
                                unset($_SESSION['cart_quantities'][$cartKey]);
                            }
                        }
                    }
                }
            }
        }
    }
}

// Retrieve cart items
$cartItems = [];

// Retrieve Cart Items From Database
if ($isMember) {

    $sql = "
        SELECT
            mc.ITEM_ID,
            mc.SERVICE_ID,
            mc.TEMP_SERVICE_DATE,
            mc.TEMP_SERVICE_TIME,
            mc.TEMP_SERVICE_ADDRESS,
            mc.TEMP_ADDITIONAL_NOTES,
            cs.SERVICE_PRICE,
            cs.SERVICE_TYPE,
            cs.SERVICE_DESCRIPTION
        FROM member_cart mc
        INNER JOIN cleaning_service cs
            ON mc.SERVICE_ID = cs.SERVICE_ID
        WHERE mc.CUSTOMER_ID = ?
        ORDER BY mc.SERVICE_ID ASC, mc.TEMP_SERVICE_DATE ASC, mc.ITEM_ID ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $customerId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        // Retrieve service name
        $row['service_name'] = $serviceTypes[$row['SERVICE_TYPE']]
            ?? $row['SERVICE_DESCRIPTION'];

        // Each database record represents one booking
        $row['qty'] = 1;

        // Cart key
        $row['cart_key'] = (string) $row['ITEM_ID'];

        $cartItems[] = $row;
    }

    $stmt->close();

} else {

    // Retrieve cart items from public user session (For public users)
    foreach ($_SESSION['booking_cart'] as $index => $bookingData) {

        $serviceId = (int) ($bookingData['service_id'] ?? 0);

        // Retrieve Service Information
        $serviceStmt = $conn->prepare("
            SELECT SERVICE_PRICE, SERVICE_TYPE, SERVICE_DESCRIPTION
            FROM cleaning_service
            WHERE SERVICE_ID = ?
        ");

        if (!$serviceStmt) {
            continue;
        }

        $serviceStmt->bind_param("i", $serviceId);
        $serviceStmt->execute();

        $service = $serviceStmt->get_result()->fetch_assoc();
        $serviceStmt->close();

        if (!$service) {
            continue;
        }

        // Retrieve public user's cart key (guest_<index>) for session storage
        $cartKey = 'guest_' . $index;

        // Retrieve service name
        $serviceName = $serviceTypes[$service['SERVICE_TYPE']]
            ?? $service['SERVICE_DESCRIPTION']
            ?? ($bookingData['service_name'] ?? 'Housekeeping Service');

        // Each session record represents one booking
        $qty = 1;

        // Prepare public user cart item
        $cartItems[] = [
            'ITEM_ID' => $cartKey,
            'SERVICE_ID' => $serviceId,
            'TEMP_SERVICE_DATE' => $bookingData['service_date'] ?? '',
            'TEMP_SERVICE_TIME' => $bookingData['service_time'] ?? '',
            'TEMP_SERVICE_ADDRESS' => $bookingData['service_address'] ?? '',
            'TEMP_ADDITIONAL_NOTES' => $bookingData['additional_notes'] ?? '',
            'SERVICE_PRICE' => $service['SERVICE_PRICE'],
            'SERVICE_TYPE' => $service['SERVICE_TYPE'],
            'SERVICE_DESCRIPTION' => $service['SERVICE_DESCRIPTION'],
            'service_name' => $serviceName,
            'qty' => $qty,
            'cart_key' => $cartKey
        ];
    }
}

// Group cart items by service ID
$groupedCartItems = [];

foreach ($cartItems as $item) {

    $serviceId = $item['SERVICE_ID'];

    // Use service ID as the group key
    if (!isset($groupedCartItems[$serviceId])) {

        $groupedCartItems[$serviceId] = [
            'service_name' => $item['service_name'],
            'service_id' => $serviceId,
            'items' => []
        ];
    }

    // Add booking into its corresponding service card
    $groupedCartItems[$serviceId]['items'][] = $item;
}

// Calculate total
$total = 0;

foreach ($cartItems as $item) {
    $total = $total + (float) $item['SERVICE_PRICE'];
}
?>

<?php if ($redirect !== ''): ?>

    <!-- REDIRECT TO BOOKING PAGE -->
    <script>
        window.location.href = <?php echo json_encode($redirect); ?>;
    </script>

<?php else: ?>

<!-- SHOPPING CART PAGE -->
<div class="container py-4">

    <!-- PAGE TITLE -->
    <h2 class="fw-bold mb-4">Your Shopping Cart</h2>

    <?php if ($checkoutError !== ''): ?>
        <div class="alert alert-warning">
            <?php echo htmlspecialchars($checkoutError); ?>
        </div>
    <?php endif; ?>

    <!-- NO ITEMS IN CART -->
    <?php if (count($cartItems) === 0): ?>

        <!-- EMPTY CART -->
        <div class="card p-5 text-center" style="max-width: 100%; margin: 0;">
            <h5 class="fw-bold">Your cart is empty</h5>
            <p class="text-muted">You have not added any housekeeping service yet.</p>
            <div>
                <a href="index.php?page=services" class="btn btn-primary px-4">Browse Services</a>
            </div>
        </div>

    <!--ITEMS IN CART -->
    <?php else: ?>

        <div class="row g-4">

            <!-- LEFT COLUMN -->
            <div class="col-md-7">

                <!-- CART ITEMS -->
                <?php foreach ($groupedCartItems as $serviceId => $group): ?>

                    <?php $qty = count($group['items']); ?>

                    <!-- MAIN SERVICE CARD -->
                    <div class="card p-3 mb-3" style="max-width: 100%; margin: 0 0 16px 0;">

                        <div class="d-flex align-items-center justify-content-between mb-3">

                            <!-- SERVICE NAME -->
                            <h5 class="fw-bold mb-0">
                                <?php echo htmlspecialchars($group['service_name']); ?>
                            </h5>

                            <!-- QUANTITY ADJUSTMENT -->
                            <div class="d-flex align-items-center gap-2">

                                <form method="POST" action="index.php?page=cart"
                                      class="d-flex align-items-center gap-1">

                                    <input type="hidden" name="service_id"
                                        value="<?php echo (int) $serviceId; ?>">

                                    <span class="small me-1">Qty</span>

                                    <button type="submit" name="action" value="minus"
                                            class="btn btn-outline-secondary btn-sm"
                                            <?php echo $qty <= 1 ? 'disabled' : ''; ?>>
                                        -
                                    </button>

                                    <span class="border rounded px-2">
                                        <?php echo $qty; ?>
                                    </span>

                                    <button type="submit" name="action" value="plus"
                                            class="btn btn-outline-secondary btn-sm"
                                            <?php echo $qty >= 10 ? 'disabled' : ''; ?>>
                                        +
                                    </button>

                                </form>

                            </div>

                        </div>

                        <!-- INNER PARTS (BOOKINGS OF THE SAME SERVICE TYPE) -->
                        <?php foreach ($group['items'] as $index => $item): ?>

                            <?php
                            $itemId = $item['ITEM_ID'];
                            $cartKey = $item['cart_key'];
                            ?>

                            <!-- INDIVIDUAL BOOKING ROW -->
                            <div class="border rounded p-3 mb-3">

                                <div class="d-flex flex-wrap align-items-start gap-3">

                                    <!-- SELECT CART ITEM -->
                                    <div class="d-flex align-items-center pt-1">

                                        <input
                                            class="form-check-input cart-checkbox"
                                            type="checkbox"
                                            name="selected_items[]"
                                            value="<?php echo htmlspecialchars($cartKey); ?>"
                                            id="cartItem_<?php echo htmlspecialchars((string) $cartKey); ?>"
                                            form="checkoutForm"
                                            data-price="<?php echo (float) $item['SERVICE_PRICE']; ?>"
                                            style="width: 22px; height: 22px; cursor: pointer;"
                                        >

                                    </div>

                                    <!-- SERVICE INFORMATION -->
                                    <div class="flex-grow-1">

                                        <div class="fw-semibold mb-1">
                                            Booking <?php echo $index + 1; ?>
                                        </div>

                                        <div class="small mb-1">
                                            RM <?php echo number_format((float) $item['SERVICE_PRICE'], 2); ?>
                                        </div>

                                        <div class="small text-muted mb-1">
                                            <?php
                                            echo !empty($item['TEMP_SERVICE_DATE'])
                                                ? date('d M Y', strtotime($item['TEMP_SERVICE_DATE']))
                                                : '-';
                                            ?>,
                                            <?php
                                            echo htmlspecialchars(
                                                $timeSlots[$item['TEMP_SERVICE_TIME']] ?? '-'
                                            );
                                            ?>
                                        </div>

                                        <div class="small text-muted mb-1">
                                            Address:
                                            <?php echo htmlspecialchars($item['TEMP_SERVICE_ADDRESS']); ?>
                                        </div>

                                        <?php if (!empty($item['TEMP_ADDITIONAL_NOTES'])): ?>
                                            <div class="small text-muted">
                                                Notes:
                                                <?php echo htmlspecialchars($item['TEMP_ADDITIONAL_NOTES']); ?>
                                            </div>
                                        <?php endif; ?>

                                    </div>

                                    <!-- EDIT AND REMOVE BUTTONS -->
                                    <div class="d-flex gap-2">

                                        <form method="POST" action="index.php?page=cart"
                                              class="d-flex gap-2">

                                            <input type="hidden" name="cart_key"
                                                value="<?php echo htmlspecialchars($cartKey); ?>">

                                            <?php if ($isMember): ?>
                                                <input type="hidden" name="item_id"
                                                    value="<?php echo (int) $itemId; ?>">
                                            <?php endif; ?>

                                            <button type="submit" name="action" value="edit"
                                                    class="btn btn-secondary btn-sm">
                                                Edit
                                            </button>

                                            <button type="submit" name="action" value="remove"
                                                    class="btn btn-secondary btn-sm"
                                                    onclick="return confirm('Remove this booking from your cart?');">
                                                Remove
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- RIGHT COLUMN -->
            <div class="col-md-5">

                <!-- ORDER SUMMARY -->
                <div class="card p-4" style="max-width: 100%; margin: 0;">

                    <h4 class="fw-bold mb-3">Order Summary</h4>

                    <div class="d-flex justify-content-between mb-4">
                        <span>Total (Selected Items)</span>
                        <span class="fw-bold" id="cartTotal">RM 0.00</span>
                    </div>

                    <!-- CHECKOUT BUTTONS -->
                    <form id="checkoutForm" method="POST" action="index.php?page=cart">

                        <input type="hidden" name="action" value="checkout">

                        <button type="submit" class="btn btn-secondary w-100 mb-2">
                            Proceed to Checkout
                        </button>

                    </form>

                    <a href="index.php?page=services" class="btn btn-secondary w-100">
                        Continue Browsing
                    </a>

                </div>

            </div>

        </div>

    <?php endif; ?>

</div>

<!-- UPDATE SELECTED ITEMS TOTAL -->
<script>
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
</script>

<?php endif; ?>
