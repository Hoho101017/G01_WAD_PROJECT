
<!-- Top navigation bar -->

<?php
$loggedIn = isset($_SESSION['user_id']);
$role = $_SESSION['role'] ?? 'public';
?>

<nav class="navbar navbar-expand-lg navbar-dark main-navbar">
    <div class="container-fluid">

        <!-- Company Logo / Brand -->
        <a class="navbar-brand fw-bold" href="index.php?page=home">
            Madam Housekeeping Company
        </a>

        <!-- Hamburger Button: Mobile / Tablet -->
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarContent"
                aria-controls="navbarContent"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>

        </button>

        <!-- Navigation Links -->
        <div class="collapse navbar-collapse" id="navbarContent">

            <div class="navbar-nav ms-auto">

                <a class="nav-link" href="index.php?page=home">
                    Home
                </a>

                <a class="nav-link" href="index.php?page=services">
                    Services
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

                    <a class="nav-link"
                       onclick="return confirm('Are you sure you want to log out?');"
                       href="/G01_WAD_PROJECT/shared/logout.php">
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

    </div>
</nav>
