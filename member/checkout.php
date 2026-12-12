<?php

//UI-08

// Database Connection
require_once __DIR__ . '/../includes/db_connect.php';

// Mailer (sends the booking confirmation email)
require_once __DIR__ . '/../includes/mailer.php';

// Send Booking Confirmation Email
function send_booking_email($toEmail, $toName, $paymentId, $paymentMethod, $items, $total, $timeSlots)
{
    $company = 'Madam Housekeeping Company';
    $name    = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');

    $html = '<p>Hi ' . $name . ',</p>'
          . '<p>Thank you for your booking. Your payment has been received.</p>'
          . '<p><strong>Payment ID:</strong> ' . (int) $paymentId . '<br>'
          . '<strong>Payment method:</strong> ' . htmlspecialchars($paymentMethod, ENT_QUOTES, 'UTF-8') . '</p>';

    $text = "Hi {$toName},\n\nThank you for your booking. Your payment has been received.\n\n"
          . "Payment ID: {$paymentId}\nPayment method: {$paymentMethod}\n";

    foreach ($items as $i => $item) {

        $date = !empty($item['service_date'])
            ? date('j-M-Y | l', strtotime($item['service_date']))
            : '-';
        $time = $timeSlots[$item['service_time']] ?? $item['service_time'];
        $fee  = number_format($item['price'], 2);

        $html .= '<hr><p><strong>Service ' . ($i + 1) . ': '
              . htmlspecialchars($item['service_name'], ENT_QUOTES, 'UTF-8') . '</strong><br>'
              . 'Date: ' . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . '<br>'
              . 'Time: ' . htmlspecialchars($time, ENT_QUOTES, 'UTF-8') . '<br>'
              . 'Address: ' . htmlspecialchars($item['service_address'], ENT_QUOTES, 'UTF-8') . '<br>'
              . 'Additional notes: ' . htmlspecialchars($item['additional_notes'], ENT_QUOTES, 'UTF-8') . '<br>'
              . 'Cleaning fee: RM ' . $fee . '</p>';

        $text .= "\nService " . ($i + 1) . ": {$item['service_name']}\n"
              . "Date: {$date}\nTime: {$time}\nAddress: {$item['service_address']}\n"
              . "Additional notes: {$item['additional_notes']}\nCleaning fee: RM {$fee}\n";
    }

    $html .= '<hr><p><strong>Total payment: RM ' . number_format($total, 2) . '</strong></p>'
           . '<p>' . $company . '</p>';
    $text .= "\nTotal payment: RM " . number_format($total, 2) . "\n\n" . $company;

    return mail__send($toEmail, $toName, $company . ' - Booking Confirmation', $html, $text);
}

// Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Payment Methods (same values as the payment table)
$paymentMethods = ['Online Banking', 'e-Wallet'];

// Service Types
$serviceTypes = [
    'R' => 'Regular Cleaning',
    'D' => 'Deep Cleaning',
    'M' => 'Move-in / Move-out Cleaning'
];

// Service Time Slots
$timeSlots = [
    '0800-1200' => '08:00 AM - 12:00 PM',
    '1300-1700' => '01:00 PM - 05:00 PM'
];

// Customer ID
$customerId = isset($_SESSION['user_id'])
    ? (int) $_SESSION['user_id']
    : 0;

// Cart Items Selected From cart.php
$selectedCartIds = $_SESSION['checkout_item_ids'] ?? [];

// Checkout Now From booking.php Saves One Pending Booking
$pendingBooking = $_SESSION['pending_booking'] ?? null;


// Retrieve Service Price And Number Of Workers From Database
$orderItems = [];
$total = 0;
$isCartCheckout = false;

// Form Messages
$errorMessage = '';
$redirect = '';

// Check Whether Customer Is Logged In
if ($customerId <= 0) {
    $errorMessage = 'Please log in before proceeding with payment.';
}

// Retrieve Selected Cart Items
elseif (is_array($selectedCartIds) && count($selectedCartIds) > 0) {

    $isCartCheckout = true;

    // Validate Selected Cart Item IDs
    $selectedCartIds = array_values(array_unique(array_filter(
        array_map('intval', $selectedCartIds),
        function ($id) {
            return $id > 0;
        }
    )));

    if (count($selectedCartIds) === 0) {

        $errorMessage = 'Please select at least one service from your cart.';

    } else {

        // Prepare Selected Cart Item Query
        $placeholders = implode(',', array_fill(0, count($selectedCartIds), '?'));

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
                cs.SERVICE_DESCRIPTION,
                mic.WORKER_NUMBER

            FROM member_cart mc

            INNER JOIN cleaning_service cs
                ON mc.SERVICE_ID = cs.SERVICE_ID

            LEFT JOIN move_in_out_cleaning mic
                ON cs.SERVICE_ID = mic.SERVICE_ID

            WHERE mc.CUSTOMER_ID = ?
            AND mc.ITEM_ID IN ($placeholders)

            ORDER BY mc.ITEM_ID DESC
        ";

        $stmt = $conn->prepare($sql);

        // Bind Customer ID And Selected Item IDs
        $bindValues = array_merge([$customerId], $selectedCartIds);
        $types = str_repeat('i', count($bindValues));

        $bindParams = [];

        foreach ($bindValues as $key => $value) {
            $bindParams[$key] = &$bindValues[$key];
        }

        array_unshift($bindParams, $types);

        call_user_func_array([$stmt, 'bind_param'], $bindParams);

        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {

            $serviceType = $row['SERVICE_TYPE'];

            $orderItems[] = [
                'item_id' => (int) $row['ITEM_ID'],
                'service_id' => (int) $row['SERVICE_ID'],
                'service_name' => $serviceTypes[$serviceType]
                    ?? $row['SERVICE_DESCRIPTION'],
                'price' => (float) $row['SERVICE_PRICE'],
                'workers' => $row['WORKER_NUMBER'],
                'service_date' => $row['TEMP_SERVICE_DATE'],
                'service_time' => $row['TEMP_SERVICE_TIME'],
                'service_address' => $row['TEMP_SERVICE_ADDRESS'],
                'additional_notes' => $row['TEMP_ADDITIONAL_NOTES']
            ];

            $total += (float) $row['SERVICE_PRICE'];
        }

        $stmt->close();

        // Ensure All Selected Items Belong To The Customer
        if (count($orderItems) !== count($selectedCartIds)) {
            $orderItems = [];
            $total = 0;
            $errorMessage = 'Some selected cart items could not be found. Please return to your cart and try again.';
        }
    }
}

// Retrieve One Pending Booking From booking.php
elseif ($pendingBooking !== null) {

    $serviceId = (int) ($pendingBooking['service_id'] ?? 0);

    if ($serviceId > 0) {

        $stmt = $conn->prepare("
            SELECT
                cs.SERVICE_ID,
                cs.SERVICE_PRICE,
                cs.SERVICE_TYPE,
                cs.SERVICE_DESCRIPTION,
                mic.WORKER_NUMBER

            FROM cleaning_service cs

            LEFT JOIN move_in_out_cleaning mic
                ON cs.SERVICE_ID = mic.SERVICE_ID

            WHERE cs.SERVICE_ID = ?
        ");

        $stmt->bind_param("i", $serviceId);
        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        if ($row) {

            $serviceType = $row['SERVICE_TYPE'];

            $orderItems[] = [
                'item_id' => null,
                'service_id' => (int) $row['SERVICE_ID'],
                'service_name' => $serviceTypes[$serviceType]
                    ?? $row['SERVICE_DESCRIPTION'],
                'price' => (float) $row['SERVICE_PRICE'],
                'workers' => $row['WORKER_NUMBER'],
                'service_date' => $pendingBooking['service_date'] ?? '',
                'service_time' => $pendingBooking['service_time'] ?? '',
                'service_address' => $pendingBooking['service_address'] ?? '',
                'additional_notes' => $pendingBooking['additional_notes'] ?? ''
            ];

            $total = (float) $row['SERVICE_PRICE'];

        } else {

            $errorMessage = 'The selected service could not be found.';
        }

    } else {

        $errorMessage = 'Invalid booking information.';
    }
}

// Process Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve Form Data
    $paymentMethod = $_POST['payment_method'] ?? '';

    // Validate Customer
    if ($customerId <= 0) {

        $errorMessage = 'Please log in before proceeding with payment.';

    }

    // Validate Cart
    elseif (count($orderItems) === 0) {

        $errorMessage = 'There are no services to pay for.';

    }

    // Validate Payment Method
    elseif (!in_array($paymentMethod, $paymentMethods, true)) {

        $errorMessage = 'Please select a valid payment method.';

    }

    else {

        $companyName = 'Madam Housekeeping Company';

        try {

            // Start Transaction (all rows are saved together or not at all)
            $conn->begin_transaction();

            // Generate One Payment ID
            $result = $conn->query("
                SELECT COALESCE(MAX(PAYMENT_ID), 0) + 1 AS next_id
                FROM payment
                FOR UPDATE
            ");

            $paymentId = (int) $result->fetch_assoc()['next_id'];

            // Generate Receipt ID
            $result = $conn->query("
                SELECT COALESCE(MAX(RECEIPT_ID), 0) + 1 AS next_id
                FROM receipt
                FOR UPDATE
            ");

            $receiptId = (int) $result->fetch_assoc()['next_id'];

            // Generate First Booking ID
            $result = $conn->query("
                SELECT COALESCE(MAX(BOOKING_ID), 0) + 1 AS next_id
                FROM booking
                FOR UPDATE
            ");

            $bookingId = (int) $result->fetch_assoc()['next_id'];

            // Payment Date And Time
            $paymentDateTime = date('Y-m-d H:i:s');

            // Insert One Payment Record For All Selected Services
            $paymentStmt = $conn->prepare("
                INSERT INTO payment (
                    PAYMENT_ID,
                    PAYMENT_METHOD,
                    PAYMENT_AMOUNT,
                    PAYMENT_DATETIME
                )
                VALUES (?, ?, ?, ?)
            ");

            $paymentStmt->bind_param(
                "isds",
                $paymentId,
                $paymentMethod,
                $total,
                $paymentDateTime
            );

            $paymentStmt->execute();

            // Prepare Insert Booking Statement
            $bookingStmt = $conn->prepare("
                INSERT INTO booking (
                    BOOKING_ID,
                    CUSTOMER_ID,
                    SERVICE_ID,
                    PAYMENT_ID,
                    BOOKING_DATE,
                    SERVICE_DATE,
                    SERVICE_TIME,
                    SERVICE_ADDRESS,
                    ADDITIONAL_NOTES
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $bookingDate = date('Y-m-d');

            $itemServiceId = 0;
            $serviceDate = '';
            $serviceTime = '';
            $serviceAddress = '';
            $additionalNotes = '';

            $bookingStmt->bind_param(
                "iiiisssss",
                $bookingId,
                $customerId,
                $itemServiceId,
                $paymentId,
                $bookingDate,
                $serviceDate,
                $serviceTime,
                $serviceAddress,
                $additionalNotes
            );

            // Save Each Selected Service As A Separate Booking
            foreach ($orderItems as $item) {

                $itemServiceId = (int) $item['service_id'];
                $serviceDate = $item['service_date'];
                $serviceTime = $item['service_time'];
                $serviceAddress = $item['service_address'];
                $additionalNotes = $item['additional_notes'];

                // Use The Same Payment ID For Every Booking
                $bookingStmt->execute();

                // Generate Next Booking ID
                $bookingId++;
            }

            // Prepare Insert Receipt Statement
            $receiptStmt = $conn->prepare("
                INSERT INTO receipt (
                    RECEIPT_ID,
                    PAYMENT_ID,
                    COMPANY_NAME
                )
                VALUES (?, ?, ?)
            ");

            // One Receipt For One Payment
            $receiptStmt->bind_param(
                "iis",
                $receiptId,
                $paymentId,
                $companyName
            );

            $receiptStmt->execute();

            // Remove Only The Selected Cart Items After Successful Payment
            if ($isCartCheckout) {

                $deleteStmt = $conn->prepare("
                    DELETE FROM member_cart
                    WHERE ITEM_ID = ?
                    AND CUSTOMER_ID = ?
                ");

                $deleteItemId = 0;

                $deleteStmt->bind_param(
                    "ii",
                    $deleteItemId,
                    $customerId
                );

                foreach ($orderItems as $item) {

                    $deleteItemId = (int) $item['item_id'];

                    $deleteStmt->execute();

                    // Clear Temporary Quantity Session
                    unset($_SESSION['cart_quantities'][$deleteItemId]);
                }

                $deleteStmt->close();
            }

            // Close Prepared Statements
            $paymentStmt->close();
            $bookingStmt->close();
            $receiptStmt->close();

            // Commit Transaction
            $conn->commit();

            // Send Confirmation Email (a failed email must not cancel the payment)
            $_SESSION['booking_confirmation_email_sent'] = false;
            try {
                $_SESSION['booking_confirmation_email_sent'] = send_booking_email(
                    $_SESSION['customer_email'] ?? ($_SESSION['email'] ?? ''),
                    $_SESSION['name'] ?? 'Customer',
                    $paymentId,
                    $paymentMethod,
                    $orderItems,
                    $total,
                    $timeSlots
                );
            } catch (Throwable $mailError) {
                error_log('Checkout Email Error: ' . $mailError->getMessage());
            }

            // Clear Cart And Save Payment ID For The Receipt Page
            unset(
                $_SESSION['pending_booking'],
                $_SESSION['checkout_item_ids']
            );

            // Clear editing data after successfully saving the pending booking
            unset($_SESSION['edit_booking_data']);

            // Keep One Payment ID For The Receipt Page
            $_SESSION['last_payment_id'] = $paymentId;
            $_SESSION['last_payment_ids'] = [$paymentId];

            $redirect = 'index.php?page=receipt';

        } catch (Throwable $e) {

            // Rollback Transaction If Any Error Occurs
            $conn->rollback();

            $errorMessage = 'Payment failed. Please try again.';

            // For Development Only: Check The Actual Error In XAMPP
            error_log('Checkout Error: ' . $e->getMessage());
        }
    }
}
?>

<?php if ($redirect !== ''): ?>

    <!-- REDIRECT TO RECEIPT PAGE -->
    <script>
        window.location.href = "<?php echo htmlspecialchars($redirect); ?>";
    </script>

<?php else: ?>

<!-- PAYMENT PAGE -->
<div class="container py-4">

    <!-- PAGE TITLE -->
    <h1 class="fw-bold mb-4">Payment</h1>

    <!-- ERROR MESSAGE -->
    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>

    <?php if (count($orderItems) === 0): ?>

        <!-- EMPTY CART -->
        <div class="card p-5 text-center" style="max-width: 100%; margin: 0;">
            <h5 class="fw-bold">Nothing to pay for</h5>
            <p class="text-muted">
                Please select a housekeeping service before proceeding with payment.
            </p>
            <div>
                <a href="index.php?page=services" class="btn btn-primary px-4">
                    Browse Services
                </a>
            </div>
        </div>

    <?php else: ?>

    <form method="POST" action="index.php?page=checkout">

        <div class="row g-4">

            <!-- LEFT COLUMN -->
            <div class="col-md-6">

                <?php foreach ($orderItems as $i => $item): ?>

                    <?php if (count($orderItems) > 1): ?>
                        <h5 class="fw-bold">
                            Service <?php echo $i + 1; ?>
                        </h5>
                    <?php endif; ?>

                    <!-- ADDRESS -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea class="form-control" rows="3" readonly><?php echo htmlspecialchars($item['service_address']); ?></textarea>
                    </div>

                    <!-- SERVICE DATE -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Services date</label>
                        <input
                            type="text"
                            class="form-control"
                            readonly
                            value="<?php echo !empty($item['service_date'])
                                ? date('j-M-Y | l', strtotime($item['service_date']))
                                : '-'; ?>"
                        >
                    </div>

                    <!-- SERVICE TIME -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Services time</label>
                        <input
                            type="text"
                            class="form-control"
                            readonly
                            value="<?php
                                echo htmlspecialchars(
                                    $timeSlots[$item['service_time']]
                                    ?? $item['service_time']
                                );
                            ?>"
                        >
                    </div>

                    <!-- SERVICE TYPE -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Services type</label>
                        <input
                            type="text"
                            class="form-control"
                            readonly
                            value="<?php echo htmlspecialchars($item['service_name']); ?>"
                        >
                    </div>

                <?php endforeach; ?>

            </div>

            <!-- RIGHT COLUMN -->
            <div class="col-md-6">

                <!-- ADDITIONAL NOTES -->
                <?php foreach ($orderItems as $i => $item): ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Additional Notes<?php echo count($orderItems) > 1 ? ' (Service ' . ($i + 1) . ')' : ''; ?>
                        </label>
                        <textarea class="form-control" rows="5" readonly><?php echo htmlspecialchars($item['additional_notes']); ?></textarea>
                    </div>
                <?php endforeach; ?>

                <!-- PAYMENT METHOD -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Payment method</label>

                    <select name="payment_method" class="form-select" required>

                        <option value="">Select payment method</option>

                        <?php foreach ($paymentMethods as $method): ?>
                            <option value="<?php echo htmlspecialchars($method); ?>">
                                <?php echo htmlspecialchars($method); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <!-- PAYMENT DETAILS -->
                <label class="form-label fw-semibold">Payment Details</label>

                <div class="card p-3 mb-3" style="max-width: 100%; margin: 0 0 16px 0;">

                    <?php foreach ($orderItems as $item): ?>

                        <div class="d-flex justify-content-between">
                            <span>
                                Cleaning Fee
                                (<?php echo htmlspecialchars($item['service_name']); ?>)
                            </span>

                            <span>
                                RM <?php echo number_format($item['price'], 2); ?>
                            </span>
                        </div>

                    <?php endforeach; ?>

                    <hr>

                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Total Payment</span>
                        <span>RM <?php echo number_format($total, 2); ?></span>
                    </div>

                </div>

                <!-- FORM BUTTONS -->
                <div class="d-flex justify-content-end gap-2">

                    <a
                        href="index.php?page=cart"
                        class="btn btn-outline-secondary px-4"
                    >
                        Cancel
                    </a>

                    <button type="submit" class="btn btn-secondary px-4">
                        Pay
                    </button>

                </div>

            </div>

        </div>

    </form>

    <?php endif; ?>

</div>

<?php endif; ?>