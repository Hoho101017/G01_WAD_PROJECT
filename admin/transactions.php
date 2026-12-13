<?php
// UI-14: Transaction Management

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../includes/db_connect.php';

$dashboardRoute= 'dashboard';

// Read and validate the selected period and date.
$period = $_GET['period'] ?? 'day';
$selectedDate = $_GET['date'] ?? date('Y-m-d');

if (!in_array($period, ['day', 'week', 'month'], true)) {
    $period = 'day';
}

$dateObject = DateTime::createFromFormat('!Y-m-d', $selectedDate);
$dateErrors = DateTime::getLastErrors();

if (
    !$dateObject
    || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
    || $dateObject->format('Y-m-d') !== $selectedDate
) {
    $dateObject = new DateTime('today');
    $selectedDate = $dateObject->format('Y-m-d');
}

// Calculate the date range for the selected period.
if ($period === 'week') {
    $startDate = (clone $dateObject)->modify('monday this week')->format('Y-m-d');
    $endDate = (clone $dateObject)->modify('sunday this week')->format('Y-m-d');

    $startTs = strtotime($startDate);
    $endTs = strtotime($endDate);
    if (date('Y', $startTs) === date('Y', $endTs)) {
        $periodLabel = date('d M', $startTs) . ' – ' . date('d M Y', $endTs);
    } else {
        $periodLabel = date('d M Y', $startTs) . ' – ' . date('d M Y', $endTs);
    }
} elseif ($period === 'month') {
    $startDate = (clone $dateObject)->modify('first day of this month')->format('Y-m-d');
    $endDate = (clone $dateObject)->modify('last day of this month')->format('Y-m-d');
    $periodLabel = $dateObject->format('F Y');
} else {
    $startDate = $selectedDate;
    $endDate = $selectedDate;
    $periodLabel = date('d M Y', strtotime($selectedDate));
}

// Get the transaction count and total amount for the selected period.
$summaryStmt = $conn->prepare(
    'SELECT COUNT(*) AS total_transactions,
            COALESCE(SUM(PAYMENT_AMOUNT), 0) AS total_amount
     FROM payment
     WHERE PAYMENT_DATETIME >= ? AND PAYMENT_DATETIME < DATE_ADD(?, INTERVAL 1 DAY)'
);
$summaryStmt->bind_param('ss', $startDate, $endDate);
$summaryStmt->execute();
$summary = $summaryStmt->get_result()->fetch_assoc();
$summaryStmt->close();

$totalTransactions = (int) ($summary['total_transactions'] ?? 0);
$totalAmount = (float) ($summary['total_amount'] ?? 0);

// Retrieve transaction details from the payment, booking, member and service tables.
$transactionStmt = $conn->prepare(
    'SELECT p.PAYMENT_ID, p.PAYMENT_AMOUNT, p.PAYMENT_METHOD, p.PAYMENT_DATETIME,
            CASE
                WHEN p.PAYMENT_AMOUNT < 0 OR p.REFUND_BOOKING_ID IS NOT NULL THEN 1
                ELSE 0
            END AS IS_REFUND,
            CASE
                WHEN p.REFUND_BOOKING_ID IS NOT NULL THEN refund_member.CUSTOMER_NAME
                ELSE charge_context.CUSTOMER_NAME
            END AS CUSTOMER_NAME,
            CASE
                WHEN p.REFUND_BOOKING_ID IS NOT NULL THEN refund_service.SERVICE_TYPE
                WHEN charge_context.BOOKING_COUNT > 1 THEN \'MULTIPLE\'
                ELSE charge_context.SERVICE_TYPE
            END AS SERVICE_TYPE
     FROM payment AS p
     LEFT JOIN booking AS refund_booking
        ON refund_booking.BOOKING_ID = p.REFUND_BOOKING_ID
     LEFT JOIN registered_member AS refund_member
        ON refund_member.CUSTOMER_ID = refund_booking.CUSTOMER_ID
     LEFT JOIN cleaning_service AS refund_service
        ON refund_service.SERVICE_ID = refund_booking.SERVICE_ID
     LEFT JOIN (
        SELECT b.PAYMENT_ID,
               MIN(rm.CUSTOMER_NAME) AS CUSTOMER_NAME,
               COUNT(DISTINCT b.BOOKING_ID) AS BOOKING_COUNT,
               MIN(cs.SERVICE_TYPE) AS SERVICE_TYPE
        FROM booking AS b
        LEFT JOIN registered_member AS rm
            ON rm.CUSTOMER_ID = b.CUSTOMER_ID
        LEFT JOIN cleaning_service AS cs
            ON cs.SERVICE_ID = b.SERVICE_ID
        GROUP BY b.PAYMENT_ID
     ) AS charge_context
        ON charge_context.PAYMENT_ID = p.PAYMENT_ID
        AND p.REFUND_BOOKING_ID IS NULL
     WHERE p.PAYMENT_DATETIME >= ? AND p.PAYMENT_DATETIME < DATE_ADD(?, INTERVAL 1 DAY)
     ORDER BY p.PAYMENT_DATETIME DESC, p.PAYMENT_ID DESC'
);
$transactionStmt->bind_param('ss', $startDate, $endDate);
$transactionStmt->execute();
$transactions = $transactionStmt->get_result();

$serviceNames = [
    'R' => 'Regular Cleaning',
    'D' => 'Deep Cleaning',
    'M' => 'Move-in/Move-out Cleaning',
    'MULTIPLE' => 'Multiple Services'
];

$periodOptions = [
    'day'   => 'Day',
    'week'  => 'Weekly',
    'month' => 'Monthly',
];

$reportUrl = 'index.php?' . http_build_query([
    'page'      => 'reports',
    'period'    => $period,
    'from_date' => $startDate,
    'to_date'   => $endDate,
]);
?>

<style>
    /* Colours come from style.css variables (--primary-color, --light-blue, ...) */

    .ui14-wrap {
        max-width: 1120px;
        margin: 0 auto;
        padding: 24px 16px 36px;
    }
    .ui14-header {
        text-align: center;
        margin-bottom: 24px;
    }
    .ui14-header h2 {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 4px;
        color: var(--dark-blue);
    }
    .ui14-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin-bottom: 24px;
    }
    .ui14-period-group {
        display: inline-flex;
        gap: 6px;
    }
    .ui14-period-btn {
        border: none;
        background: var(--secondary-color);
        color: var(--text-color);
        padding: 8px 16px;
        border-radius: 10px;
        font-weight: 500;
        cursor: pointer;
        box-shadow: 0 2px 4px 0 rgba(108, 108, 108, 0.2);
        transition: background-color 0.2s ease;
    }
    .ui14-period-btn:hover {
        background: var(--primary-color);
        color: var(--white);
    }
    .ui14-period-btn.is-active {
        background: var(--primary-color);
        color: var(--white);
        font-weight: 700;
    }
    .ui14-date-input {
        width: auto;
        min-width: 165px;
        border: 1px solid var(--secondary-color);
        border-radius: 10px;
        color: var(--text-color);
    }
    .ui14-date-input:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(2, 132, 199, 0.2);
    }
    .ui14-summary-card {
        border: 1px solid #BAE6FD;
        border-radius: 12px;
        padding: 12px 16px;
        background: var(--white);
        height: 100%;
        box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.1);
    }
    .ui14-summary-label {
        font-size: 0.875rem;
        color: var(--text-color);
        margin-bottom: 4px;
    }
    .ui14-summary-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--dark-blue);
        margin: 0;
    }
    .ui14-table {
        --bs-table-bg: var(--white);
        --bs-table-border-color: #BAE6FD;
        border-color: #BAE6FD;
        color: var(--text-color);
    }
    .ui14-table thead th {
        background-color: var(--light-blue);
        color: var(--dark-blue);
        font-weight: 700;
        text-align: center;
        vertical-align: middle;
        border-color: #BAE6FD;
        padding: 10px 8px;
    }
    .ui14-table tbody td {
        text-align: center;
        vertical-align: middle;
        border-color: #BAE6FD;
        padding: 10px 8px;
        background-color: var(--white);
    }
    .ui14-table tbody tr:hover td {
        background-color: var(--background-color);
    }
    .ui14-pager {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 6px;
        margin-top: 16px;
    }
    .ui14-pager .page-btn {
        border: none;
        background: var(--secondary-color);
        color: var(--text-color);
        padding: 6px 14px;
        border-radius: 10px;
        font-size: 0.875rem;
        text-decoration: none;
        box-shadow: 0 2px 4px 0 rgba(108, 108, 108, 0.2);
    }
    .ui14-pager .page-btn:hover {
        background: var(--primary-color);
        color: var(--white);
    }
    .ui14-pager .page-btn.is-current {
        background: var(--primary-color);
        color: var(--white);
        font-weight: 700;
    }
    .ui14-pager .page-btn.disabled {
        color: #6c757d;
        background: #e9ecef;
        border: 1px solid #adb5bd;
        box-shadow: none;
        cursor: not-allowed;
        pointer-events: none;
    }
</style>

<div class="ui14-wrap">
    <div class="ui14-header">
        <h2>Transaction Management</h2>
        <p class="text-muted mb-0">View transaction summary by period</p>
    </div>

    <!-- Period filters -->
    <form method="GET" action="index.php" class="ui14-toolbar">
        <input type="hidden" name="page" value="transactions">
        <input type="hidden" name="period" id="ui14-period-value" value="<?= htmlspecialchars($period) ?>">

        <div class="ui14-period-group" role="group" aria-label="Period filter">
            <?php foreach ($periodOptions as $periodKey => $periodText): ?>
                <button
                    type="submit"
                    class="ui14-period-btn <?= $period === $periodKey ? 'is-active' : '' ?>"
                    onclick="document.getElementById('ui14-period-value').value='<?= $periodKey ?>';"
                ><?= htmlspecialchars($periodText) ?></button>
            <?php endforeach; ?>
        </div>

        <input
            class="form-control ui14-date-input"
            type="date"
            id="date"
            name="date"
            aria-label="Select Date"
            value="<?= htmlspecialchars($selectedDate) ?>"
            required
        >

        <button type="submit" class="btn btn-secondary">Apply Filter</button>

        <a href="<?= htmlspecialchars($reportUrl) ?>" class="btn btn-secondary">Generate Report</a>
    </form>

    <!-- Summary cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="ui14-summary-card">
                <div class="ui14-summary-label">Total Transaction</div>
                <p class="ui14-summary-value"><?= number_format($totalTransactions) ?></p>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="ui14-summary-card">
                <div class="ui14-summary-label">Net Amount (RM)</div>
                <p class="ui14-summary-value">RM<?= number_format($totalAmount, 2) ?></p>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="ui14-summary-card">
                <div class="ui14-summary-label">Period</div>
                <p class="ui14-summary-value"><?= htmlspecialchars($periodLabel) ?></p>
            </div>
        </div>
    </div>

    <!-- Transaction records -->
    <div class="table-responsive">
        <table class="table table-bordered ui14-table mb-0">
            <thead>
                <tr>
                    <th>Transaction ID</th>
                    <th>Member</th>
                    <th>Service</th>
                    <th>Date &amp; Time</th>
                    <th>Method</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transactions->num_rows > 0): ?>
                    <?php while ($row = $transactions->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $row['PAYMENT_ID']) ?></td>
                            <td><?= htmlspecialchars($row['CUSTOMER_NAME'] ?? 'Member information unavailable') ?></td>
                            <td>
                                <?php if (!empty($row['IS_REFUND'])): ?>
                                    <span class="text-danger">[REFUND]</span><br>
                                <?php endif; ?>
                                <?= htmlspecialchars($serviceNames[$row['SERVICE_TYPE'] ?? ''] ?? 'Service information unavailable') ?>
                            </td>
                            <td>
                                <?php if ($row['PAYMENT_DATETIME']): ?>
                                    <?= htmlspecialchars(date('d M,', strtotime($row['PAYMENT_DATETIME']))) ?><br>
                                    <?= htmlspecialchars(date('g:i A', strtotime($row['PAYMENT_DATETIME']))) ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($row['PAYMENT_METHOD'] ?? '-') ?></td>
                            <td>
                                <?= (float) $row['PAYMENT_AMOUNT'] < 0 ? '-RM' : 'RM' ?>
                                <?= number_format(abs((float) $row['PAYMENT_AMOUNT']), 2) ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-muted py-4">
                            No transactions found for the selected period.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <!-- Back to dashboard -->
    <div class="mt-4">
        <a href="index.php?page=<?= htmlspecialchars($dashboardRoute, ENT_QUOTES, 'UTF-8') ?>" class="btn-secondary-rounded">Back to Dashboard</a>
    </div>
    </div>

    <div class="ui14-pager" aria-label="Pagination">
        <button type="button" class="page-btn" disabled>Previous</button>
        <button type="button" class="page-btn is-current" aria-current="page">1</button>
        <button type="button" class="page-btn" disabled>Next</button>
    </div>
</div>

<?php
$transactionStmt->close();
?>