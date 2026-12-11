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

                foreach ($selectedItems as $itemId) {

                    $checkStmt->bind_param("is", $itemId, $customerId);
                    $checkStmt->execute();

                    $result = $checkStmt->get_result();

                    if ($result->num_rows > 0) {
                        $validItems[] = $itemId;
                    }
                }

                $checkStmt->close();

                // Save selected cart items for checkout
                if (count($validItems) === count($selectedItems) && !empty($validItems)) {

                    $_SESSION['checkout_item_ids'] = array_values($validItems);

                    // Save selected cart item quantities for checkout
                    $_SESSION['checkout_item_quantities'] = [];

                    foreach ($validItems as $itemId) {

                        //Default quantity is 1 if no increment has been made
                        $qty = $_SESSION['cart_quantities'][$itemId] ?? 1;

                        //Minimum quantity is 1 and maximum quantity is 10
                        $_SESSION['checkout_item_quantities'][$itemId] =
                            max(1, min(10, (int) $qty));
                    }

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

                    // Validate that the guest cart key matches 'guest_<digits>' and stop if invalid
                    // Regular Expression (regex) pattern is used to check that a text string follows the exact format 
                    // guest_ followed by digits (like guest_0, guest_1, or guest_2)
                    if (!preg_match('/^guest_(\d+)$/', (string) $cartKey, $matches)) {
                        $validGuestItems = false;
                        break;
                    }

                    /* Extract the numeric index from the regex group (\d+) (for example, '2' from 'guest_2') 
                       and converts it to a clean integer (2) */
                    // Verify the item exists in the session cart
                    $index = (int) $matches[1];

                    //Checks whether that exact index exists inside the public user's active session cart array
                    if (!isset($_SESSION['booking_cart'][$index])) {
                        $validGuestItems = false;
                        break;
                    }

                    // Retrieve selected guest cart item
                    $bookingData = $_SESSION['booking_cart'][$index];
                    $qty = $_SESSION['cart_quantities'][$cartKey] ?? 1;
                    $bookingData['qty'] = max(1, min(10, (int) $qty));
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

            // Validate cart item
            $checkStmt = $conn->prepare("
                SELECT *
                FROM member_cart
                WHERE ITEM_ID = ? AND CUSTOMER_ID = ?
            ");

            $checkStmt->bind_param("is", $itemId, $customerId);
            $checkStmt->execute();

            $cartItem = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();

            if ($cartItem) {

                // Default quantity starts at 1
                $qty = (int) ($_SESSION['cart_quantities'][$itemId] ?? 1);

                // Increase quantity
                if ($action === 'plus' && $qty < 10) { //max quantity is 10
                    $_SESSION['cart_quantities'][$itemId] = $qty + 1;
                }

                // Decrease quantity
                if ($action === 'minus' && $qty > 1) { //min quantity is 1
                    $_SESSION['cart_quantities'][$itemId] = $qty - 1;
                }

                // Remove or edit item, and sync in the database (Database storage for members only)
                if ($action === 'remove' || $action === 'edit') {

                    $serviceId = (int) $cartItem['SERVICE_ID'];

                    // Save existing booking details before removing the cart item
                    if ($action === 'edit') {

                        $_SESSION['edit_booking_data'] = [
                            'service_id' => $serviceId,
                            'service_date' => $cartItem['TEMP_SERVICE_DATE'],
                            'service_time' => $cartItem['TEMP_SERVICE_TIME'],
                            'service_address' => $cartItem['TEMP_SERVICE_ADDRESS'],
                            'additional_notes' => $cartItem['TEMP_ADDITIONAL_NOTES']
                        ];
                    }

                    // Remove item from cart
                    $deleteStmt = $conn->prepare("
                        DELETE FROM member_cart
                        WHERE ITEM_ID = ? AND CUSTOMER_ID = ?
                    ");

                    $deleteStmt->bind_param("is", $itemId, $customerId);
                    $deleteStmt->execute();
                    $deleteStmt->close();

                    // Remove saved quantity
                    unset($_SESSION['cart_quantities'][$itemId]);

                    // Edit goes back to booking page with records saved
                    if ($action === 'edit'){ 
                        $redirect = 'index.php?page=booking&service_id=' . $serviceId;
                    }
                }
            }

        } else {

            // Guest Cart Actions
            if (preg_match('/^guest_(\d+)$/', (string) $cartKey, $matches)) {

                $index = (int) $matches[1];

                if (isset($_SESSION['booking_cart'][$index])) {

                    // Default quantity starts at 1
                    $qty = (int) ($_SESSION['cart_quantities'][$cartKey] ?? 1);

                    // Increase Quantity
                    if ($action === 'plus' && $qty < 10) {
                        $_SESSION['cart_quantities'][$cartKey] = $qty + 1;
                    }

                    // Decrease Quantity
                    if ($action === 'minus' && $qty > 1) {
                        $_SESSION['cart_quantities'][$cartKey] = $qty - 1;
                    }

                    // Remove or Edit Item
                    if ($action === 'remove' || $action === 'edit') {

                        $serviceId = (int) $_SESSION['booking_cart'][$index]['service_id'];


                        // Save existing booking details
                        if ($action === 'edit') {

                            $_SESSION['edit_booking_data'] = $_SESSION['booking_cart'][$index];
                        }

                        // Remove Item From Cart
                        unset($_SESSION['booking_cart'][$index]);

                        // Remove Saved Quantity
                        unset($_SESSION['cart_quantities'][$cartKey]);

                        // Edit Goes Back To Booking Page
                        if ($action === 'edit') {
                            $redirect = 'index.php?page=booking&service_id=' . $serviceId;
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
        ORDER BY mc.ITEM_ID DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $customerId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        // Retrieve service name
        $row['service_name'] = $serviceTypes[$row['SERVICE_TYPE']]
            ?? $row['SERVICE_DESCRIPTION'];

        // Retrieve quantity
        $row['qty'] = max(
            1,
            min(10, (int) ($_SESSION['cart_quantities'][$row['ITEM_ID']] ?? 1))
        );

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

        // Retrieve quantity
        $qty = max(
            1,
            min(10, (int) ($_SESSION['cart_quantities'][$cartKey] ?? 1))
        );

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

// Calculate total
$total = 0;

foreach ($cartItems as $item) {
    $qty = $item['qty'] ?? 1;
    $total = $total + ((float) $item['SERVICE_PRICE'] * $qty);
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
                <?php foreach ($cartItems as $index => $item): ?>

                    <?php
                    $itemId = $item['ITEM_ID'];
                    $cartKey = $item['cart_key'];
                    $qty = $item['qty'] ?? 1;
                    ?>

                <div class="card p-3 mb-3" style="max-width: 100%; margin: 0 0 16px 0;">
                        <!-- SERVICE NAME AND QUANTITY ADJUSTMENT -->
                        <div class="d-flex align-items-center justify-content-between mb-2">

                            <!-- SERVICE NAME -->
                            <div class="fw-bold">
                                <?php echo htmlspecialchars($item['service_name']); ?>
                            </div>

                            <!-- QUANTITY ADJUSTMENT -->
                            <form method="POST" action="index.php?page=cart"
                                class="d-flex align-items-center gap-1">

                                <input type="hidden" name="cart_key"
                                    value="<?php echo htmlspecialchars($cartKey); ?>">

                                <?php if ($customerId > 0): ?>
                                    <input type="hidden" name="item_id"
                                        value="<?php echo (int) $itemId; ?>">
                                <?php endif; ?>

                                <span class="small me-1">Qty</span>

                                <button type="submit" name="action" value="minus"
                                        class="btn btn-outline-secondary btn-sm"
                                        <?php echo $qty <= 1 ? 'disabled' : ''; ?>>
                                    -
                                </button>

                                <span class="border rounded px-2"><?php echo $qty; ?></span>

                                <button type="submit" name="action" value="plus"
                                        class="btn btn-outline-secondary btn-sm"
                                        <?php echo $qty >= 10 ? 'disabled' : ''; ?>>
                                    +
                                </button>

                            </form>

                        </div>
                        <!-- Inner parts (bookings of the service type) -->
                        <div class="card p-3 mb-3" style="max-width: 100%; margin: 0 0 16px 0;">

                            <div class="d-flex align-items-center gap-3">

                                <!-- SELECT CART ITEM -->
                                <div class="d-flex align-items-center">
                                    <input
                                        class="form-check-input cart-checkbox"
                                        type="checkbox"
                                        name="selected_items[]"
                                        value="<?php echo htmlspecialchars($cartKey); ?>"
                                        id="cartItem<?php echo $index; ?>"
                                        form="checkoutForm"
                                        data-price="<?php echo (float) $item['SERVICE_PRICE']; ?>"
                                        data-qty="<?php echo (int) $qty; ?>"
                                        style="width: 22px; height: 22px; cursor: pointer;"
                                    >
                                </div>

                                <!-- SERVICE INFORMATION -->
                                <div class="flex-grow-1">

                                    <div class="small">
                                        RM <?php echo number_format((float) $item['SERVICE_PRICE'], 2); ?> each
                                    </div>

                                    <div class="small text-muted">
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

                                    <div class="small text-muted">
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
                                <form method="POST" action="index.php?page=cart"
                                    class="d-flex gap-2">

                                    <input type="hidden" name="cart_key"
                                        value="<?php echo htmlspecialchars($cartKey); ?>">

                                    <?php if ($customerId > 0): ?>
                                        <input type="hidden" name="item_id"
                                            value="<?php echo (int) $itemId; ?>">
                                    <?php endif; ?>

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

<?php endif; ?>