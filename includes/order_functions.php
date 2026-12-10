<?php
// Shared by order_history.php and receipt.php

// Get this member's bookings. Pass payment IDs to get only those receipts.
function get_orders(mysqli $conn, string $customerId, array $paymentIds = []): array
{
    $sql = "
        SELECT b.*, cs.SERVICE_TYPE, cs.SERVICE_PRICE, mc.WORKER_NUMBER,
               p.PAYMENT_ID, p.PAYMENT_METHOD, p.PAYMENT_AMOUNT, p.PAYMENT_DATETIME,
               r.RECEIPT_ID, r.COMPANY_NAME,
               (SELECT COUNT(*) FROM assignment a WHERE a.BOOKING_ID = b.BOOKING_ID) AS ASSIGNED
        FROM booking b
        LEFT JOIN cleaning_service cs ON cs.SERVICE_ID = b.SERVICE_ID
        LEFT JOIN move_in_out_cleaning mc ON mc.SERVICE_ID = b.SERVICE_ID
        LEFT JOIN deep_cleaning dc ON dc.SERVICE_ID = b.SERVICE_ID
        LEFT JOIN payment p ON p.PAYMENT_ID = b.PAYMENT_ID
        LEFT JOIN receipt r ON r.PAYMENT_ID = p.PAYMENT_ID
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

// Turn one database row into the text shown on screen
function order_view(array $o): array
{
    $types = ['R' => 'Regular Cleaning', 'D' => 'Deep Cleaning', 'M' => 'Move-in/Move-out Cleaning'];
    $times = ['0800-1200' => '08:00 AM - 12:00 PM', '1300-1700' => '01:00 PM - 05:00 PM'];

    // BOOKING_STATUS is an optional column. Without it, status follows the service date.
    $status = $o['BOOKING_STATUS'] ?? null;
    if (!$status) {
        $status = $o['SERVICE_DATE'] < date('Y-m-d') ? 'Completed' : 'Upcoming';
    }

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
