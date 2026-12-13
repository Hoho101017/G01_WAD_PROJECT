<?php
// Shared by order_history.php and receipt.php

// Get this member's bookings with their original charge and any refund.
function get_orders(mysqli $conn, string $customerId, array $paymentIds = []): array
{
    $sql = "
        SELECT b.*, cs.SERVICE_TYPE, cs.SERVICE_PRICE, mc.WORKER_NUMBER,
               p.PAYMENT_ID, p.PAYMENT_METHOD, p.PAYMENT_AMOUNT, p.PAYMENT_DATETIME,
               r.RECEIPT_ID, r.COMPANY_NAME,
               rp.PAYMENT_ID AS REFUND_PAYMENT_ID,
               rp.PAYMENT_AMOUNT AS REFUND_PAYMENT_AMOUNT,
               rp.PAYMENT_DATETIME AS REFUND_PAYMENT_DATETIME,
               rr.RECEIPT_ID AS REFUND_RECEIPT_ID,
               (SELECT COUNT(*) FROM assignment a WHERE a.BOOKING_ID = b.BOOKING_ID) AS ASSIGNED
        FROM booking b
        LEFT JOIN cleaning_service cs ON cs.SERVICE_ID = b.SERVICE_ID
        LEFT JOIN move_in_out_cleaning mc ON mc.SERVICE_ID = b.SERVICE_ID
        LEFT JOIN deep_cleaning dc ON dc.SERVICE_ID = b.SERVICE_ID
        LEFT JOIN payment p
            ON p.PAYMENT_ID = b.PAYMENT_ID AND p.REFUND_BOOKING_ID IS NULL
        LEFT JOIN receipt r ON r.PAYMENT_ID = p.PAYMENT_ID
        LEFT JOIN payment rp ON rp.REFUND_BOOKING_ID = b.BOOKING_ID
        LEFT JOIN receipt rr ON rr.PAYMENT_ID = rp.PAYMENT_ID
        WHERE b.CUSTOMER_ID = ?";

    $params = [$customerId];
    if ($paymentIds) {
        $sql .= ' AND p.PAYMENT_ID IN (' . implode(',', array_fill(0, count($paymentIds), '?')) . ')';
        $params = array_merge($params, $paymentIds);
    }
    $sql .= ' ORDER BY b.SERVICE_DATE DESC, b.BOOKING_ID DESC';

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Retrieve charge or refund receipt lines while limiting access to the owning member.
function get_payment_receipts(mysqli $conn, string $customerId, array $paymentIds): array
{
    $validPaymentIds = [];
    foreach ($paymentIds as $paymentId) {
        if (!is_int($paymentId) && !is_string($paymentId)) {
            continue;
        }

        $validPaymentId = filter_var($paymentId, FILTER_VALIDATE_INT);
        if ($validPaymentId !== false && $validPaymentId > 0) {
            $validPaymentIds[] = (int)$validPaymentId;
        }
    }
    $validPaymentIds = array_values(array_unique($validPaymentIds));

    if (!$validPaymentIds) {
        return [];
    }

    $sql = "
        SELECT b.*, cs.SERVICE_TYPE, cs.SERVICE_PRICE, mc.WORKER_NUMBER,
               p.PAYMENT_ID, p.PAYMENT_METHOD, p.PAYMENT_AMOUNT, p.PAYMENT_DATETIME,
               r.RECEIPT_ID, r.COMPANY_NAME,
               (SELECT COUNT(*) FROM assignment a WHERE a.BOOKING_ID = b.BOOKING_ID) AS ASSIGNED
        FROM booking b
        LEFT JOIN cleaning_service cs ON cs.SERVICE_ID = b.SERVICE_ID
        LEFT JOIN move_in_out_cleaning mc ON mc.SERVICE_ID = b.SERVICE_ID
        LEFT JOIN payment p
            ON p.REFUND_BOOKING_ID = b.BOOKING_ID
            OR (p.REFUND_BOOKING_ID IS NULL AND p.PAYMENT_ID = b.PAYMENT_ID)
        LEFT JOIN receipt r ON r.PAYMENT_ID = p.PAYMENT_ID
        WHERE b.CUSTOMER_ID = ?
          AND p.PAYMENT_ID IN (" . implode(',', array_fill(0, count($validPaymentIds), '?')) . ')
        ORDER BY p.PAYMENT_ID, b.SERVICE_DATE, b.BOOKING_ID';

    $params = array_merge([$customerId], $validPaymentIds);
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s' . str_repeat('i', count($validPaymentIds)), ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Turn one database row into the text shown on screen
function order_view(array $o): array
{
    $types = ['R' => 'Regular Cleaning', 'D' => 'Deep Cleaning', 'M' => 'Move-in/Move-out Cleaning'];
    $times = ['0800-1200' => '08:00 AM - 12:00 PM', '1300-1700' => '01:00 PM - 05:00 PM'];

    $statuses = [
        'confirmed' => 'Confirmed',
        'cancelled' => 'Cancelled',
        'completed' => 'Completed'
    ];
    $status = $statuses[$o['BOOKING_STATUS'] ?? ''] ?? 'Unknown';

    return [
        'id'      => 'ORD-' . str_pad($o['BOOKING_ID'], 3, '0', STR_PAD_LEFT),
        'type'    => $types[$o['SERVICE_TYPE']] ?? ($o['SERVICE_TYPE'] ?: 'Housekeeping Service'),
        'heading' => date('j-F-Y, l', strtotime($o['SERVICE_DATE'])),
        'date'    => date('j F Y', strtotime($o['SERVICE_DATE'])),
        'time'    => $times[$o['SERVICE_TIME']] ?? '-',
        'workers' => $o['ASSIGNED'] ?: ($o['WORKER_NUMBER'] ?? '-'),
        'amount'  => $o['SERVICE_PRICE'] !== null ? 'RM' . number_format($o['SERVICE_PRICE'], 2) : '-',
        'status'  => $status,
        'reason'  => $o['CANCELLATION_REASON'] ?? '',
    ];
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
