<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db_connect.php';

$sql1 = "
    SELECT
        (SELECT COUNT(DISTINCT GUEST_ID) FROM public_user) AS total_visitors,
        (SELECT COUNT(DISTINCT CUSTOMER_ID) FROM registered_member) AS total_members,
        (SELECT COUNT(DISTINCT SERVICE_ID) FROM cleaning_service) AS total_services,
        (SELECT COUNT(DISTINCT BOOKING_ID)
         FROM booking
         WHERE BOOKING_DATE = CURRENT_DATE()) AS total_bookings_today
";
$result1 = mysqli_query($conn, $sql1);

if (!$result1) {
    die('Query failed: ' . mysqli_error($conn));
}

$row1 = mysqli_fetch_assoc($result1);

$total_visitors = $row1['total_visitors'];
$total_members = $row1['total_members'];
$total_services = $row1['total_services'];
$total_bookings_today = $row1['total_bookings_today'];

//PIE CHART (Booking by Service Type)
$sql2 = "
    SELECT cs.SERVICE_TYPE AS service_type, COUNT(b.BOOKING_ID) AS booking_count
    FROM cleaning_service AS cs
    LEFT JOIN booking AS b
    ON cs.SERVICE_ID = b.SERVICE_ID
    GROUP BY cs.SERVICE_TYPE
    ORDER BY cs.SERVICE_TYPE;
";
$result2 = mysqli_query($conn, $sql2);
if (!$result2) {
    die('Query failed: ' . mysqli_error($conn));
}
$count_bookings_by_service = []; //array for data
$label_piechart = []; //array for label

if (mysqli_num_rows($result2) > 0) {
    while ($row2 = mysqli_fetch_array($result2)) {
        $count_bookings_by_service[] = (int) $row2['booking_count'];
        $label_piechart[] = $row2['service_type'];
    }
    // Free result
    mysqli_free_result($result2);
} else {
    echo "No records matching your query were found.";
}

//BAR CHART (Booking-week)
$sql3 = "SELECT BOOKING_DATE AS booking_day, COUNT(*) AS booking_count
    FROM booking
    WHERE BOOKING_DATE BETWEEN CURDATE() - INTERVAL 6 DAY AND CURDATE()
    GROUP BY BOOKING_DATE
    ORDER BY BOOKING_DATE
";

$result3 = mysqli_query($conn, $sql3);
if (!$result3) {
    die('Query failed: ' . mysqli_error($conn));
}
$label_barchart = [];
$count_bookings_week = [];

if (mysqli_num_rows($result3) > 0) {
    while ($row3 = mysqli_fetch_assoc($result3)) {
        $label_barchart[] = $row3['booking_day'];
        $count_bookings_week[] = (int) $row3['booking_count'];
    }
    // Free result
    mysqli_free_result($result3);
} else {
    echo "No records matching your query were found.";
}
//close connection
mysqli_close($conn);

?>

<script>
    window.bookingsByServiceChartData = {
        labels: <?= json_encode($label_piechart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        counts: <?= json_encode($count_bookings_by_service, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
    };
    window.bookingsWeekChartData = {
        labels: <?= json_encode($label_barchart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        counts: <?= json_encode($count_bookings_week, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
    };
</script>


<div class="center-justification">
    <h2 class="fw-bold">Administrator Dashboard</h2>
    <p class="text-muted">
        Welcome back, Ms Voon! Choose what to manage.
    </p>
</div>
<div class="dashboard-cards">
    <div class="dashboard-card">
        <img src="assets/images/booking-icon.png" class="dashboard-icon" alt="Booking">
        <div class="dashboard-card-container">
            <h4><b>Service </b></h4>
            <p class="text-muted">Add, view, update and delete housekeeping services</p>
            <a href="index.php?page=service_management" class="btn-secondary-rounded">Manage Services</a>
        </div>
    </div>
    <div class="dashboard-card">
        <img src="assets/images/members-icon.png" class="dashboard-icon" alt="Members">
        <div class="dashboard-card-container">
            <h4><b>Registered Members </b></h4>
            <p class="text-muted">View and Search Members Accounts</p>
            <a href="index.php?page=members" class="btn-secondary-rounded">Manage Members</a>
        </div>
    </div>
    <div class="dashboard-card">
        <img src="assets/images/transaction-summary.png" class="dashboard-icon" alt="Booking">
        <div class="dashboard-card-container">
            <h4><b>Transaction Summary </b></h4>
            <p class="text-muted">View and Download Transaction Report</p>
            <a href="index.php?page=reports" class="btn-secondary-rounded">View Transaction Report</a>
        </div>
    </div>
</div>
<p></p>
<p></p>
<div class="center-justification" padding="12px">
    <h3 class="fw-bold">Quick Overview</h3>
</div>


<div class="dashboard-cards">
    <div class="dashboard-card">
        <div class="dashboard-card-container">
            <h5><b>Total Members</b></h5>
            <h1 class="center-justification"><b><?php echo $total_members ?></b></h1>
        </div>
        <div class="dashboard-card-container">
            <h5><b>Total Visitors</b></h5>
            <h1 class="center-justification"><b><?php echo $total_visitors ?></b></h1>
        </div>
    </div>
    <div class="dashboard-card">
        <div class="dashboard-card-container">
            <h5><b>Active Services</b></h5>
            <h1 class="center-justification"><b><?php echo $total_services ?></b></h1>
            <canvas id="chartBookingsByService"></canvas>

        </div>
    </div>
    <div class="dashboard-card">
        <div class="dashboard-card-container">
            <h5><b>Total Bookings Today</b></h5>
            <h1 class="center-justification"><b><?php echo $total_bookings_today ?></b></h1>
        </div>
        <div class="dashboard-card-container">
            <h5><b>Total Bookings (Past Week)</b></h5>
            <canvas id="chartBookingsWeek"></canvas>
        </div>
    </div>
</div>

