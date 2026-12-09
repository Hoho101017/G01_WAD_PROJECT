<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    !isset($_SESSION['admin_id']) ||
    ($_SESSION['user_type'] ?? '') !== 'admin'
) {
    header("Location: /G01_WAD_PROJECT/shared/login.php");
    exit();
}

?>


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
            <h4><b>Booking </b></h4>
            <p class="text-muted">Add, view, update and delete housekeeping services</p>
            <button type="button" class="btn-secondary-rounded">Manage Bookings</button>
        </div>
    </div>
    <div class="dashboard-card">
        <img src="assets/images/members-icon.png" class="dashboard-icon" alt="Members">
        <div class="dashboard-card-container">
            <h4><b>Registered Members </b></h4>
            <p class="text-muted">View and Search Members Accounts</p>
            <button type="button" class="btn-secondary-rounded">Manage Members</button>
        </div>
    </div>
    <div class="dashboard-card">
        <img src="assets/images/transaction-summary.png" class="dashboard-icon" alt="Booking">
        <div class="dashboard-card-container">
            <h4><b>Transaction Summary </b></h4>
            <p class="text-muted">View and Download Transaction Report</p>
            <button type="button" class="btn-secondary-rounded">View Transaction</button>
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
            <h4><b>Total Members</b></h4>
            <h3><b></b></h3>
        </div>
    </div>
    <div class="dashboard-card">
        <div class="dashboard-card-container">
            <h4><b>Total Members</b></h4>
            <h3><b></b></h3>
        </div>
    </div>
    <div class="dashboard-card">
        <div class="dashboard-card-container">
            <h4><b>Total Members</b></h4>
            <h3><b></b></h3>
        </div>
    </div>
</div>

