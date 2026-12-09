<?php

//UI-08

// Database Connection
require_once __DIR__ . '/../includes/db_connect.php';

// Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Payment Methods (same values as the payment table)
$paymentMethods = ['Online Banking', 'e-Wallet'];

// Cart Items From cart.php
$cart = $_SESSION['booking_cart'] ?? [];

// Checkout Now From booking.php Saves One Pending Booking
if (count($cart) === 0 && isset($_SESSION['pending_booking'])) {
    $cart = [$_SESSION['pending_booking']];
}

// Retrieve Service Price And Number Of Workers From Database
$orderItems = [];
$total = 0;
$serviceId = 0;

$stmt = $conn->prepare("
    SELECT cs.SERVICE_PRICE, mc.WORKER_NUMBER
    FROM cleaning_service cs
    LEFT JOIN move_in_out_cleaning mc
        ON cs.SERVICE_ID = mc.SERVICE_ID
    WHERE cs.SERVICE_ID = ?
");
$stmt->bind_param("i", $serviceId);

foreach ($cart as $item) {

    $serviceId = (int) $item['service_id'];
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row) {
        $item['price'] = (float) $row['SERVICE_PRICE'];
        $item['workers'] = $row['WORKER_NUMBER'];
        $item['qty'] = $item['qty'] ?? 1;

        $orderItems[] = $item;

        $total = $total + ($item['price'] * $item['qty']);
    }
}

$stmt->close();

// Form Messages
$errorMessage = '';
$redirect = '';

// Process Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve Form Data
    $paymentMethod = $_POST['payment_method'] ?? '';

    // Validate Cart
    if (count($orderItems) === 0) {
        $errorMessage = 'Your cart is empty.';
    }

    // Validate Payment Method
    elseif (!in_array($paymentMethod, $paymentMethods)) {
        $errorMessage = 'Please select a valid payment method.';
    }

    else {

        $customerId = $_SESSION['user_id'];
        $companyName = 'Madam Housekeeping Company';
        $paymentIds = [];

        try {

            // Start Transaction (all rows are saved together or not at all)
            $conn->begin_transaction();

            // Prepare Insert Statements
            $bookingStmt = $conn->prepare("
                INSERT INTO booking
                    (BOOKING_ID, CUSTOMER_ID, SERVICE_ID, BOOKING_DATE, SERVICE_DATE,
                     SERVICE_TIME, SERVICE_ADDRESS, ADDITIONAL_NOTES)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $paymentStmt = $conn->prepare("
                INSERT INTO payment
                    (PAYMENT_ID, BOOKING_ID, PAYMENT_METHOD, PAYMENT_AMOUNT, PAYMENT_DATETIME)
                VALUES (?, ?, ?, ?, ?)
            ");

            $receiptStmt = $conn->prepare("
                INSERT INTO receipt (RECEIPT_ID, PAYMENT_ID, COMPANY_NAME)
                VALUES (?, ?, ?)
            ");

            $bookingId = 0;
            $paymentId = 0;
            $receiptId = 0;
            $itemServiceId = 0;
            $bookingDate = date('Y-m-d');
            $paymentDateTime = date('Y-m-d H:i:s');
            $serviceDate = '';
            $serviceTime = '';
            $serviceAddress = '';
            $additionalNotes = '';
            $amount = 0;

            $bookingStmt->bind_param(
                "isisssss",
                $bookingId, $customerId, $itemServiceId, $bookingDate,
                $serviceDate, $serviceTime, $serviceAddress, $additionalNotes
            );
            $paymentStmt->bind_param(
                "iisds",
                $paymentId, $bookingId, $paymentMethod, $amount, $paymentDateTime
            );
            $receiptStmt->bind_param("iis", $receiptId, $paymentId, $companyName);

            // Save Each Cart Item (one booking for each quantity)
            foreach ($orderItems as $item) {

                $itemServiceId = (int) $item['service_id'];
                $serviceDate = $item['service_date'];
                $serviceTime = $item['service_time'];
                $serviceAddress = substr($item['service_address'], 0, 100);
                $additionalNotes = substr($item['additional_notes'], 0, 200);
                $amount = $item['price'];

                for ($n = 0; $n < $item['qty']; $n++) {

                    // The ID columns are not auto increment, so use the next number
                    $result = $conn->query("SELECT COALESCE(MAX(BOOKING_ID), 0) + 1 AS next_id FROM booking FOR UPDATE");
                    $bookingId = (int) $result->fetch_assoc()['next_id'];
                    $bookingStmt->execute();

                    $result = $conn->query("SELECT COALESCE(MAX(PAYMENT_ID), 0) + 1 AS next_id FROM payment FOR UPDATE");
                    $paymentId = (int) $result->fetch_assoc()['next_id'];
                    $paymentStmt->execute();

                    $result = $conn->query("SELECT COALESCE(MAX(RECEIPT_ID), 0) + 1 AS next_id FROM receipt FOR UPDATE");
                    $receiptId = (int) $result->fetch_assoc()['next_id'];
                    $receiptStmt->execute();

                    $paymentIds[] = $paymentId;
                }
            }

            $conn->commit();

            // Clear Cart And Save Payment IDs For The Receipt Page
            unset($_SESSION['booking_cart'], $_SESSION['pending_booking']);
            $_SESSION['last_payment_ids'] = $paymentIds;

            $redirect = 'index.php?page=receipt';

        } catch (Exception $e) {

            $conn->rollback();
            $errorMessage = 'Payment failed. Please try again.';
        }
    }
}
?>

<?php if ($redirect !== ''): ?>

    <!-- REDIRECT TO RECEIPT PAGE -->
    <script>
        window.location.href = "<?php echo $redirect; ?>";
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
            <p class="text-muted">Please add a housekeeping service to your cart first.</p>
            <div>
                <a href="index.php?page=services" class="btn btn-primary px-4">Browse Services</a>
            </div>
        </div>

    <?php else: ?>

    <form method="POST" action="index.php?page=checkout">

        <!-- BOOKING DETAILS -->
        <?php foreach ($orderItems as $i => $item): ?>

            <div class="row g-4 mb-3">

                <!-- LEFT COLUMN -->
                <div class="col-md-6">

                    <?php if (count($orderItems) > 1): ?>
                        <h5 class="fw-bold">Service <?php echo $i + 1; ?></h5>
                    <?php endif; ?>

                    <!-- ADDRESS -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea class="form-control" rows="3" readonly><?php echo htmlspecialchars($item['service_address']); ?></textarea>
                    </div>

                    <!-- SERVICE DATE -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Services date</label>
                        <input type="text" class="form-control" readonly
                               value="<?php echo date('j-M-Y | l', strtotime($item['service_date'])); ?>">
                    </div>

                    <!-- SERVICE TIME -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Services time</label>
                        <input type="text" class="form-control" readonly
                               value="<?php echo htmlspecialchars(str_replace('-', ' - ', $item['service_time'])); ?>">
                    </div>

                    <!-- SERVICE TYPE -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Services type</label>
                        <input type="text" class="form-control" readonly
                               value="<?php echo htmlspecialchars($item['service_name']); ?>">
                    </div>

                </div>

                <!-- RIGHT COLUMN -->
                <div class="col-md-6">

                    <!-- ADDITIONAL NOTES -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Additional Notes</label>
                        <textarea class="form-control" rows="5" readonly><?php echo htmlspecialchars($item['additional_notes']); ?></textarea>
                    </div>

                </div>

            </div>

            <hr>

        <?php endforeach; ?>

        <div class="row g-4">

            <div class="col-md-6 offset-md-6">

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
                                (<?php echo htmlspecialchars($item['service_name']); ?>
                                x <?php echo $item['qty']; ?>)
                            </span>
                            <span>RM <?php echo number_format($item['price'] * $item['qty'], 2); ?></span>
                        </div>

                        <div class="d-flex justify-content-between small">
                            <span>Number of Worker</span>
                            <span><?php echo $item['workers'] !== null ? (int) $item['workers'] : '-'; ?></span>
                        </div>

                    <?php endforeach; ?>

                    <hr>

                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Total</span>
                        <span>RM <?php echo number_format($total, 2); ?></span>
                    </div>

                </div>

                <!-- FORM BUTTONS -->
                <div class="d-flex justify-content-end gap-2">

                    <a href="index.php?page=cart" class="btn btn-outline-secondary px-4">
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
