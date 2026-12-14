<?php

//UI-04

// Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
require_once __DIR__ . '/../includes/db_connect.php';

// Retrieve logged-in member information
$member = null;

if (
    isset($_SESSION['user_id']) &&
    ($_SESSION['role'] ?? '') === 'member'
) {

    $customerId = (string) $_SESSION['user_id'];

    $stmt = $conn->prepare(
        "SELECT
            CUSTOMER_NAME,
            CUSTOMER_PHONE,
            CUSTOMER_EMAIL,
            CUSTOMER_ADDRESS
         FROM registered_member
         WHERE CUSTOMER_ID = ?
         LIMIT 1"
    );

    if ($stmt) {

        $stmt->bind_param("s", $customerId);
        $stmt->execute();

        $result = $stmt->get_result();
        $member = $result->fetch_assoc();

        $stmt->close();
    }
}

// Clear previous editing data when starting a new booking
if (isset($_GET['new_booking']) && $_GET['new_booking'] === '1') {

    unset(
        $_SESSION['edit_booking_data'],
        $_SESSION['edit_cart_item_id'],
        $_SESSION['edit_cart_key']
    );

}

/* Get selected service ID from the previous page (services.php) 
or from the edit booking session data*/
$editBookingData = $_SESSION['edit_booking_data'] ?? [];

$selectedServiceId = isset($_GET['service_id'])
    ? (int) $_GET['service_id']
    : (int) ($_POST['service_id'] ?? $editBookingData['service_id'] ?? 0);

// Retrieve original cart item ID or session key when editing
$editCartItemId = (int) (
    $_SESSION['edit_cart_item_id']
    ?? $editBookingData['item_id']
    ?? 0
);

$editCartKey = $_SESSION['edit_cart_key']
    ?? $editBookingData['cart_key']
    ?? null;

// Customer login status
$isMember = (
    isset($_SESSION['user_id']) &&
    ($_SESSION['role'] ?? '') === 'member'
);

// Check whether the customer is editing an existing cart item
if ($isMember) {

    // Members use ITEM_ID to identify their cart item
    $isEditing = $editCartItemId > 0;

} else {

    // Public users use the session cart key to identify their cart item
    $isEditing = (
        $editCartKey !== null &&
        !empty($editBookingData)
    );

}

// Initialize guest cart
if (!isset($_SESSION['booking_cart'])) {
    $_SESSION['booking_cart'] = [];
}

// Service type information (3 types of cleaning service)
$serviceTypes = [
    'R' => 'Regular Cleaning',
    'D' => 'Deep Cleaning',
    'M' => 'Move-in/Move-out Cleaning',
];

// Retrieve available housekeeping services
$sql = "
    SELECT SERVICE_ID, SERVICE_PRICE, SERVICE_TYPE, SERVICE_DESCRIPTION
    FROM cleaning_service
    ORDER BY SERVICE_ID ASC
";

$result = $conn->query($sql);

// Store services row in an array for easy access
$services = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Store each service row in the $services array with SERVICE_ID as the index
        $services[$row['SERVICE_ID']] = $row;
    }
}

// Available timeslots
$timeSlots = [
    '0800-1200' => '08:00 AM - 12:00 PM',
    '1300-1700' => '01:00 PM - 05:00 PM'
];

// Selected service
$selectedService = $services[$selectedServiceId] ?? null;

// Form messages
$errorMessage = '';
$successMessage = '';

// Admin WhatsApp number
$adminWhatsApp = '60105553136';

// Process booking form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve form data
    $customerName = trim($_POST['customer_name'] ?? '');
    $customerPhone = trim($_POST['customer_phone'] ?? '');
    $customerEmail = trim($_POST['customer_email'] ?? '');
    $serviceAddress = trim($_POST['service_address'] ?? '');
    $serviceDate = $_POST['service_date'] ?? '';
    $serviceTime = $_POST['service_time'] ?? '';
    $additionalNotes = trim($_POST['additional_notes'] ?? '');
    $action = $_POST['action'] ?? '';

    // Validate selected service
    if (!$selectedService) {
        $errorMessage = 'Please select a valid housekeeping service.';
    }

    // Validate required fields
    // Check if any required field is empty
    elseif (
        $customerName === '' ||
        $customerPhone === '' ||
        $customerEmail === '' ||
        $serviceAddress === '' ||
        $serviceDate === '' ||
        $serviceTime === ''
    ) {
        $errorMessage = 'Please complete all required fields.';
    }

    // Validate email
    elseif (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    }

    // Validate date
    elseif (
        !DateTime::createFromFormat('Y-m-d', $serviceDate) ||
        DateTime::createFromFormat('Y-m-d', $serviceDate)->format('Y-m-d') !== $serviceDate ||
        $serviceDate < date('Y-m-d')
    ) {
        $errorMessage = 'Please select a valid service date.';
    }

    // Validate timeslot
    elseif (!array_key_exists($serviceTime, $timeSlots)) {
        $errorMessage = 'Please select a valid timeslot.';
    }

    // Validate form action
    elseif (!in_array($action, ['add_to_cart', 'checkout_now'])) {
        $errorMessage = 'Invalid booking request.';
    }

    // After passing all validation
    else {
        // Prepare temporary booking information
        $bookingData = [
            'service_id' => (int) $selectedService['SERVICE_ID'],
            'service_name' => $serviceTypes[$selectedService['SERVICE_TYPE']]
                ?? $selectedService[$row['SERVICE_TYPE']],
            'service_price' => (float) $selectedService['SERVICE_PRICE'],
            'customer_name' => $customerName,
            'customer_phone' => $customerPhone,
            'customer_email' => $customerEmail,
            'service_address' => $serviceAddress,
            'booking_date' => date('Y-m-d'),
            'service_date' => $serviceDate,
            'service_time' => $serviceTime,
            'additional_notes' => $additionalNotes
        ];

        // ACTION 1: Add booking to cart
        if ($action === 'add_to_cart') {

            // Check whether the customer is logged in as a member
            // Only members can add to cart and save in database, guest users will save in session
            if ($isMember) {

                // Retrieve customer and service IDs
                $customerId = (string) $_SESSION['user_id'];
                $serviceId = (int) $selectedService['SERVICE_ID'];

                // Check whether this is an existing member cart item being edited
                if ($isEditing && $editCartItemId > 0) {

                    // Update the existing member cart item
                    $stmt = $conn->prepare("
                        UPDATE member_cart
                        SET
                            SERVICE_ID = ?,
                            TEMP_SERVICE_DATE = ?,
                            TEMP_SERVICE_TIME = ?,
                            TEMP_SERVICE_ADDRESS = ?,
                            TEMP_ADDITIONAL_NOTES = ?
                        WHERE ITEM_ID = ?
                        AND CUSTOMER_ID = ?
                    ");

                    if ($stmt) {

                        $stmt->bind_param(
                            "issssis",
                            $serviceId,
                            $serviceDate,
                            $serviceTime,
                            $serviceAddress,
                            $additionalNotes,
                            $editCartItemId,
                            $customerId
                        );

                        if ($stmt->execute() && $stmt->affected_rows >= 0) {

                            if ($stmt->affected_rows >= 0) {
                                $successMessage = 'Your booking has been successfully updated!';
                            }

                            // Clear editing data after successfully saving the updated booking
                            unset(
                                $_SESSION['edit_booking_data'],
                                $_SESSION['edit_cart_item_id'],
                                $_SESSION['edit_cart_key']
                            );

                        } else {

                            $errorMessage = 'Unable to update your booking. Please try again.';
                        }

                        $stmt->close();

                    } else {

                        $errorMessage = 'Database error. Please try again later.';
                    }

                } else {

                    // Insert selected service into member_cart table (database)
                    $stmt = $conn->prepare("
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

                    // Check if the SQL statement was prepared successfully (prevents SQL injection)
                    if ($stmt) {

                        // Bind booking values to the query placeholders (i = integer, s = string)
                        $stmt->bind_param(
                            "sissss", // Bind parameters: integer, integer, string, string, string, string
                            $customerId,
                            $serviceId,
                            $serviceDate,
                            $serviceTime,
                            $serviceAddress,
                            $additionalNotes
                        );

                        if ($stmt->execute()) {

                            $successMessage = 'Your booking has been successfully added to the cart!';

                        } else {

                            $errorMessage = 'Unable to add your booking to the cart. Please try again.';
                        }

                        $stmt->close();

                    } else {

                        $errorMessage = 'Database error. Please try again later.';
                    }
                }

            }

            // If the user is not logged in as a member, save the booking in session
            else {

                // Check whether this is an existing guest cart item being edited
                if (
                    $isEditing &&
                    $editCartKey !== null &&
                    array_key_exists($editCartKey, $_SESSION['booking_cart'])
                ) {

                    // Update the existing guest cart item
                    $_SESSION['booking_cart'][$editCartKey] = $bookingData;

                    $successMessage = 'Your booking has been successfully updated!';

                } else {

                    // Add new booking to guest session cart
                    $_SESSION['booking_cart'][] = $bookingData;

                    $successMessage = 'Your booking has been successfully added to the cart!';
                }

                // Clear editing data after successfully saving the updated booking
                unset(
                    $_SESSION['edit_booking_data'],
                    $_SESSION['edit_cart_item_id'],
                    $_SESSION['edit_cart_key']
                );
            }
        }

        // ACTION 2: Proceed to payment
        elseif ($action === 'checkout_now') {

            // When editing an existing member cart item, update it before checkout
            if ($isMember && $isEditing && $editCartItemId > 0) {

                $customerId = (string) $_SESSION['user_id'];
                $serviceId = (int) $selectedService['SERVICE_ID'];

                $stmt = $conn->prepare("
                    UPDATE member_cart
                    SET
                        SERVICE_ID = ?,
                        TEMP_SERVICE_DATE = ?,
                        TEMP_SERVICE_TIME = ?,
                        TEMP_SERVICE_ADDRESS = ?,
                        TEMP_ADDITIONAL_NOTES = ?
                    WHERE ITEM_ID = ?
                    AND CUSTOMER_ID = ?
                ");

                if (!$stmt) {

                    $errorMessage = 'Database error. Please try again later.';

                } else {

                    $stmt->bind_param(
                        "issssis",
                        $serviceId,
                        $serviceDate,
                        $serviceTime,
                        $serviceAddress,
                        $additionalNotes,
                        $editCartItemId,
                        $customerId
                    );

                    if ($stmt->execute()) {

                        $stmt->close();

                        // Select only the updated cart item for checkout
                        $_SESSION['checkout_item_ids'] = [$editCartItemId];

                        // Clear editing data after successfully saving the updated booking
                        unset(
                            $_SESSION['edit_booking_data'],
                            $_SESSION['edit_cart_item_id'],
                            $_SESSION['edit_cart_key']
                        );

                        header('Location: index.php?page=checkout');
                        exit();

                    } else {

                        $errorMessage = 'Unable to update your booking. Please try again.';
                        $stmt->close();
                    }
                }

            } else {

                // Save one pending booking for direct checkout
                $_SESSION['pending_booking'] = $bookingData;

                // Check Registered Member Login
                if ($isMember) {

                    // Members can proceed to checkout directly
                    header('Location: index.php?page=checkout');
                    exit();

                } else {

                    // Guest users must log in first before proceeding to checkout
                    header('Location: index.php?page=login');
                    exit();
                }
            }
        }
    }
}

// Display Selected Service Information
$selectedServiceName = $selectedService //any service selected? If no service, display empty string(next 3rd line)
    ? ($serviceTypes[$selectedService['SERVICE_TYPE']] // Look up the service name from $serviceTypes
        ?? $selectedService['SERVICE_TYPE']) // If not found, use the service type code
    : '';

// Prepare WhatsApp Chat Link
$whatsappMessage = urlencode(
    'Hello, I would like to enquire about your housekeeping services.'
);

$whatsappLink = 'https://wa.me/' . $adminWhatsApp . '?text=' . $whatsappMessage;

// Prepare form values
$formCustomerName = $_POST['customer_name']
    ?? $editBookingData['customer_name']
    ?? $member['CUSTOMER_NAME']
    ?? '';

$formCustomerPhone = $_POST['customer_phone']
    ?? $editBookingData['customer_phone']
    ?? $member['CUSTOMER_PHONE']
    ?? '';

$formCustomerEmail = $_POST['customer_email']
    ?? $editBookingData['customer_email']
    ?? $member['CUSTOMER_EMAIL']
    ?? '';

$formServiceAddress = $_POST['service_address']
    ?? $editBookingData['service_address']
    ?? $member['CUSTOMER_ADDRESS']
    ?? '';

$formServiceDate = $_POST['service_date']
    ?? $editBookingData['service_date']
    ?? '';

$formServiceTime = $_POST['service_time']
    ?? $editBookingData['service_time']
    ?? '';

$formAdditionalNotes = $_POST['additional_notes']
    ?? $editBookingData['additional_notes']
    ?? '';

?>

<!-- BOOKING PAGE -->
<div class="container py-5" style="position: relative;">

    <!-- PAGE TITLE -->
    <div class="mb-4">
        <h1 class="fw-bold">Book Your Service</h1>
        <p class="text-muted">
            Enter your details and select your preferred cleaning schedule.
        </p>
    </div>

    <!-- ERROR MESSAGE -->
    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>

    <!-- BOOKING FORM -->
    <form method="POST" id="bookingForm" novalidate action="index.php?page=booking&service_id=<?php echo $selectedServiceId; ?>">

        <div class="row g-4">

            <!-- LEFT COLUMN -->
            <div class="col-md-6">

                <!-- CUSTOMER NAME -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Full Name *</label>
                    <input type="text"
                           name="customer_name"
                           class="form-control"
                           id="full_name"
                           value="<?php echo htmlspecialchars($formCustomerName); ?>"
                           placeholder="e.g. John Doe"
                           required>
                </div>

                <!-- CUSTOMER PHONE -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Phone Number *</label>
                    <input type="tel"
                           name="customer_phone"
                           class="form-control"
                           id="phone"
                           value="<?php echo htmlspecialchars($formCustomerPhone); ?>"
                           placeholder="e.g. 0123456789"
                           required>
                </div>

                <!-- CUSTOMER EMAIL -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email *</label>
                    <input type="email"
                           name="customer_email"
                           class="form-control"
                           id="email"
                           placeholder="e.g. john@example.com"
                           value="<?php echo htmlspecialchars($formCustomerEmail); ?>"
                           required>
                </div>

                <!-- SERVICE ADDRESS -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Address *</label>
                    <textarea name="service_address"
                              class="form-control"
                              rows="3"
                              id="address"
                              placeholder="e.g. No. 123, Jalan ABC, 12345, Kuching, Sarawak"
                              required><?php echo htmlspecialchars($formServiceAddress); ?></textarea>
                </div>

              
                <!-- SERVICE TYPE -->
                <div class="mb-3">

                    <label class="form-label fw-semibold">
                        Service Type *
                    </label>

                    <div class="form-control bg-light">
                        <?php echo htmlspecialchars($selectedServiceName); ?>
                    </div>

                    <input type="hidden"
                        name="service_id"
                        value="<?php echo htmlspecialchars((string)$selectedServiceId); ?>">

                </div>

            </div>

            <!-- RIGHT COLUMN -->
            <div class="col-md-6">

                <!-- SERVICE DATE -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Date *
                    </label>

                    <input type="date"
                           name="service_date"
                           class="form-control"
                           min="<?php echo date('Y-m-d'); ?>"
                           value="<?php echo htmlspecialchars($formServiceDate); ?>"
                           required>
                </div>

                <!-- SERVICE TIMESLOT -->
                <div class="mb-3">
                    <label for="service_time" class="form-label fw-semibold">
                        Preferred Timeslot <span class="text-danger">*</span>
                    </label>

                    <select name="service_time" id="service_time" class="form-select" required>
                        <option value="">Select a timeslot</option>

                        <?php foreach ($timeSlots as $value => $label): ?>
                            <option value="<?php echo htmlspecialchars($value); ?>"
                                <?php echo ($formServiceTime === $value) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- ADDITIONAL NOTES -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Additional Notes
                    </label>

                    <textarea name="additional_notes"
                              class="form-control"
                              rows="5"
                              placeholder="Enter any additional requests..."><?php echo htmlspecialchars($formAdditionalNotes); ?></textarea>
                </div>

                <!-- SELECTED SERVICE SUMMARY -->
                <?php if ($selectedService): ?>

                    <div class="w-100 mt-3">
                        <div class="card p-3 w-100">

                            <h6 class="fw-bold mb-2">Selected Service</h6>

                            <div class="d-flex justify-content-between align-items-center">

                                <span class="text-muted">
                                    <?php echo htmlspecialchars($selectedServiceName); ?>
                                </span>

                                <h5 class="text-primary fw-bold mb-0">
                                    RM <?php echo number_format((float) $selectedService['SERVICE_PRICE'], 2); ?>
                                </h5>

                            </div>

                        </div>
                    </div>

                <?php endif; ?>

            </div>

        </div>

        <!-- FORM BUTTONS -->
        <div class="d-flex flex-wrap gap-2 mt-4">

            <a href="index.php?page=services"
               class="btn btn-outline-secondary px-4">
                Back
            </a>

            <button type="submit"
                    name="action"
                    value="add_to_cart"
                    class="btn btn-primary px-4">
                Add to Cart
            </button>

            <button type="submit"
                    name="action"
                    value="checkout_now"
                    class="btn btn-primary px-4">
                Checkout Now
            </button>

        </div>

    </form>

    <!-- WHATSAPP CONTACT BUTTON -->
    <div class="d-flex justify-content-end mt-4">
        <a href="<?php echo htmlspecialchars($whatsappLink); ?>"
           class="whatsapp-float"
           target="_blank"
           rel="noopener noreferrer"
           title="Chat with Admin on WhatsApp">

            <img src="assets/images/whatsapp.png"
                 alt="Chat with Admin on WhatsApp">

        </a>
    </div>

</div>

<!-- ADD TO CART SUCCESS POPUP -->
<!-- Bootstrap 5 confirmation modal popup -->
<?php if ($successMessage !== ''): ?>

    <div class="modal fade" id="addToCartModal" tabindex="-1"
         aria-labelledby="addToCartModalLabel" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-body text-center p-4">

                    <div class="mb-3">
                        <i class="bi bi-check-circle-fill text-success"
                           style="font-size: 3rem;"></i>
                    </div>

                    <h5 class="fw-bold" id="addToCartModalLabel">
                        Successfully Saved!
                    </h5>

                    <p class="text-muted mb-4">
                        <?php echo htmlspecialchars($successMessage); ?>
                    </p>

                    <div class="d-flex justify-content-center gap-2">

                        <!-- Direct to service page-->
                        <a href="index.php?page=services"
                           class="btn btn-outline-secondary">
                            Back
                        </a>

                        <!-- Direct to cart page-->
                        <a href="index.php?page=cart"
                           class="btn btn-primary">
                            View Cart
                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Javascript-->
    <!-- Automatically open the Add to Cart success modal once the HTML DOM finishes loading -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalElement = document.getElementById('addToCartModal');

            if (modalElement && typeof bootstrap !== 'undefined') {
                const addToCartModal = new bootstrap.Modal(modalElement);
                addToCartModal.show();
            }
        });
    </script>

<?php endif; ?>
