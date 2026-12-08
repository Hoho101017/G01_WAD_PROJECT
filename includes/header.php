<!--Temporary & draft-->
<!--Top navigation bar-->

<?php
$loggedIn = isset($_SESSION['user_id']);
$role = $_SESSION['role'] ?? 'public';
?>

<nav class="navbar navbar-expand-lg navbar-dark main-navbar">
    <div class="container">

        <a class="navbar-brand fw-bold" href="index.php?page=home">
            Madam Housekeeping Company
        </a>

        <div class="navbar-nav ms-auto">

            <a class="nav-link" href="index.php?page=home">
                Home
            </a>

            <a class="nav-link" href="index.php?page=services">
                Services
            </a>

            <a class="nav-link" href="index.php?page=booking">
                Booking
            </a>

            <a class="nav-link" href="index.php?page=cart">
                Cart
            </a>

            <a class="nav-link" href="index.php?page=contact_us">
                Contact Us
            </a>

            <?php if ($role === 'member' && $loggedIn): ?>

                <a class="nav-link" href="index.php?page=profile">
                    My Profile
                </a>

                <a class="nav-link" href="index.php?page=order_history">
                    Order History
                </a>

                <a class="nav-link" href="logout.php">
                    Logout
                </a>

            <?php elseif ($role === 'public'): ?>

                <a class="nav-link" href="index.php?page=login">
                    Login
                </a>

                <a class="nav-link" href="index.php?page=signup">
                    Sign Up
                </a>

            <?php endif; ?>

        </div>
    </div>
</nav>
