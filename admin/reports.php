
<?php
if (ob_get_level() === 0) {
    ob_start();
}

// Admin access
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../includes/db_connect.php';

// Default date range
$period = $_POST['period'] ?? $_GET['period'] ?? 'day';
$period = in_array($period, ['day', 'week', 'month'], true) ? $period : 'day';

$today = date('Y-m-d');

$fromDate = $_POST['from_date'] ?? $_GET['from_date'] ?? $today;
$toDate = $_POST['to_date'] ?? $_GET['to_date'] ?? $today;

$format = $_POST['export_format'] ?? 'pdf';
$error = '';

// Validate date
function validReportDate($date): bool
{
    if (!is_string($date)) {
        return false;
    }

    $d = DateTime::createFromFormat('!Y-m-d', $date);
    $errors = DateTime::getLastErrors();

    return $d &&
        ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) &&
        $d->format('Y-m-d') === $date;
}

// Escape PDF text
function pdfEscapeText(string $text): string
{
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    $text = $ascii !== false ? $ascii : $text;
    $text = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';

    return str_replace(
        ['\\', '(', ')'],
        ['\\\\', '\\(', '\\)'],
        $text
    );
}

// Draw PDF text (black only)
function pdfText(&$stream, float $x, float $y, string $text, int $size = 9, bool $bold = false): void
{
    $font = $bold ? 'F2' : 'F1';
    $text = pdfEscapeText($text);

    $stream .= "0 0 0 rg\n";
    $stream .= "BT /{$font} {$size} Tf 1 0 0 1 {$x} {$y} Tm ({$text}) Tj ET\n";
}

// Draw PDF rectangle
function pdfRect(&$stream, float $x, float $y, float $width, float $height, bool $fill = false): void
{
    $stream .= "{$x} {$y} {$width} {$height} re " . ($fill ? "f\n" : "S\n");
}

// Build A4 portrait PDF
function buildSimplePdf(string $title, string $subtitle, string $summaryLine, array $rows): string
{
    $margin = 20;
    $tableWidth = 555;
    $headerHeight = 34;

    $columns = [
        ['name' => 'ID', 'width' => 38],
        ['name' => 'Member', 'width' => 105],
        ['name' => 'Service', 'width' => 112],
        ['name' => 'Date & Time', 'width' => 105],
        ['name' => 'Method', 'width' => 105],
        ['name' => 'Amount (RM)', 'width' => 90],
    ];

    $pages = [];
    $stream = '';
    $y = 0;

    $drawHeader = function () use (
        &$stream, &$y, $title, $subtitle, $summaryLine,
        $columns, $margin, $tableWidth, $headerHeight
    ) {
        $stream = '';
        $y = 790;

        pdfText($stream, $margin, $y, $title, 18, true);
        $y -= 25;

        pdfText($stream, $margin, $y, $subtitle, 10);
        $y -= 20;

        pdfText($stream, $margin, $y, $summaryLine, 10, true);
        $y -= 28;

        // Light grey table header background
        $stream .= "0.88 0.88 0.88 rg\n";
        pdfRect($stream, $margin, $y - $headerHeight, $tableWidth, $headerHeight, true);

        // Black table borders
        $stream .= "0 0 0 RG 0.8 w\n";

        $x = $margin;

        foreach ($columns as $column) {
            pdfRect($stream, $x, $y - $headerHeight, $column['width'], $headerHeight);
            pdfText($stream, $x + 4, $y - 21, $column['name'], 9, true);
            $x += $column['width'];
        }

        $y -= $headerHeight;
    };

    $drawHeader();

    if (empty($rows)) {
        $rowHeight = 36;
        $y -= $rowHeight;

        pdfRect($stream, $margin, $y, $tableWidth, $rowHeight);
        pdfText($stream, $margin + 8, $y + 13, 'No transactions found for this period.', 10);
    }

    foreach ($rows as $row) {
        $values = [
            (string)($row['PAYMENT_ID'] ?? '-'),
            (string)($row['CUSTOMER_NAME'] ?? '-'),
            (string)($row['SERVICE_DISPLAY'] ?? '-'),
            (string)($row['PAYMENT_DATETIME'] ?? '-'),
            (string)($row['PAYMENT_METHOD'] ?? '-'),
            number_format((float)($row['PAYMENT_AMOUNT'] ?? 0), 2)
        ];

        // Wrap long text
        $wrapped = [];
        $maxLines = 1;

        foreach ($values as $i => $value) {
            $limit = [7, 19, 20, 18, 18, 12][$i];
            $wrapped[$i] = explode("\n", wordwrap($value, $limit, "\n", true));
            $maxLines = max($maxLines, count($wrapped[$i]));
        }

        $rowHeight = max(36, ($maxLines * 11) + 12);

        if ($y - $rowHeight < 65) {
            $pages[] = $stream;
            $drawHeader();
        }

        $y -= $rowHeight;
        $x = $margin;

        foreach ($columns as $i => $column) {
            // White cell background
            $stream .= "1 1 1 rg\n";
            pdfRect($stream, $x, $y, $column['width'], $rowHeight, true);

            // Black cell border
            $stream .= "0 0 0 RG 0.8 w\n";
            pdfRect($stream, $x, $y, $column['width'], $rowHeight);

            // Black transaction text
            foreach ($wrapped[$i] as $lineIndex => $line) {
                pdfText(
                    $stream,
                    $x + 4,
                    $y + $rowHeight - 15 - ($lineIndex * 11),
                    $line,
                    9
                );
            }

            $x += $column['width'];
        }
    }

    // Totals
    $totalAmount = array_sum(array_map(
        fn($row) => (float)($row['PAYMENT_AMOUNT'] ?? 0),
        $rows
    ));

    if ($y - 55 < 0) {
        $pages[] = $stream;
        $stream = '';
        $y = 790;
    }

    $y -= 30;

    pdfText($stream, $margin, $y, 'Total Transactions: ' . count($rows), 11, true);
    $y -= 20;

    pdfText(
        $stream,
        $margin,
        $y,
        'Net Amount: RM ' . number_format($totalAmount, 2),
        11,
        true
    );

    $pages[] = $stream;

    // PDF objects
    $objects = [];
    $pageIds = [];

    foreach ($pages as $i => $page) {
        $pageIds[] = 5 + ($i * 2);
    }

    $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
    $objects[2] = "<< /Type /Pages /Kids [" .
        implode(' ', array_map(fn($id) => "{$id} 0 R", $pageIds)) .
        "] /Count " . count($pages) . " >>";

    $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
    $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

    foreach ($pages as $i => $pageStream) {
        $pageId = 5 + ($i * 2);
        $contentId = 6 + ($i * 2);

        $objects[$pageId] =
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] " .
            "/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> " .
            "/Contents {$contentId} 0 R >>";

        $objects[$contentId] =
            "<< /Length " . strlen($pageStream) . " >>\nstream\n" .
            $pageStream . "\nendstream";
    }

    ksort($objects);

    $pdf = "%PDF-1.4\n";
    $offsets = [0 => 0];

    foreach ($objects as $id => $body) {
        $offsets[$id] = strlen($pdf);
        $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $maxId = max(array_keys($objects));

    $pdf .= "xref\n0 " . ($maxId + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";

    for ($id = 1; $id <= $maxId; $id++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
    }

    $pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R >>\n";
    $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

    return $pdf;
}

// Generate report
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_report'])) {

    if (!validReportDate($fromDate) || !validReportDate($toDate)) {
        $error = 'Please enter valid dates.';
    } elseif ($fromDate > $toDate) {
        $error = 'From date cannot be later than To date.';
    } elseif (!in_array($format, ['pdf', 'excel'], true)) {
        $error = 'Please select a valid export format.';
    } else {

        // Get transaction records
        $sql = "
            SELECT
                p.PAYMENT_ID,
                p.PAYMENT_DATETIME,
                p.PAYMENT_METHOD,
                p.PAYMENT_AMOUNT,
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
                    WHEN charge_context.BOOKING_COUNT > 1 THEN 'MULTIPLE'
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
            WHERE p.PAYMENT_DATETIME >= ?
              AND p.PAYMENT_DATETIME < DATE_ADD(?, INTERVAL 1 DAY)
            ORDER BY p.PAYMENT_DATETIME DESC, p.PAYMENT_ID DESC
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $fromDate, $toDate);
        $stmt->execute();

        $result = $stmt->get_result();

        $rows = [];

        $serviceNames = [
            'R' => 'Regular Cleaning',
            'D' => 'Deep Cleaning',
            'M' => 'Move-in/Move-out Cleaning',
            'MULTIPLE' => 'Multiple Services'
        ];

        $totalAmount = 0;

        while ($row = $result->fetch_assoc()) {
            $serviceType = $row['SERVICE_TYPE'] ?? '';

            $serviceDisplay = $serviceNames[$serviceType] ?? ($serviceType ?: '-');
            $row['SERVICE_DISPLAY'] = !empty($row['IS_REFUND'])
                ? '[REFUND] ' . $serviceDisplay
                : $serviceDisplay;

            $totalAmount += (float)$row['PAYMENT_AMOUNT'];
            $rows[] = $row;
        }

        $stmt->close();

        $periodLabels = [
            'day' => 'Daily',
            'week' => 'Weekly',
            'month' => 'Monthly'
        ];

        $periodLabel = $periodLabels[$period];
        $fromLabel = date('d M Y', strtotime($fromDate));
        $toLabel = date('d M Y', strtotime($toDate));

        // Excel export
        if ($format === 'excel') {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            header('Content-Type: text/csv; charset=utf-8');
            header(
                'Content-Disposition: attachment; filename="transaction_report_' .
                $fromDate . '_to_' . $toDate . '.csv"'
            );

            echo "\xEF\xBB\xBF";

            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Transaction ID',
                'Member Name',
                'Service',
                'Date & Time',
                'Payment Method',
                'Amount (RM)'
            ]);

            foreach ($rows as $row) {
                fputcsv($output, [
                    $row['PAYMENT_ID'],
                    $row['CUSTOMER_NAME'] ?? '-',
                    $row['SERVICE_DISPLAY'],
                    $row['PAYMENT_DATETIME'] ?? '-',
                    $row['PAYMENT_METHOD'] ?? '-',
                    number_format((float)$row['PAYMENT_AMOUNT'], 2, '.', '')
                ]);
            }

            fputcsv($output, []);
            fputcsv($output, ['Total Transactions', count($rows)]);
            fputcsv($output, ['Net Amount (RM)', number_format($totalAmount, 2, '.', '')]);

            fclose($output);
            exit;
        }

        // PDF export
        if ($format === 'pdf') {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $pdfBytes = buildSimplePdf(
                'Madam Housekeeping Company',
                "Transaction Report | {$periodLabel}: {$fromLabel} to {$toLabel}",
                'Total Transactions: ' . count($rows) .
                ' | Net Amount: RM ' . number_format($totalAmount, 2),
                $rows
            );

            header('Content-Type: application/pdf');
            header(
                'Content-Disposition: attachment; filename="transaction_report_' .
                $fromDate . '_to_' . $toDate . '.pdf"'
            );
            header('Content-Length: ' . strlen($pdfBytes));

            echo $pdfBytes;
            exit;
        }
    }
}
?>

<style>
    .ui15-wrap {
        max-width: 920px;
        margin: 0 auto;
        padding: 32px 16px 48px;
    }

    .ui15-header {
        text-align: center;
        margin-bottom: 28px;
    }

    .ui15-header h2 {
        font-size: 2.25rem;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .ui15-box {
        border: 1px solid #6c757d;
        border-radius: 28px;
        padding: 36px 44px;
        background: #ffffff;
    }

    .ui15-field {
        border: 1px solid #495057;
        border-radius: 8px;
        padding: 10px 14px;
    }

    @media (max-width: 576px) {
        .ui15-box {
            padding: 24px 18px;
        }
    }
</style>

<div class="ui15-wrap">

    <div class="ui15-header">
        <h2>Transaction Report</h2>
        <p class="text-muted mb-0">
            Generate a report from the available transaction records.
        </p>
    </div>

    <div class="ui15-box">

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/g01_wad_project/admin/reports.php">

            <div class="row g-4">

                <div class="col-12 col-md-6">
                    <label for="period" class="form-label fw-medium">
                        Report Period*
                    </label>

                    <select class="form-select ui15-field" id="period" name="period" required>
                        <option value="day" <?= $period === 'day' ? 'selected' : '' ?>>Daily</option>
                        <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>Weekly</option>
                        <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Monthly</option>
                    </select>
                </div>

                <div class="col-12 col-md-6">
                    <label for="from_date" class="form-label fw-medium">From*</label>
                    <input
                        type="date"
                        class="form-control ui15-field"
                        id="from_date"
                        name="from_date"
                        value="<?= htmlspecialchars($fromDate) ?>"
                        required
                    >
                </div>

                <div class="col-12 col-md-6">
                    <label for="to_date" class="form-label fw-medium">To*</label>
                    <input
                        type="date"
                        class="form-control ui15-field"
                        id="to_date"
                        name="to_date"
                        value="<?= htmlspecialchars($toDate) ?>"
                        required
                    >
                </div>

                <div class="col-12 col-md-6">
                    <label for="export_format" class="form-label fw-medium">
                        Export Format
                    </label>

                    <select class="form-select ui15-field" id="export_format" name="export_format" required>
                        <option value="pdf" <?= $format === 'pdf' ? 'selected' : '' ?>>PDF</option>
                        <option value="excel" <?= $format === 'excel' ? 'selected' : '' ?>>Excel</option>
                    </select>
                </div>

            </div>

            <div class="d-flex justify-content-end mt-4 pt-2">
                <button
                    type="submit"
                    name="generate_report"
                    value="1"
                    class="btn btn-secondary px-4 py-2"
                >
                    Generate Report
                </button>
            </div>

        </form>
    </div>
</div>

<script>
// Automatic Report Period Dates

document.addEventListener('DOMContentLoaded', function () {
    const period = document.getElementById('period');
    const fromDate = document.getElementById('from_date');
    const toDate = document.getElementById('to_date');

    if (!period || !fromDate || !toDate) return;

    function formatDate(date) {
        return date.getFullYear() + '-' +
            String(date.getMonth() + 1).padStart(2, '0') + '-' +
            String(date.getDate()).padStart(2, '0');
    }

    period.addEventListener('change', function () {
        const selectedDate = fromDate.value
            ? new Date(fromDate.value + 'T00:00:00')
            : new Date();

        let start = new Date(selectedDate);
        let end = new Date(selectedDate);

        if (period.value === 'day') {
            end = new Date(start);
        } 
        else if (period.value === 'week') {
            const difference = start.getDay() === 0 ? -6 : 1 - start.getDay();
            start.setDate(start.getDate() + difference);

            end = new Date(start);
            end.setDate(start.getDate() + 6);
        } 
        else if (period.value === 'month') {
            start = new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1);
            end = new Date(selectedDate.getFullYear(), selectedDate.getMonth() + 1, 0);
        }

        fromDate.value = formatDate(start);
        toDate.value = formatDate(end);
    });
});
</script>