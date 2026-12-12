<!--
AJAX Cart Actions
AJAX allows JavaScript to communicate with the PHP backend without refreshing the entire webpage

1. cart.php - Displays cart items and quantity buttons
2. JavaScript Fetch API (AJAX) - Sends action and SERVICE_ID
3. cart_action.php - Processes the request and updates the database/session
4. JSON response - Returns updated booking information in JSON format
5. JavaScript updates cart.php - Changes quantity, booking rows and selected total without refreshing
-->


<?php

//cart_action php handles the backend quantity operations and returns updated data

// Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Return JSON response
// Response returned by the PHP file is in JSON format, not HTML.
header('Content-Type: application/json; charset=utf-8');

// Database Connection
require_once __DIR__ . '/../includes/db_connect.php';

// Customer IDs are strings, including generated IDs such as C123ABC.
$isMember = isset($_SESSION['user_id']) &&
    ($_SESSION['role'] ?? '') === 'member';

$customerId = $isMember ? (string) $_SESSION['user_id'] : null;

// Public user cart
if (!isset($_SESSION['booking_cart'])) {
    $_SESSION['booking_cart'] = [];
}

// Return JSON response and stop execution
function sendCartResponse(bool $success, string $message, array $items = []): void
{
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'items' => $items,
        'quantity' => count($items)
    ]);

    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendCartResponse(false, 'Invalid request method.');
}

// Retrieve JSON request data
$requestData = json_decode(file_get_contents('php://input'), true);

if (!is_array($requestData)) {
    sendCartResponse(false, 'Invalid request data.');
}

// Retrieve action and service ID
$action = $requestData['action'] ?? '';
$serviceId = isset($requestData['service_id'])
    ? (int) $requestData['service_id']
    : 0;

// Validate action and service ID
if (!in_array($action, ['plus', 'minus'], true) || $serviceId <= 0) {
    sendCartResponse(false, 'Invalid cart action.');
}

// Prepare updated booking records
$updatedItems = [];

// MEMBER CART ACTIONS
if ($isMember) {

    // Retrieve all bookings for the same service
    $groupStmt = $conn->prepare("
        SELECT
            ITEM_ID,
            SERVICE_ID,
            TEMP_SERVICE_DATE,
            TEMP_SERVICE_TIME,
            TEMP_SERVICE_ADDRESS,
            TEMP_ADDITIONAL_NOTES
        FROM member_cart
        WHERE CUSTOMER_ID = ? AND SERVICE_ID = ?
        ORDER BY TEMP_SERVICE_DATE DESC, ITEM_ID DESC
    ");

    if (!$groupStmt) {
        sendCartResponse(false, 'Unable to retrieve your cart.');
    }

    $groupStmt->bind_param("si", $customerId, $serviceId);
    $groupStmt->execute();

    $groupResult = $groupStmt->get_result();
    $groupBookings = [];

    while ($row = $groupResult->fetch_assoc()) {
        $groupBookings[] = $row;
    }

    $groupStmt->close();

    $qty = count($groupBookings);

    // Increase Quantity
    if ($action === 'plus') {

        // Maximum quantity is 10
        if ($qty >= 10) {
            sendCartResponse(false, 'The maximum quantity is 10.');
        }

        if (empty($groupBookings)) {
            sendCartResponse(false, 'This service is no longer in your cart.');
        }

        // Use the latest booking as the reference
        $latestBooking = $groupBookings[0];

        // Validate the latest booking date
        if (empty($latestBooking['TEMP_SERVICE_DATE'])) {
            sendCartResponse(false, 'The booking date is invalid.');
        }

        try {

            // Set the new service date to seven days after the latest booking
            $newServiceDate = new DateTime($latestBooking['TEMP_SERVICE_DATE']);
            $newServiceDate->modify('+7 days');
            $newServiceDate = $newServiceDate->format('Y-m-d');

        } catch (Exception $e) {
            sendCartResponse(false, 'Unable to calculate the next booking date.');
        }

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

        if (!$insertStmt) {
            sendCartResponse(false, 'Unable to add another booking.');
        }

        $newServiceTime = $latestBooking['TEMP_SERVICE_TIME'];
        $newServiceAddress = $latestBooking['TEMP_SERVICE_ADDRESS'];
        $newAdditionalNotes = $latestBooking['TEMP_ADDITIONAL_NOTES'];

        $insertStmt->bind_param(
            "sissss",
            $customerId,
            $serviceId,
            $newServiceDate,
            $newServiceTime,
            $newServiceAddress,
            $newAdditionalNotes
        );

        if (!$insertStmt->execute()) {
            $insertStmt->close();
            sendCartResponse(false, 'Unable to add another booking.');
        }

        $insertStmt->close();

    } else {

        // Decrease Quantity
        // Minimum quantity is 1
        if ($qty <= 1) {
            sendCartResponse(false, 'At least one booking must remain.');
        }

        // Remove the latest booking record
        $latestBookingId = (int) $groupBookings[0]['ITEM_ID'];

        $deleteStmt = $conn->prepare("
            DELETE FROM member_cart
            WHERE ITEM_ID = ? AND CUSTOMER_ID = ? AND SERVICE_ID = ?
        ");

        if (!$deleteStmt) {
            sendCartResponse(false, 'Unable to remove the booking.');
        }

        $deleteStmt->bind_param(
            "isi",
            $latestBookingId,
            $customerId,
            $serviceId
        );

        if (!$deleteStmt->execute() || $deleteStmt->affected_rows !== 1) {
            $deleteStmt->close();
            sendCartResponse(false, 'Unable to remove the booking.');
        }

        $deleteStmt->close();

        // Remove saved quantity
        unset($_SESSION['cart_quantities'][$latestBookingId]);
    }

    // Retrieve the updated member cart records
    $updatedStmt = $conn->prepare("
        SELECT
            mc.ITEM_ID,
            mc.SERVICE_ID,
            mc.TEMP_SERVICE_DATE,
            mc.TEMP_SERVICE_TIME,
            mc.TEMP_SERVICE_ADDRESS,
            mc.TEMP_ADDITIONAL_NOTES,
            cs.SERVICE_PRICE
        FROM member_cart mc
        INNER JOIN cleaning_service cs
            ON mc.SERVICE_ID = cs.SERVICE_ID
        WHERE mc.CUSTOMER_ID = ? AND mc.SERVICE_ID = ?
        ORDER BY mc.TEMP_SERVICE_DATE ASC, mc.ITEM_ID ASC
    ");

    if (!$updatedStmt) {
        sendCartResponse(false, 'Unable to refresh your cart.');
    }

    $updatedStmt->bind_param("si", $customerId, $serviceId);
    $updatedStmt->execute();

    $updatedResult = $updatedStmt->get_result();

    while ($row = $updatedResult->fetch_assoc()) {

        $updatedItems[] = [
            'cart_key' => (string) $row['ITEM_ID'],
            'item_id' => (int) $row['ITEM_ID'],
            'service_id' => (int) $row['SERVICE_ID'],
            'service_date' => $row['TEMP_SERVICE_DATE'],
            'service_time' => $row['TEMP_SERVICE_TIME'],
            'service_address' => $row['TEMP_SERVICE_ADDRESS'],
            'additional_notes' => $row['TEMP_ADDITIONAL_NOTES'],
            'price' => (float) $row['SERVICE_PRICE']
        ];
    }

    $updatedStmt->close();

} else {

    // PUBLIC USER CART ACTIONS

    // Retrieve all public user bookings with the same SERVICE_ID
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
    if ($action === 'plus') {

        // Maximum quantity is 10
        if ($qty >= 10) {
            sendCartResponse(false, 'The maximum quantity is 10.');
        }

        if (empty($groupBookings)) {
            sendCartResponse(false, 'This service is no longer in your cart.');
        }

        // Use the latest booking as the reference
        $latestBooking = $groupBookings[0]['booking'];

        // Validate the latest booking date
        if (empty($latestBooking['service_date'])) {
            sendCartResponse(false, 'The booking date is invalid.');
        }

        try {

            // Set the new service date to seven days after the latest booking
            $newServiceDate = new DateTime($latestBooking['service_date']);
            $newServiceDate->modify('+7 days');

            // Copy the existing booking information
            $newBooking = $latestBooking;
            $newBooking['service_date'] = $newServiceDate->format('Y-m-d');

        } catch (Exception $e) {
            sendCartResponse(false, 'Unable to calculate the next booking date.');
        }

        // Add another actual booking into the guest session cart
        $nextIndex = empty($_SESSION['booking_cart'])
            ? 0
            : max(array_keys($_SESSION['booking_cart'])) + 1;

        $_SESSION['booking_cart'][$nextIndex] = $newBooking;

    } else {

        // Decrease Quantity
        // Minimum quantity is 1
        if ($qty <= 1) {
            sendCartResponse(false, 'At least one booking must remain.');
        }

        // Remove the latest booking record
        $latestIndex = $groupBookings[0]['index'];

        unset($_SESSION['booking_cart'][$latestIndex]);

        // Remove saved quantity
        unset($_SESSION['cart_quantities']['guest_' . $latestIndex]);
    }

    // Retrieve service information
    $serviceStmt = $conn->prepare("
        SELECT SERVICE_PRICE
        FROM cleaning_service
        WHERE SERVICE_ID = ?
    ");

    if (!$serviceStmt) {
        sendCartResponse(false, 'Unable to retrieve service information.');
    }

    $serviceStmt->bind_param("i", $serviceId);
    $serviceStmt->execute();

    $service = $serviceStmt->get_result()->fetch_assoc();
    $serviceStmt->close();

    if (!$service) {
        sendCartResponse(false, 'Service information could not be found.');
    }

    // Retrieve updated guest bookings
    foreach ($_SESSION['booking_cart'] as $index => $bookingData) {

        if ((int) ($bookingData['service_id'] ?? 0) !== $serviceId) {
            continue;
        }

        $updatedItems[] = [
            'cart_key' => 'guest_' . $index,
            'item_id' => null,
            'service_id' => $serviceId,
            'service_date' => $bookingData['service_date'] ?? '',
            'service_time' => $bookingData['service_time'] ?? '',
            'service_address' => $bookingData['service_address'] ?? '',
            'additional_notes' => $bookingData['additional_notes'] ?? '',
            'price' => (float) $service['SERVICE_PRICE']
        ];
    }

    // Sort guest bookings by date, earliest first
    usort($updatedItems, function ($a, $b) {
        $dateComparison = strcmp(
            $a['service_date'],
            $b['service_date']
        );

        if ($dateComparison === 0) {
            return strcmp($a['cart_key'], $b['cart_key']);
        }

        return $dateComparison;
    });
}

// Return updated cart information
sendCartResponse(
    true,
    'Cart updated successfully.',
    $updatedItems
);
