<?php
// Payment Receipt: one receipt from Order History, or all receipts from the last checkout
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/order_functions.php';

$ids = isset($_GET['payment_id'])
    ? [(int) $_GET['payment_id']]
    : ($_SESSION['last_payment_ids'] ?? []);

// The receipt lookup supports charge and refund IDs and limits results to this member's bookings.
$orders = is_array($ids)
    ? get_payment_receipts($conn, (string) $_SESSION['user_id'], $ids)
    : [];
$showBookingEmailNotice = empty($_GET['payment_id'])
    && !empty($_SESSION['booking_confirmation_email_sent'])
    && !empty($orders);
unset($_SESSION['booking_confirmation_email_sent']);
$total = array_sum(array_map(
    static function ($order) {
        $paymentAmount = (float) ($order['PAYMENT_AMOUNT'] ?? 0);
        return $paymentAmount < 0
            ? $paymentAmount
            : (float) ($order['SERVICE_PRICE'] ?? 0);
    },
    $orders
));
$allRefunds = $orders
    && count(array_filter(
        $orders,
        static fn($order) => (float) ($order['PAYMENT_AMOUNT'] ?? 0) < 0
    )) === count($orders);
?>
<style>
    .receipt-box { border: 1px solid #222; border-radius: 8px; background: #fff; padding: 24px; margin-bottom: 16px; }
    .receipt-box dt { font-weight: 400; color: #555; }
    @media print { nav, footer, .no-print { display: none !important; } }
</style>

<div class="container py-4" style="max-width: 720px;">
    <h1 class="fw-bold mb-4">Payment Receipt</h1>

    <?php if ($showBookingEmailNotice): ?>
        <div class="alert alert-info no-print" role="status">
            We've sent your booking information to your email address. Please check your inbox and junk/spam folder.
        </div>
    <?php endif; ?>

    <?php if (!$orders): ?>
        <div class="receipt-box">No receipt found.</div>
    <?php endif; ?>

    <?php foreach ($orders as $o): $v = order_view($o); ?>
        <?php
        // Refund payment amounts are negative, so the receipt can label and display them without changing the receipt table.
        $isRefund = (float) ($o['PAYMENT_AMOUNT'] ?? 0) < 0;
        $amount = $isRefund
            ? '-RM' . number_format(abs((float) $o['PAYMENT_AMOUNT']), 2)
            : $v['amount'];
        ?>
        <div class="receipt-box">
            <h5 class="fw-bold">
                <?= h($o['COMPANY_NAME'] ?? 'Madam Housekeeping Company') ?>
                <?php if ($isRefund): ?><span class="text-danger">[REFUND]</span><?php endif; ?>
            </h5>
            <hr>
            <dl class="row mb-0">
                <?php foreach ([
                    'Receipt No.'       => $o['RECEIPT_ID'] ?? '-',
                    'Order ID'          => $v['id'],
                    $isRefund ? 'Refunded On' : 'Paid On'
                                        => date('j F Y, h:i A', strtotime($o['PAYMENT_DATETIME'])),
                    'Service'           => ($isRefund ? '[REFUND] ' : '') . $v['type'],
                    'Service Date'      => $v['date'],
                    'Service Time'      => $v['time'],
                    'Address'           => $o['SERVICE_ADDRESS'],
                    'Additional Notes' => !empty($o['ADDITIONAL_NOTES'])
                                            ? $o['ADDITIONAL_NOTES']
                                            : '-',
                    'Payment Method'    => $o['PAYMENT_METHOD'],
                    'Amount'            => $amount,
                ] as $label => $value): ?>
                    <dt class="col-sm-4"><?= h($label) ?></dt>
                    <dd class="col-sm-8"><?= h($value) ?></dd>
                <?php endforeach; ?>
            </dl>
        </div>
    <?php endforeach; ?>

    <?php if (count($orders) > 1): ?>
        <?php if ($allRefunds): ?>
            <p class="fw-bold fs-5 text-end">Total Refunded: RM<?= number_format(abs($total), 2) ?></p>
        <?php else: ?>
            <p class="fw-bold fs-5 text-end">Net Total: RM<?= number_format($total, 2) ?></p>
        <?php endif; ?>
    <?php endif; ?>

    <div class="no-print d-flex justify-content-end gap-2">
        <a href="index.php?page=order_history" class="btn btn-outline-dark">Order History</a>
        <?php if ($orders): ?>
            <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
        <?php endif; ?>
    </div>
</div>
