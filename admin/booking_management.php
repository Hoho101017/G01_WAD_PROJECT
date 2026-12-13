<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

$isDirectRequest = isset($_SERVER['SCRIPT_FILENAME'])
    && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__);

if (
    $isDirectRequest
    && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
) {
    header('Location: ../index.php?page=booking_management');
    exit;
}

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/mailer.php';

$dashboardRoute= 'dashboard';

// Until hosting supports scheduled status updates, use each service slot's end time for action eligibility.
$serviceSlotEndTimes = [
    '0800-1200' => '12:00:00',
    '1300-1700' => '17:00:00'
];
$bookingTimeZone = new DateTimeZone('Asia/Kuala_Lumpur');
$bookingRequestTime = new DateTimeImmutable('now', $bookingTimeZone);

// Temporary page-load fallback; replace with a scheduled task once the hosting plan is decided.
$localNow = $bookingRequestTime->format('Y-m-d H:i:s');
$completeBookings = $conn->prepare(
    "UPDATE booking
     SET BOOKING_STATUS = 'completed'
     WHERE BOOKING_STATUS = 'confirmed'
       AND SERVICE_DATE IS NOT NULL
       AND SERVICE_TIME IS NOT NULL
       AND TIMESTAMP(
           SERVICE_DATE,
           CASE SERVICE_TIME
               WHEN '0800-1200' THEN '12:00:00'
               WHEN '1300-1700' THEN '17:00:00'
           END
       ) < ?"
);
if (!$completeBookings) {
    error_log('Booking status refresh prepare failed: ' . $conn->error);
    http_response_code(500);
    exit('Unable to refresh booking statuses right now.');
}
$completeBookings->bind_param('s', $localNow);
if (!$completeBookings->execute()) {
    error_log('Booking status refresh failed: ' . $completeBookings->error);
    $completeBookings->close();
    http_response_code(500);
    exit('Unable to refresh booking statuses right now.');
}
$completeBookings->close();

$serviceSlotHasPassed = static function ($serviceDate, $serviceTime) use (
    $serviceSlotEndTimes,
    $bookingTimeZone,
    $bookingRequestTime
): bool {
    if (
        !is_string($serviceDate)
        || $serviceDate === ''
        || !is_string($serviceTime)
        || !isset($serviceSlotEndTimes[$serviceTime])
    ) {
        return true;
    }

    $serviceEndText = $serviceDate . ' ' . $serviceSlotEndTimes[$serviceTime];
    $serviceEnd = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        $serviceEndText,
        $bookingTimeZone
    );
    $dateErrors = DateTimeImmutable::getLastErrors();

    return $serviceEnd === false
        || $serviceEnd->format('Y-m-d H:i:s') !== $serviceEndText
        || ($dateErrors !== false && (
            $dateErrors['warning_count'] > 0
            || $dateErrors['error_count'] > 0
        ))
        || $serviceEnd < $bookingRequestTime;
};

if (empty($_SESSION['booking_management_csrf'])) {
    $_SESSION['booking_management_csrf'] = bin2hex(random_bytes(32));
}

$redirectWithMessage = static function ($message, $type = 'danger') {
    $_SESSION['booking_management_flash'] = [
        'message' => $message,
        'type' => $type
    ];
    header('Location: ../index.php?page=booking_management');
    exit;
};

if (
    $isDirectRequest
    && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
) {
    $submittedToken = (string)($_POST['csrf_token'] ?? '');
    if (
        empty($_SESSION['booking_management_csrf'])
        || !hash_equals($_SESSION['booking_management_csrf'], $submittedToken)
    ) {
        $redirectWithMessage('The request could not be verified. Please try again.');
    }

    $action = (string)($_POST['action'] ?? '');
    $bookingId = filter_var(
        $_POST['booking_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $transactionStarted = false;

    $validDate = static function ($value) {
        if (!is_string($value) || $value === '') {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $dateErrors = DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($dateErrors === false || (
                $dateErrors['warning_count'] === 0
                && $dateErrors['error_count'] === 0
            ))
            && $date->format('Y-m-d') === $value;
    };

    $allowedExistsLookups = [
        'registered_member' => ['CUSTOMER_ID'],
        'cleaning_service' => ['SERVICE_ID'],
        'worker' => ['WORKER_ID']
    ];

    $recordExists = static function ($table, $column, $value) use (
        $conn,
        $allowedExistsLookups
    ) {
        if (
            !isset($allowedExistsLookups[$table])
            || !in_array($column, $allowedExistsLookups[$table], true)
        ) {
            throw new LogicException('Invalid booking lookup.');
        }

        $statement = $conn->prepare(
            "SELECT 1 FROM `{$table}` WHERE `{$column}` = ? LIMIT 1"
        );
        $statement->bind_param('s', $value);
        $statement->execute();
        $statement->store_result();
        $exists = $statement->num_rows > 0;
        $statement->close();

        return $exists;
    };

    $submittedWorkerIds = static function () use ($recordExists, $redirectWithMessage) {
        if (array_key_exists('worker_ids', $_POST)) {
            if (!is_array($_POST['worker_ids'])) {
                $redirectWithMessage('Select valid workers.');
            }

            $workerIds = [];
            foreach ($_POST['worker_ids'] as $workerId) {
                if (!is_string($workerId) && !is_int($workerId)) {
                    $redirectWithMessage('Select valid workers.');
                }

                $workerId = trim((string)$workerId);
                if ($workerId === '') {
                    $redirectWithMessage('Select valid workers.');
                }
                $workerIds[] = $workerId;
            }
        } else {
            $workerId = $_POST['worker_id'] ?? '';
            if (!is_string($workerId) && !is_int($workerId)) {
                $redirectWithMessage('Select a valid worker.');
            }

            $workerId = trim((string)$workerId);
            $workerIds = $workerId === '' ? [] : [$workerId];
        }

        if (count($workerIds) !== count(array_unique($workerIds, SORT_STRING))) {
            $redirectWithMessage('Select each worker only once.');
        }
        foreach ($workerIds as $workerId) {
            if (!$recordExists('worker', 'WORKER_ID', $workerId)) {
                $redirectWithMessage('Select valid workers.');
            }
        }

        return $workerIds;
    };

    try {
        if ($action === 'add') {
            $customerId = trim((string)($_POST['customer_id'] ?? ''));
            $serviceId = filter_var(
                $_POST['service_id'] ?? null,
                FILTER_VALIDATE_INT
            );
            $serviceDate = (string)($_POST['service_date'] ?? '');
            $serviceTime = (string)($_POST['service_time'] ?? '');
            $serviceAddress = trim((string)($_POST['service_address'] ?? ''));
            $additionalNotes = trim((string)($_POST['additional_notes'] ?? ''));
            $workerIds = $submittedWorkerIds();

            if ($customerId === null || !$recordExists('registered_member', 'CUSTOMER_ID', $customerId)) {
                $redirectWithMessage('Select a valid customer.');
            }
            if (
                $serviceId === false
                || $serviceId < 1
                || !$recordExists('cleaning_service', 'SERVICE_ID', $serviceId)
            ) {
                $redirectWithMessage('Select a valid service.');
            }
            $serviceTypeStatement = $conn->prepare(
                'SELECT SERVICE_TYPE FROM cleaning_service WHERE SERVICE_ID = ?'
            );
            $serviceTypeStatement->bind_param('i', $serviceId);
            $serviceTypeStatement->execute();
            $bookingServiceType = null;
            $serviceTypeStatement->bind_result($bookingServiceType);
            $serviceExists = $serviceTypeStatement->fetch();
            $serviceTypeStatement->close();
            if (!$serviceExists) {
                $redirectWithMessage('Select a valid service.');
            }
            $requiredWorkerCount = $bookingServiceType === 'M' ? 3 : 1;
            if (count($workerIds) !== $requiredWorkerCount) {
                $redirectWithMessage(
                    $bookingServiceType === 'M'
                        ? 'Move-in/Move-out Cleaning requires 3 workers.'
                        : 'Select a worker for this job.'
                );
            }
            if (!$validDate($serviceDate) || $serviceDate < date('Y-m-d')) {
                $redirectWithMessage('Select a valid service date that is today or later.');
            }
            if (!in_array($serviceTime, ['0800-1200', '1300-1700'], true)) {
                $redirectWithMessage('Select a valid service time.');
            }
            if (
                $serviceAddress === ''
                || (function_exists('mb_strlen')
                    ? mb_strlen($serviceAddress, 'UTF-8')
                    : strlen($serviceAddress)) > 100
            ) {
                $redirectWithMessage('Enter an address of 1 to 100 characters.');
            }
            if (
                (function_exists('mb_strlen')
                    ? mb_strlen($additionalNotes, 'UTF-8')
                    : strlen($additionalNotes)) > 200
            ) {
                $redirectWithMessage('Additional notes must be 200 characters or fewer.');
            }
            $conn->begin_transaction();
            $transactionStarted = true;

            $nextIdResult = $conn->query(
                'SELECT COALESCE(MAX(BOOKING_ID), 0) + 1 AS next_id
                 FROM booking
                 FOR UPDATE'
            );
            $nextBookingId = (int)$nextIdResult->fetch_assoc()['next_id'];
            $nextIdResult->free();
            if ($nextBookingId < 1 || $nextBookingId > 2147483647) {
                throw new RuntimeException('No booking IDs are available.');
            }

            $bookingDate = date('Y-m-d');
            $insertBooking = $conn->prepare(
                'INSERT INTO booking
                    (BOOKING_ID, CUSTOMER_ID, SERVICE_ID, BOOKING_DATE, SERVICE_DATE,
                     SERVICE_TIME, SERVICE_ADDRESS, ADDITIONAL_NOTES)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insertBooking->bind_param(
                'isisssss',
                $nextBookingId,
                $customerId,
                $serviceId,
                $bookingDate,
                $serviceDate,
                $serviceTime,
                $serviceAddress,
                $additionalNotes
            );
            $insertBooking->execute();
            $insertBooking->close();

            $insertAssignment = $conn->prepare(
                'INSERT INTO assignment (BOOKING_ID, WORKER_ID, ASSIGNMENT_WAGE)
                 VALUES (?, ?, NULL)'
            );
            foreach ($workerIds as $workerId) {
                $insertAssignment->bind_param('is', $nextBookingId, $workerId);
                $insertAssignment->execute();
            }
            $insertAssignment->close();

            $conn->commit();
            $transactionStarted = false;
            $redirectWithMessage(
                'Booking added and worker assigned successfully.',
                'success'
            );
        }

        if ($action === 'edit') {
            if ($bookingId === false || $bookingId < 1) {
                $redirectWithMessage('Select a valid booking to edit.');
            }

            $serviceDate = (string)($_POST['service_date'] ?? '');
            $serviceTime = (string)($_POST['service_time'] ?? '');
            $serviceAddress = trim((string)($_POST['service_address'] ?? ''));
            $additionalNotes = trim((string)($_POST['additional_notes'] ?? ''));
            $workerIds = $submittedWorkerIds();

            if (!$validDate($serviceDate) || $serviceDate < date('Y-m-d')) {
                $redirectWithMessage('Select a valid service date that is today or later.');
            }
            if (!in_array($serviceTime, ['0800-1200', '1300-1700'], true)) {
                $redirectWithMessage('Select a valid service time.');
            }
            if (
                $serviceAddress === ''
                || (function_exists('mb_strlen')
                    ? mb_strlen($serviceAddress, 'UTF-8')
                    : strlen($serviceAddress)) > 100
            ) {
                $redirectWithMessage('Enter an address of 1 to 100 characters.');
            }
            if (
                (function_exists('mb_strlen')
                    ? mb_strlen($additionalNotes, 'UTF-8')
                    : strlen($additionalNotes)) > 200
            ) {
                $redirectWithMessage('Additional notes must be 200 characters or fewer.');
            }
            $conn->begin_transaction();
            $transactionStarted = true;

            $bookingCheck = $conn->prepare(
                'SELECT b.BOOKING_STATUS, b.SERVICE_DATE, b.SERVICE_TIME,
                        cs.SERVICE_TYPE
                 FROM booking AS b
                 INNER JOIN cleaning_service AS cs
                     ON cs.SERVICE_ID = b.SERVICE_ID
                 WHERE BOOKING_ID = ?
                 FOR UPDATE'
            );
            $bookingCheck->bind_param('i', $bookingId);
            $bookingCheck->execute();
            $existingBookingStatus = null;
            $existingServiceDate = null;
            $existingServiceTime = null;
            $existingServiceType = null;
            $bookingCheck->bind_result(
                $existingBookingStatus,
                $existingServiceDate,
                $existingServiceTime,
                $existingServiceType
            );
            $bookingExists = $bookingCheck->fetch();
            $bookingCheck->close();

            if (!$bookingExists) {
                $conn->rollback();
                $transactionStarted = false;
                $redirectWithMessage('That booking no longer exists.');
            }
            $requiredWorkerCount = $existingServiceType === 'M' ? 3 : null;
            if (
                ($requiredWorkerCount !== null && count($workerIds) !== $requiredWorkerCount)
                || ($requiredWorkerCount === null && count($workerIds) > 1)
            ) {
                $conn->rollback();
                $transactionStarted = false;
                $redirectWithMessage(
                    $requiredWorkerCount === 3
                        ? 'Move-in/Move-out Cleaning requires 3 workers.'
                        : 'Select a worker for this job.'
                );
            }
            if ($existingBookingStatus === 'cancelled') {
                $conn->rollback();
                $transactionStarted = false;
                $redirectWithMessage('Cancelled bookings cannot be edited.');
            }
            if ($serviceSlotHasPassed($existingServiceDate, $existingServiceTime)) {
                $conn->rollback();
                $transactionStarted = false;
                $redirectWithMessage('Bookings cannot be edited after their service slot has ended.');
            }

            $updateBooking = $conn->prepare(
                'UPDATE booking
                 SET SERVICE_DATE = ?, SERVICE_TIME = ?, SERVICE_ADDRESS = ?,
                     ADDITIONAL_NOTES = ?
                 WHERE BOOKING_ID = ?'
            );
            $updateBooking->bind_param(
                'ssssi',
                $serviceDate,
                $serviceTime,
                $serviceAddress,
                $additionalNotes,
                $bookingId
            );
            $updateBooking->execute();
            $updateBooking->close();

            $deleteAssignments = $conn->prepare(
                'DELETE FROM assignment WHERE BOOKING_ID = ?'
            );
            $deleteAssignments->bind_param('i', $bookingId);
            $deleteAssignments->execute();
            $deleteAssignments->close();

            if (!empty($workerIds)) {
                $insertAssignment = $conn->prepare(
                    'INSERT INTO assignment (BOOKING_ID, WORKER_ID, ASSIGNMENT_WAGE)
                     VALUES (?, ?, NULL)'
                );
                foreach ($workerIds as $workerId) {
                    $insertAssignment->bind_param('is', $bookingId, $workerId);
                    $insertAssignment->execute();
                }
                $insertAssignment->close();
            }

            $conn->commit();
            $transactionStarted = false;
            $redirectWithMessage('Booking updated successfully.', 'success');
        }

        if ($action === 'cancel') {
            if ($bookingId === false || $bookingId < 1) {
                $redirectWithMessage('Select a valid booking to cancel.');
            }

            $conn->begin_transaction();
            $transactionStarted = true;

            $bookingCheck = $conn->prepare(
                'SELECT b.BOOKING_STATUS, b.SERVICE_DATE, b.SERVICE_TIME,
                        b.SERVICE_ADDRESS, b.ADDITIONAL_NOTES,
                        cs.SERVICE_PRICE, cs.SERVICE_TYPE, p.PAYMENT_METHOD,
                        rm.CUSTOMER_NAME, rm.CUSTOMER_EMAIL
                 FROM booking AS b
                 INNER JOIN cleaning_service AS cs
                     ON cs.SERVICE_ID = b.SERVICE_ID
                 INNER JOIN payment AS p
                     ON p.PAYMENT_ID = b.PAYMENT_ID
                 LEFT JOIN registered_member AS rm
                     ON rm.CUSTOMER_ID = b.CUSTOMER_ID
                 WHERE b.BOOKING_ID = ?
                 FOR UPDATE'
            );
            $bookingCheck->bind_param('i', $bookingId);
            $bookingCheck->execute();
            $existingBookingStatus = null;
            $existingServiceDate = null;
            $existingServiceTime = null;
            $existingServiceAddress = null;
            $existingAdditionalNotes = null;
            $bookingPrice = null;
            $serviceType = null;
            $paymentMethod = null;
            $customerName = null;
            $customerEmail = null;
            $bookingCheck->bind_result(
                $existingBookingStatus,
                $existingServiceDate,
                $existingServiceTime,
                $existingServiceAddress,
                $existingAdditionalNotes,
                $bookingPrice,
                $serviceType,
                $paymentMethod,
                $customerName,
                $customerEmail
            );
            $bookingExists = $bookingCheck->fetch();
            $bookingCheck->close();

            if (!$bookingExists) {
                $conn->rollback();
                $transactionStarted = false;
                $redirectWithMessage('That booking no longer exists.');
            }
            if ($existingBookingStatus === 'cancelled') {
                $conn->rollback();
                $transactionStarted = false;
                $redirectWithMessage('This booking has already been cancelled.');
            }
            if ($serviceSlotHasPassed($existingServiceDate, $existingServiceTime)) {
                $conn->rollback();
                $transactionStarted = false;
                $redirectWithMessage('Bookings cannot be cancelled after their service slot has ended.');
            }

            if ($bookingPrice === null || !is_numeric($bookingPrice) || (float)$bookingPrice < 0) {
                $conn->rollback();
                $transactionStarted = false;
                $redirectWithMessage('The booking has no valid service price, so its refund could not be recorded.');
            }

            $refundCheck = $conn->prepare(
                'SELECT PAYMENT_ID
                 FROM payment
                 WHERE REFUND_BOOKING_ID = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $refundCheck->bind_param('i', $bookingId);
            $refundCheck->execute();
            $existingRefundPaymentId = null;
            $refundCheck->bind_result($existingRefundPaymentId);
            $hasExistingRefund = $refundCheck->fetch();
            $refundCheck->close();

            if ($hasExistingRefund) {
                $conn->rollback();
                $transactionStarted = false;
                $redirectWithMessage('A refund has already been recorded for this booking.');
            }

            $nextPaymentResult = $conn->query(
                'SELECT COALESCE(MAX(PAYMENT_ID), 0) + 1 AS next_id
                 FROM payment
                 FOR UPDATE'
            );
            $refundPaymentId = (int)$nextPaymentResult->fetch_assoc()['next_id'];
            $nextPaymentResult->free();

            $nextReceiptResult = $conn->query(
                'SELECT COALESCE(MAX(RECEIPT_ID), 0) + 1 AS next_id
                 FROM receipt
                 FOR UPDATE'
            );
            $refundReceiptId = (int)$nextReceiptResult->fetch_assoc()['next_id'];
            $nextReceiptResult->free();

            if (
                $refundPaymentId < 1
                || $refundPaymentId > 2147483647
                || $refundReceiptId < 1
                || $refundReceiptId > 2147483647
            ) {
                throw new RuntimeException('No payment or receipt IDs are available.');
            }

            $refundAmount = -(float)$bookingPrice;
            $paymentDateTime = date('Y-m-d H:i:s');
            $insertRefundPayment = $conn->prepare(
                'INSERT INTO payment
                    (PAYMENT_ID, REFUND_BOOKING_ID, PAYMENT_METHOD,
                     PAYMENT_AMOUNT, PAYMENT_DATETIME)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $insertRefundPayment->bind_param(
                'iisds',
                $refundPaymentId,
                $bookingId,
                $paymentMethod,
                $refundAmount,
                $paymentDateTime
            );
            $insertRefundPayment->execute();
            $insertRefundPayment->close();

            $companyName = 'Madam Housekeeping Company';
            $insertRefundReceipt = $conn->prepare(
                'INSERT INTO receipt (RECEIPT_ID, PAYMENT_ID, COMPANY_NAME)
                 VALUES (?, ?, ?)'
            );
            $insertRefundReceipt->bind_param(
                'iis',
                $refundReceiptId,
                $refundPaymentId,
                $companyName
            );
            $insertRefundReceipt->execute();
            $insertRefundReceipt->close();

            $deleteAssignments = $conn->prepare(
                'DELETE FROM assignment WHERE BOOKING_ID = ?'
            );
            $deleteAssignments->bind_param('i', $bookingId);
            $deleteAssignments->execute();
            $deleteAssignments->close();

            $cancelBooking = $conn->prepare(
                'UPDATE booking
                 SET BOOKING_STATUS = \'cancelled\'
                 WHERE BOOKING_ID = ? AND BOOKING_STATUS = ?'
            );
            $cancelBooking->bind_param('is', $bookingId, $existingBookingStatus);
            $cancelBooking->execute();
            if ($cancelBooking->affected_rows !== 1) {
                $cancelBooking->close();
                throw new RuntimeException('The booking status changed before cancellation completed.');
            }
            $cancelBooking->close();

            $conn->commit();
            $transactionStarted = false;

            $refundServiceNames = [
                'R' => 'Regular Cleaning',
                'D' => 'Deep Cleaning',
                'M' => 'Move-in/Move-out Cleaning'
            ];
            $refundTimeSlots = [
                '0800-1200' => '08:00 AM - 12:00 PM',
                '1300-1700' => '01:00 PM - 05:00 PM'
            ];
            try {
                $emailSent = mail_booking_receipt(
                    (string)$customerEmail,
                    (string)$customerName,
                    $refundPaymentId,
                    (string)$paymentMethod,
                    [[
                        'service_name' => $refundServiceNames[$serviceType] ?? 'Housekeeping Service',
                        'service_date' => $existingServiceDate,
                        'service_time' => $existingServiceTime,
                        'service_address' => $existingServiceAddress,
                        'additional_notes' => $existingAdditionalNotes
                    ]],
                    $refundAmount,
                    $refundTimeSlots,
                    $bookingId,
                    $refundReceiptId,
                    $paymentDateTime
                );
                if (!$emailSent) {
                    error_log('Refund receipt email failed for booking ID ' . $bookingId . '.');
                }
            } catch (Throwable $mailError) {
                error_log(
                    'Refund receipt email error for booking ID '
                    . $bookingId
                    . ': '
                    . $mailError->getMessage()
                );
            }

            $redirectWithMessage(
                'Booking cancelled and refund recorded successfully.',
                'success'
            );
        }

        $redirectWithMessage('Invalid booking action.');
    } catch (mysqli_sql_exception $exception) {
        if ($transactionStarted) {
            $conn->rollback();
        }

        error_log('Booking management action failed: ' . $exception->getMessage());
        $redirectWithMessage('The booking could not be saved. Please try again.');
    } catch (RuntimeException $exception) {
        if ($transactionStarted) {
            $conn->rollback();
        }

        error_log('Booking management action failed: ' . $exception->getMessage());
        $redirectWithMessage('The booking could not be saved. Please try again.');
    }
}

$flash = $_SESSION['booking_management_flash'] ?? null;
unset($_SESSION['booking_management_flash']);

$today = date('Y-m-d');
$escapeHtml = static function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

$bookingsQuery = "
    SELECT
        b.BOOKING_ID,
        b.CUSTOMER_ID,
        b.SERVICE_ID,
        b.BOOKING_STATUS,
        rm.CUSTOMER_NAME,
        cs.SERVICE_TYPE,
        b.BOOKING_DATE,
        b.SERVICE_DATE,
        b.SERVICE_TIME,
        b.SERVICE_ADDRESS,
        b.ADDITIONAL_NOTES,
        assigned_workers.ASSIGNED_WORKERS,
        assigned_workers.ASSIGNED_WORKER_ID,
        assigned_workers.ASSIGNED_WORKER_IDS
    FROM booking AS b
    LEFT JOIN registered_member AS rm
        ON b.CUSTOMER_ID = rm.CUSTOMER_ID
    LEFT JOIN cleaning_service AS cs
        ON b.SERVICE_ID = cs.SERVICE_ID
    LEFT JOIN (
        SELECT
            a.BOOKING_ID,
            GROUP_CONCAT(w.WORKER_NAME ORDER BY w.WORKER_NAME SEPARATOR ', ')
                AS ASSIGNED_WORKERS,
            MIN(a.WORKER_ID) AS ASSIGNED_WORKER_ID,
            GROUP_CONCAT(a.WORKER_ID ORDER BY a.WORKER_ID SEPARATOR ',')
                AS ASSIGNED_WORKER_IDS
        FROM assignment AS a
        LEFT JOIN worker AS w
            ON a.WORKER_ID = w.WORKER_ID
        GROUP BY a.BOOKING_ID
    ) AS assigned_workers
        ON b.BOOKING_ID = assigned_workers.BOOKING_ID
    ORDER BY b.BOOKING_DATE DESC, b.BOOKING_ID DESC
";

$bookingResult = $conn->query($bookingsQuery);
if (!$bookingResult) {
    error_log('Booking management query failed: ' . $conn->error);
    die('Unable to load bookings right now.');
}

$bookings = [];
while ($row = $bookingResult->fetch_assoc()) {
    $bookings[] = $row;
}
$bookingResult->free();

$customersResult = $conn->query(
    'SELECT CUSTOMER_ID, CUSTOMER_NAME
     FROM registered_member
     ORDER BY CUSTOMER_NAME, CUSTOMER_ID'
);
if (!$customersResult) {
    error_log('Booking customer list query failed: ' . $conn->error);
    die('Unable to load booking form options right now.');
}
$customers = $customersResult->fetch_all(MYSQLI_ASSOC);
$customersResult->free();

$servicesResult = $conn->query(
    'SELECT SERVICE_ID, SERVICE_TYPE
     FROM cleaning_service
     ORDER BY SERVICE_ID'
);
if (!$servicesResult) {
    error_log('Booking service list query failed: ' . $conn->error);
    die('Unable to load booking form options right now.');
}
$services = $servicesResult->fetch_all(MYSQLI_ASSOC);
$servicesResult->free();

$workersResult = $conn->query(
    'SELECT WORKER_ID, WORKER_NAME
     FROM worker
     ORDER BY WORKER_NAME, WORKER_ID'
);
if (!$workersResult) {
    error_log('Booking worker list query failed: ' . $conn->error);
    die('Unable to load booking form options right now.');
}
$workers = $workersResult->fetch_all(MYSQLI_ASSOC);
$workersResult->free();

$serviceNames = [
    'R' => 'Regular Cleaning',
    'D' => 'Deep Cleaning',
    'M' => 'Move-in/Move-out Cleaning'
];
$timeSlots = [
    '0800-1200' => '08:00 AM - 12:00 PM',
    '1300-1700' => '01:00 PM - 05:00 PM'
];

?>

<style>
    /* Same look as members.php. Colours come from style.css variables. */
    .admin-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse;
        background-color: var(--white);
        color: var(--text-color);
        text-align: center;
        vertical-align: middle;
    }

    .admin-table thead {
        --bs-table-bg: var(--light-blue);
    }

    .admin-table tbody {
        --bs-table-bg: var(--white);
    }

    .admin-table th,
    .admin-table td {
        border: 1px solid #BAE6FD;
        vertical-align: middle;
    }

    .admin-table thead th {
        background-color: var(--light-blue);
        color: var(--dark-blue);
        font-weight: 700;
        padding: 14px 10px;
    }

    .admin-table tbody td {
        height: 80px;
        padding: 10px 12px;
        background-color: var(--white);
    }

    .admin-table tbody tr:hover td {
        background-color: var(--background-color);
    }

    .admin-table .admin-left {
        text-align: left;
        word-break: break-word;
    }

    .admin-table .admin-wide {
        max-width: 260px;
    }
</style>

<div class="center-justification">
    <h2 class="fw-bold">Booking Management</h2>
    <p class="text-muted">View and manage customer bookings.</p>
</div>

<?php if (is_array($flash) && isset($flash['message'], $flash['type'])): ?>
    <div class="alert alert-<?php echo $escapeHtml($flash['type']); ?>" role="alert">
        <?php echo $escapeHtml($flash['message']); ?>
    </div>
<?php endif; ?>


<div class="table-responsive">
    <table class="table admin-table service-management-table">
        <thead>
            <tr>
                <th scope="col">Booking ID</th>
                <th scope="col">Booking Status</th>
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
            <?php if (empty($bookings)): ?>
                <tr>
                    <td colspan="11" class="text-center">No bookings found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($bookings as $booking): ?>
                    <?php
                    $bookingId = (int)$booking['BOOKING_ID'];
                    $serviceType = $booking['SERVICE_TYPE'] ?? '';
                    $canManageBooking = ($booking['BOOKING_STATUS'] ?? '') !== 'cancelled'
                        && !$serviceSlotHasPassed(
                            $booking['SERVICE_DATE'] ?? null,
                            $booking['SERVICE_TIME'] ?? null
                        );
                    ?>
                    <tr>
                        <td class="text-center"><?php echo $bookingId; ?></td>
                        <td class="text-center"><?php echo $escapeHtml(ucfirst($booking['BOOKING_STATUS'] ?? 'Unknown')); ?></td>
                        <td class ="text-center"><?php echo $escapeHtml($booking['CUSTOMER_NAME'] ?? ''); ?></td>
                        <td class = "text-center">
                            <?php
                            echo $escapeHtml(
                                $serviceNames[$serviceType] ?? $serviceType
                            );
                            ?>
                        </td>
                        <td class="text-center">
                            <?php echo $escapeHtml($booking['BOOKING_DATE'] ?? ''); ?>
                        </td>
                        <td class="text-center">
                            <?php echo $escapeHtml($booking['SERVICE_DATE'] ?? ''); ?>
                        </td>
                        <td class="text-center">
                            <?php
                            echo $escapeHtml(
                                $timeSlots[$booking['SERVICE_TIME'] ?? '']
                                    ?? ($booking['SERVICE_TIME'] ?? '')
                            );
                            ?>
                        </td>
                        <td><?php echo $escapeHtml($booking['SERVICE_ADDRESS'] ?? ''); ?></td>
                        <td><?php echo $escapeHtml($booking['ADDITIONAL_NOTES'] ?? ''); ?></td>
                        <td class= "text-center">
                            <?php
                            echo $escapeHtml(
                                $booking['ASSIGNED_WORKERS'] ?? 'Unassigned'
                            );
                            ?>
                        </td>
                        <td>
                            <div class="d-flex flex-nowrap justify-content-center gap-2">

                                <?php if (!$canManageBooking): ?>

                                    <button
                                        type="button"
                                        class="btn-secondary-rounded"
                                        disabled
                                        title="Cancelled bookings or bookings past their service slot cannot be edited.">
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        class="btn-secondary-rounded"
                                        disabled
                                        title="Cancelled bookings or bookings past their service slot cannot be cancelled.">
                                        Cancel
                                    </button>

                                <?php else: ?>

                                    <button
                                        type="button"
                                        class="btn-secondary-rounded"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editBooking<?php echo $bookingId; ?>">
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        class="btn-secondary-rounded"
                                        data-bs-toggle="modal"
                                        data-bs-target="#cancelBooking<?php echo $bookingId; ?>">
                                        Cancel
                                    </button>

                                <?php endif; ?>

                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <!-- Back to dashboard -->
    <div class="mt-4">
        <a href="index.php?page=<?= $escapeHtml($dashboardRoute) ?>" class="btn-secondary-rounded">Back to Dashboard</a>
    </div>
</div>

<?php foreach ($bookings as $booking): ?>
    <?php
    $bookingId = (int)$booking['BOOKING_ID'];
    $canManageBooking = ($booking['BOOKING_STATUS'] ?? '') !== 'cancelled'
        && !$serviceSlotHasPassed(
            $booking['SERVICE_DATE'] ?? null,
            $booking['SERVICE_TIME'] ?? null
        );
    ?>

    <?php if ($canManageBooking): ?>
        <div
            class="modal fade"
            id="editBooking<?php echo $bookingId; ?>"
            tabindex="-1"
            aria-labelledby="editBooking<?php echo $bookingId; ?>Label"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post" action="admin/booking_management.php">
                        <div class="modal-header">
                            <h5
                                class="modal-title"
                                id="editBooking<?php echo $bookingId; ?>Label">
                                Edit Booking #<?php echo $bookingId; ?>
                            </h5>
                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="action" value="edit">
                            <input
                                type="hidden"
                                name="booking_id"
                                value="<?php echo $bookingId; ?>">
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo $escapeHtml($_SESSION['booking_management_csrf']); ?>">

                            <div class="mb-3">
                                <label
                                    class="form-label"
                                    for="editServiceDate<?php echo $bookingId; ?>">
                                    Service Date
                                </label>
                                <input
                                    type="date"
                                    class="form-control"
                                    id="editServiceDate<?php echo $bookingId; ?>"
                                    name="service_date"
                                    min="<?php echo $escapeHtml($today); ?>"
                                    value="<?php echo $escapeHtml($booking['SERVICE_DATE'] ?? ''); ?>"
                                    required>
                            </div>
                            <div class="mb-3">
                                <label
                                    class="form-label"
                                    for="editServiceTime<?php echo $bookingId; ?>">
                                    Service Time
                                </label>
                                <select
                                    class="form-select"
                                    id="editServiceTime<?php echo $bookingId; ?>"
                                    name="service_time"
                                    required>
                                    <?php foreach ($timeSlots as $value => $label): ?>
                                        <option
                                            value="<?php echo $escapeHtml($value); ?>"
                                            <?php echo ($booking['SERVICE_TIME'] ?? '') === $value ? 'selected' : ''; ?>>
                                            <?php echo $escapeHtml($label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label
                                    class="form-label"
                                    for="editAddress<?php echo $bookingId; ?>">
                                    Address
                                </label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="editAddress<?php echo $bookingId; ?>"
                                    name="service_address"
                                    maxlength="100"
                                    value="<?php echo $escapeHtml($booking['SERVICE_ADDRESS'] ?? ''); ?>"
                                    required>
                            </div>
                            <div class="mb-3">
                                <label
                                    class="form-label"
                                    for="editNotes<?php echo $bookingId; ?>">
                                    Additional Notes
                                </label>
                                <textarea
                                    class="form-control"
                                    id="editNotes<?php echo $bookingId; ?>"
                                    name="additional_notes"
                                    maxlength="200"
                                    rows="3"><?php echo $escapeHtml($booking['ADDITIONAL_NOTES'] ?? ''); ?></textarea>
                            </div>
                            <?php if (($booking['SERVICE_TYPE'] ?? '') === 'M'): ?>
                                <?php
                                $assignedWorkerIds = array_map(
                                    'strval',
                                    array_filter(
                                        explode(',', (string)($booking['ASSIGNED_WORKER_IDS'] ?? '')),
                                        static function ($workerId) {
                                            return $workerId !== '';
                                        }
                                    )
                                );
                                ?>
                                <div class="mb-3">
                                    <label
                                        class="form-label"
                                        for="editWorkers<?php echo $bookingId; ?>">
                                        Assigned Workers (select exactly 3)
                                    </label>
                                    <select
                                        class="form-select"
                                        id="editWorkers<?php echo $bookingId; ?>"
                                        name="worker_ids[]"
                                        multiple
                                        size="6"
                                        required>
                                        <?php foreach ($workers as $worker): ?>
                                            <option
                                                value="<?php echo $escapeHtml($worker['WORKER_ID']); ?>"
                                                <?php echo in_array(
                                                    (string)$worker['WORKER_ID'],
                                                    $assignedWorkerIds,
                                                    true
                                                ) ? 'selected' : ''; ?>>
                                                <?php echo $escapeHtml($worker['WORKER_NAME']); ?>
                                                (<?php echo $escapeHtml($worker['WORKER_ID']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">
                                        Saving replaces existing assignments. Choose exactly 3 different workers.
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <label
                                        class="form-label"
                                        for="editWorker<?php echo $bookingId; ?>">
                                        Assigned Worker
                                    </label>
                                    <select
                                        class="form-select"
                                        id="editWorker<?php echo $bookingId; ?>"
                                        name="worker_id">
                                        <option value="">Unassigned</option>
                                        <?php foreach ($workers as $worker): ?>
                                            <option
                                                value="<?php echo $escapeHtml($worker['WORKER_ID']); ?>"
                                                <?php echo ($booking['ASSIGNED_WORKER_ID'] ?? '') === $worker['WORKER_ID'] ? 'selected' : ''; ?>>
                                                <?php echo $escapeHtml($worker['WORKER_NAME']); ?>
                                                (<?php echo $escapeHtml($worker['WORKER_ID']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">
                                        Saving replaces any existing worker assignments with this selection.
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="modal-footer">
                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                data-bs-dismiss="modal">
                                Close
                            </button>
                            <button type="submit" class="btn-secondary-rounded">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div
        class="modal fade"
        id="cancelBooking<?php echo $bookingId; ?>"
        tabindex="-1"
        aria-labelledby="cancelBooking<?php echo $bookingId; ?>Label"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="admin/booking_management.php">
                    <div class="modal-header">
                        <h5
                            class="modal-title"
                            id="cancelBooking<?php echo $bookingId; ?>Label">
                            Cancel Booking #<?php echo $bookingId; ?>?
                        </h5>
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        This cancels the booking, adds a refund payment record and receipt. This action cannot be undone.
                    </div>
                    <div class="modal-footer">
                        <input type="hidden" name="action" value="cancel">
                        <input
                            type="hidden"
                            name="booking_id"
                            value="<?php echo $bookingId; ?>">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo $escapeHtml($_SESSION['booking_management_csrf']); ?>">
                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">
                            Keep Booking
                        </button>
                        <button type="submit" class="btn-secondary-rounded">
                            Confirm Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<button
    type="button"
    class="floating-btn"
    aria-label="Add a booking"
    data-bs-toggle="modal"
    data-bs-target="#addBookingModal">
    <img src="assets/images/add-icon.png" alt="">
</button>

<div
    class="modal fade"
    id="addBookingModal"
    tabindex="-1"
    aria-labelledby="addBookingModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="admin/booking_management.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="addBookingModalLabel">Add Booking</h5>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo $escapeHtml($_SESSION['booking_management_csrf']); ?>">

                    <div class="mb-3">
                        <label class="form-label" for="addCustomer">Customer</label>
                        <select
                            class="form-select"
                            id="addCustomer"
                            name="customer_id"
                            required>
                            <option value="">Select a customer</option>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?php echo $escapeHtml($customer['CUSTOMER_ID']); ?>">
                                    <?php echo $escapeHtml($customer['CUSTOMER_NAME']); ?>
                                    (<?php echo $escapeHtml($customer['CUSTOMER_ID']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="addService">Service</label>
                        <select
                            class="form-select"
                            id="addService"
                            name="service_id"
                            required>
                            <option value="">Select a service</option>
                            <?php foreach ($services as $service): ?>
                                <?php
                                $serviceType = $service['SERVICE_TYPE'] ?? '';
                                $serviceLabel = $serviceNames[$serviceType] ?? $serviceType;
                                ?>
                                <option
                                    value="<?php echo $escapeHtml($service['SERVICE_ID']); ?>"
                                    data-service-type="<?php echo $escapeHtml($serviceType); ?>">
                                    <?php echo $escapeHtml($serviceLabel); ?>
                                    (ID: <?php echo $escapeHtml($service['SERVICE_ID']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="addServiceDate">Service Date</label>
                        <input
                            type="date"
                            class="form-control"
                            id="addServiceDate"
                            name="service_date"
                            min="<?php echo $escapeHtml($today); ?>"
                            required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="addServiceTime">Service Time</label>
                        <select
                            class="form-select"
                            id="addServiceTime"
                            name="service_time"
                            required>
                            <option value="">Select a service time</option>
                            <?php foreach ($timeSlots as $value => $label): ?>
                                <option value="<?php echo $escapeHtml($value); ?>">
                                    <?php echo $escapeHtml($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="addAddress">Address</label>
                        <input
                            type="text"
                            class="form-control"
                            id="addAddress"
                            name="service_address"
                            maxlength="100"
                            required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="addNotes">Additional Notes</label>
                        <textarea
                            class="form-control"
                            id="addNotes"
                            name="additional_notes"
                            maxlength="200"
                            rows="3"></textarea>
                    </div>
                    <div class="mb-3" id="addSingleWorkerGroup">
                        <label class="form-label" for="addWorker">Assigned Worker</label>
                        <select
                            class="form-select"
                            id="addWorker"
                            name="worker_id"
                            required>
                            <option value="">Select a worker</option>
                            <?php foreach ($workers as $worker): ?>
                                <option value="<?php echo $escapeHtml($worker['WORKER_ID']); ?>">
                                    <?php echo $escapeHtml($worker['WORKER_NAME']); ?>
                                    (<?php echo $escapeHtml($worker['WORKER_ID']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3" id="addMoveWorkerGroup" hidden>
                        <label class="form-label" for="addWorkers">
                            Assigned Workers (select exactly 3)
                        </label>
                        <select
                            class="form-select"
                            id="addWorkers"
                            name="worker_ids[]"
                            multiple
                            size="6"
                            disabled>
                            <?php foreach ($workers as $worker): ?>
                                <option value="<?php echo $escapeHtml($worker['WORKER_ID']); ?>">
                                    <?php echo $escapeHtml($worker['WORKER_NAME']); ?>
                                    (<?php echo $escapeHtml($worker['WORKER_ID']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Please select 3 workers</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        data-bs-dismiss="modal">
                        Close
                    </button>
                    <button type="submit" class="btn-secondary-rounded">
                        Add Booking
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const serviceSelect = document.getElementById('addService');
            const singleWorkerGroup = document.getElementById('addSingleWorkerGroup');
            const singleWorkerSelect = document.getElementById('addWorker');
            const moveWorkerGroup = document.getElementById('addMoveWorkerGroup');
            const moveWorkerSelect = document.getElementById('addWorkers');

            if (
                !serviceSelect
                || !singleWorkerGroup
                || !singleWorkerSelect
                || !moveWorkerGroup
                || !moveWorkerSelect
            ) {
                return;
            }

            const updateWorkerFields = function () {
                const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
                const isMoveInOut = selectedOption
                    && selectedOption.dataset.serviceType === 'M';

                singleWorkerGroup.hidden = Boolean(isMoveInOut);
                singleWorkerSelect.disabled = Boolean(isMoveInOut);
                singleWorkerSelect.required = !isMoveInOut;
                moveWorkerGroup.hidden = !isMoveInOut;
                moveWorkerSelect.disabled = !isMoveInOut;
                moveWorkerSelect.required = Boolean(isMoveInOut);
            };

            serviceSelect.addEventListener('change', updateWorkerFields);
            updateWorkerFields();
        })();
    </script>
</div>
