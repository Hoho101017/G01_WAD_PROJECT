<?php
// Order History (index.php already checks that the user is a member)
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/order_functions.php';

$orders = get_orders($conn, (string) $_SESSION['user_id']);
?>
<style>
    .order-box { border: 1px solid #222; border-radius: 8px; background: #fff; padding: 20px; margin-bottom: 16px; }
    .order-box ul { font-size: .9rem; padding-left: 1.2rem; }
</style>

<div class="container py-4">
    <h1 class="fw-bold mb-4">Order History</h1>

    <?php if (!$orders): ?>
        <div class="order-box text-center">
            <p>You have no orders yet.</p>
            <a href="index.php?page=services" class="btn btn-primary">Browse Services</a>
        </div>
    <?php endif; ?>

    <?php foreach ($orders as $o): $v = order_view($o); ?>
        <?php $color = ['Completed' => 'text-success', 'Cancelled' => 'text-danger'][$v['status']] ?? 'text-primary'; ?>
        <div class="order-box">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <h5 class="fw-bold"><?= h($v['heading']) ?></h5>
                <span class="<?= $color ?>"><?= h($v['status']) ?></span>
            </div>
            <p class="mb-2"><?= h($v['type']) ?></p>

            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
                <ul class="mb-0">
                    <li>Order ID: <?= h($v['id']) ?></li>
                    <li>Service Date: <?= h($v['date']) ?></li>
                    <li>Service Time: <?= h($v['time']) ?></li>
                    <li>Address: <?= h($o['SERVICE_ADDRESS']) ?></li>
                    <li>Number of Workers: <?= h($v['workers']) ?></li>
                    <li>Payment Method: <?= h($o['PAYMENT_METHOD'] ?? '-') ?></li>
                    <li>Total Amount: <?= h($v['amount']) ?></li>
                    <?php if ($o['REFUND_PAYMENT_ID'] !== null): ?>
                        <li>Refund Amount: RM<?= number_format(abs((float) $o['REFUND_PAYMENT_AMOUNT']), 2) ?></li>
                    <?php endif; ?>
                    <?php if ($v['status'] === 'Cancelled' && $v['reason']): ?>
                        <li>Cancellation Reason: <?= h($v['reason']) ?></li>
                    <?php endif; ?>
                </ul>
                <div class="d-flex flex-wrap gap-2 ms-auto">
                    <?php if ($o['PAYMENT_ID'] !== null): ?>
                        <a class="btn btn-outline-dark px-4"
                           href="index.php?page=receipt&amp;payment_id=<?= (int) $o['PAYMENT_ID'] ?>">Payment Receipt</a>
                    <?php endif; ?>
                    <?php if ($o['REFUND_PAYMENT_ID'] !== null): ?>
                        <a class="btn btn-outline-danger px-4"
                           href="index.php?page=receipt&amp;payment_id=<?= (int) $o['REFUND_PAYMENT_ID'] ?>">Refund Receipt</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
