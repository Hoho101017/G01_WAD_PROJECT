
<?php

//Administrator navigation bar

//Check administrator login
$loggedIn = isset($_SESSION['admin_id']);
$role = $_SESSION['role'] ?? '';

// Only display admin navigation for administrator
if ($loggedIn && $role === 'admin'):
?>

<nav class="navbar navbar-expand-lg navbar-dark main-navbar">

    <div class="container-fluid">

        <a class="navbar-brand fw-bold"
           href="index.php?page=dashboard">

            Madam Housekeeping Company

        </a>


        <!--Mobile Navigation Toggle-->
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#adminNavbar"
                aria-controls="adminNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>

        </button>


        <!--Navigation Links-->
        <div class="collapse navbar-collapse" id="adminNavbar">

            <div class="navbar-nav ms-auto">

                <!-- Dashboard -->
                <a class="nav-link"
                   href="index.php?page=dashboard">

                    Dashboard

                </a>


                <!--Member Management-->
                <a class="nav-link"
                   href="index.php?page=members">

                    Members

                </a>


                <!--Booking Management-->
                <a class="nav-link"
                   href="index.php?page=booking_management">

                    Bookings

                </a>


                <!--Service Management-->
                <a class="nav-link"
                   href="index.php?page=service_management">

                    Services

                </a>


                <!-- Transaction Management -->
                <a class="nav-link"
                   href="index.php?page=transactions">

                    Transactions

                </a>


                <!-- Reports -->
                <a class="nav-link"
                   href="index.php?page=reports">

                    Reports

                </a>


                <!-- Logout -->
                <a class="nav-link"
                   href="shared/logout.php"
                   onclick="return confirm('Are you sure you want to log out?');">

                    Logout

                </a>

            </div>

        </div>

    </div>

</nav>

<?php endif; ?>
