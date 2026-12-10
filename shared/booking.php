
<?php

//UI-04

// Database Connection
require_once __DIR__ . '/../includes/db_connect.php';
// Retrieve logged-in member information
$member = null;

if (
    isset($_SESSION['user_id']) &&
    ($_SESSION['role'] ?? '') === 'member'
) {

    $customerId = $_SESSION['user_id'];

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

    $stmt->bind_param("s", $customerId);
    $stmt->execute();

    $result = $stmt->get_result();
    $member = $result->fetch_assoc();

    $stmt->close();
}

// Get selected service ID from the previous page
$selectedServiceId = isset($_GET['service_id'])
    ? (int) $_GET['service_id']
    : (int) ($_POST['service_id'] ?? 0);

// Service Type Information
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

$services = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $services[$row['SERVICE_ID']] = $row;
    }
}


// Available Timeslots
$timeSlots = [
    '0800-1200' => '08:00 AM - 12:00 PM',
    '1300-1700' => '01:00 PM - 05:00 PM'
];

// Selected Service
$selectedService = $services[$selectedServiceId] ?? null;

// Form Messages
$errorMessage = '';
$successMessage = '';

// Admin WhatsApp Number
$adminWhatsApp = '60105553136';

// Process Booking Form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve Form Data
    $customerName = trim($_POST['customer_name'] ?? '');
    $customerPhone = trim($_POST['customer_phone'] ?? '');
    $customerEmail = trim($_POST['customer_email'] ?? '');
    $serviceAddress = trim($_POST['service_address'] ?? '');
    $serviceDate = $_POST['service_date'] ?? '';
    $serviceTime = $_POST['service_time'] ?? '';
    $additionalNotes = trim($_POST['additional_notes'] ?? '');
    $action = $_POST['action'] ?? '';

    // Validate Selected Service
    if (!$selectedService) {
        $errorMessage = 'Please select a valid housekeeping service.';
    }

    // Validate Required Fields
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

    // Validate Email
    elseif (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    }

    // Validate Date
    elseif ($serviceDate < date('Y-m-d')) {
        $errorMessage = 'Please select a valid service date.';
    }

    // Validate Timeslot
    elseif (!array_key_exists($serviceTime, $timeSlots)) {
        $errorMessage = 'Please select a valid timeslot.';
    }

    // Validate Form Action
    elseif (!in_array($action, ['add_to_cart', 'checkout_now'])) {
        $errorMessage = 'Invalid booking request.';
    }

    else {

        // Prepare Temporary Booking Information
        $bookingData = [
            'service_id' => $selectedService['SERVICE_ID'],
            'service_name' => $serviceTypes[$selectedService['SERVICE_TYPE']]
                ?? ($selectedService['SERVICE_TYPE'] ?: 'Housekeeping Service'),
            'service_price' => $selectedService['SERVICE_PRICE'],
            'customer_name' => $customerName,
            'customer_phone' => $customerPhone,
            'customer_email' => $customerEmail,
            'service_address' => $serviceAddress,
            'booking_date' => date('Y-m-d'),
            'service_date' => $serviceDate,
            'service_time' => $serviceTime,
            'additional_notes' => $additionalNotes
        ];

        // Add Booking to Cart
        if ($action === 'add_to_cart') {

            // Check whether the customer is logged in as a member
            if (
                 isset($_SESSION['user_id']) &&
                ($_SESSION['role'] ?? '') == 'member'
            ) {
                // Retrieve customer and service IDs
                $customerId = (int) $_SESSION['user_id'];
                $serviceId = (int) $selectedService['SERVICE_ID'];

                // Insert selected service into member_cart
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

                if ($stmt) {

                    $stmt->bind_param(
                        "iissss",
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

            else{

                 $_SESSION['booking_cart'][] = $bookingData;

                $successMessage = 'Your booking has been successfully added to the cart!';
            }
        }

        // Proceed to Payment
        elseif ($action === 'checkout_now') {

            $_SESSION['pending_booking'] = $bookingData;

            // Check Registered Member Login
            if (
                isset($_SESSION['user_id']) &&
                ($_SESSION['role'] ?? '') === 'member'
            ) {
                header('Location: index.php?page=checkout');
                exit();
            } else {
                header('Location: index.php?page=login');
                exit();
            }
        }
    }
}

// Display Selected Service Information
$selectedServiceName = $selectedService
    ? ($serviceTypes[$selectedService['SERVICE_TYPE']]
        ?? ($selectedService['SERVICE_TYPE'] ?: 'Housekeeping Service'))
    : '';

// Prepare WhatsApp Chat Link
$whatsappMessage = urlencode(
    'Hello, I would like to enquire about your housekeeping services.'
);

$whatsappLink = 'https://wa.me/' . $adminWhatsApp . '?text=' . $whatsappMessage;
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
    <form method="POST" action="index.php?page=booking">

        <div class="row g-4">

            <!-- LEFT COLUMN -->
            <div class="col-md-6">

                <!-- CUSTOMER NAME -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Full Name *</label>
                    <input type="text"
                           name="customer_name"
                           class="form-control"
                           value="<?php echo htmlspecialchars($_POST['customer_name'] ?? $member['CUSTOMER_NAME'] ?? ''); ?>"
                           placeholder="e.g. John Doe"
                           required>
                </div>

                <!-- CUSTOMER PHONE -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Phone Number *</label>
                    <input type="tel"
                           name="customer_phone"
                           class="form-control"
                           value="<?php echo htmlspecialchars($_POST['customer_phone'] ?? $member['CUSTOMER_PHONE'] ?? ''); ?>"
                           placeholder="e.g. 0123456789"
                           required>
                </div>

                <!-- CUSTOMER EMAIL -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email *</label>
                    <input type="email"
                           name="customer_email"
                           class="form-control"
                           placeholder="e.g. john@example.com"
                           value="<?php echo htmlspecialchars($_POST['customer_email'] ?? $member['CUSTOMER_EMAIL'] ?? ''); ?>"
                           required>
                </div>

                <!-- SERVICE ADDRESS -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Address *</label>
                    <textarea name="service_address"
                              class="form-control"
                              rows="3"
                              placeholder="e.g. No. 123, Jalan ABC, 12345, Kuching, Sarawak"
                              required><?php echo htmlspecialchars($_POST['service_address'] ?? $member['CUSTOMER_ADDRESS'] ?? ''); ?></textarea>
                </div>

                <!-- SERVICE TYPE -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Service Type *</label>
                    <input type="text"
                           class="form-control"
                           value="<?php echo htmlspecialchars($selectedServiceName); ?>"
                           readonly>

                    <input type="hidden"
                           name="service_id"
                           value="<?php echo htmlspecialchars((string) $selectedServiceId); ?>">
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
                           value="<?php echo htmlspecialchars($_POST['service_date'] ?? ''); ?>"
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
                                <?php echo (($_POST['service_time'] ?? '') === $value) ? 'selected' : ''; ?>>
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
                              placeholder="Enter any additional requests..."><?php echo htmlspecialchars($_POST['additional_notes'] ?? ''); ?></textarea>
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
                        Successfully Added!
                    </h5>

                    <p class="text-muted mb-4">
                        <?php echo htmlspecialchars($successMessage); ?>
                    </p>

                    <div class="d-flex justify-content-center gap-2">

                        <a href="index.php?page=services"
                           class="btn btn-outline-secondary">
                            Back
                        </a>

                        <a href="index.php?page=cart"
                           class="btn btn-primary">
                            View Cart
                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const addToCartModal = new bootstrap.Modal(
                document.getElementById('addToCartModal')
            );

            addToCartModal.show();
        });
    </script>

<?php endif; ?>
