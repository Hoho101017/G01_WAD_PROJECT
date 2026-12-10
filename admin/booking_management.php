<?php

// Start an admin session before checking access.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../includes/db_connect.php';

// Load bookings with the customer and service names for the management table.
$sql = "
    SELECT
        b.BOOKING_ID,
        rm.CUSTOMER_NAME,
        cs.SERVICE_TYPE,
        b.BOOKING_DATE,
        b.SERVICE_DATE,
        b.SERVICE_TIME,
        b.SERVICE_ADDRESS,
        b.ADDITIONAL_NOTES,
        assigned_workers.ASSIGNED_WORKERS
    FROM booking AS b
    LEFT JOIN registered_member AS rm
        ON b.CUSTOMER_ID = rm.CUSTOMER_ID
    LEFT JOIN cleaning_service AS cs
        ON b.SERVICE_ID = cs.SERVICE_ID
    LEFT JOIN (
        SELECT
            a.BOOKING_ID,
            GROUP_CONCAT(w.WORKER_NAME ORDER BY w.WORKER_NAME SEPARATOR ', ')
                AS ASSIGNED_WORKERS
        FROM assignment AS a
        LEFT JOIN worker AS w
            ON a.WORKER_ID = w.WORKER_ID
        GROUP BY a.BOOKING_ID
    ) AS assigned_workers
        ON b.BOOKING_ID = assigned_workers.BOOKING_ID
    ORDER BY b.BOOKING_DATE DESC, b.BOOKING_ID DESC
";

$bookingResult = $conn->query($sql);
if (!$bookingResult) {
    error_log('Booking management query failed: ' . $conn->error);
    die('Unable to load bookings right now.');
}

$serviceNames = [
    'R' => 'Regular Cleaning',
    'D' => 'Deep Cleaning',
    'M' => 'Move-in/Move-out Cleaning'
];

$escapeHtml = static function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

?>

<!-- Page heading -->
<div class="center-justification">
    <h2 class="fw-bold">Booking Management</h2>
    <p class="text-muted">
        View and manage customer bookings.
    </p>
</div>

<!-- Bookings table and placeholder actions -->
<div class="table-responsive">
    <table class="table table-bordered align-middle service-management-table">
        <thead class="table-light">
            <tr class="text-center">
                <th scope="col">Booking ID</th>
                <th scope="col">Customer</th>
                <th scope="col">Service</th>
                <th scope="col">Booked On</th>
                <th scope="col">Service Date</th>
                <th scope="col">Service Time</th>
                <th scope="col">Address</th>
                <th scope="col">Additional Notes</th>
                <th scope="col">Assigned Worker</th>
                <th scope="col">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($bookingResult->num_rows === 0): ?>
                <tr>
                    <td colspan="10" class="text-center">No bookings found.</td>
                </tr>
            <?php else: ?>
                <?php while ($booking = $bookingResult->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center">
                            <?php echo $escapeHtml($booking['BOOKING_ID']); ?>
                        </td>
                        <td>
                            <?php echo $escapeHtml($booking['CUSTOMER_NAME'] ?? ''); ?>
                        </td>
                        <td>
                            <?php
                            $serviceType = $booking['SERVICE_TYPE'] ?? '';
                            echo $escapeHtml($serviceNames[$serviceType] ?? $serviceType);
                            ?>
                        </td>
                        <td class="text-center">
                            <?php echo $escapeHtml($booking['BOOKING_DATE'] ?? ''); ?>
                        </td>
                        <td class="text-center">
                            <?php echo $escapeHtml($booking['SERVICE_DATE'] ?? ''); ?>
                        </td>
                        <td class="text-center">
                            <?php echo $escapeHtml($booking['SERVICE_TIME'] ?? ''); ?>
                        </td>
                        <td><?php echo $escapeHtml($booking['SERVICE_ADDRESS'] ?? ''); ?></td>
                        <td><?php echo $escapeHtml($booking['ADDITIONAL_NOTES'] ?? ''); ?></td>
                        <td>
                            <?php echo $escapeHtml($booking['ASSIGNED_WORKERS'] ?? 'Unassigned'); ?>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                <button type="button" class="btn-secondary-rounded">
                                    Edit
                                </button>
                                <button type="button" class="btn-secondary-rounded">
                                    Cancel
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php $bookingResult->free(); ?>

<!-- Floating button placeholder for adding a booking -->
<button
    type="button"
    class="floating-btn"
    aria-label="Add a booking">
    <img src="assets/images/add-icon.png" alt="">
</button>
