
<?php

//Administrator navigation bar

//Check administrator login
$loggedIn = isset($_SESSION['admin_id']);
$role = $_SESSION['role'] ?? '';

// Only display admin navigation for administrator
if ($loggedIn && $role === 'admin'):
?>

<nav class="navbar navbar-expand-lg navbar-dark"
     style="background-color: #0284C7;">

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

            <ul class="navbar-nav ms-auto">

                <!-- Dashboard -->
                <li class="nav-item">

                    <a class="nav-link"
                       href="index.php?page=dashboard">

                        Dashboard

                    </a>

                </li>


                <!--Member Management-->
                <li class="nav-item">

                    <a class="nav-link"
                       href="index.php?page=members">

                        Members

                    </a>

                </li>

                <!--Booking Management-->
                <li class="nav-item">

                    <a class="nav-link"
                       href="index.php?page=booking_management">

                        Bookings

                    </a>

                </li>

                <!--Service Management-->
                <li class="nav-item">

                    <a class="nav-link"
                       href="index.php?page=service_management">

                        Services

                    </a>

                </li>


                <!-- Transaction Management -->
                <li class="nav-item">

                    <a class="nav-link"
                       href="index.php?page=transactions">

                        Transactions

                    </a>

                </li>


                <!-- Reports -->
                <li class="nav-item">

                    <a class="nav-link"
                       href="index.php?page=reports">

                        Reports

                    </a>

                </li>


                <!-- Logout -->
                <li class="nav-item">

                    <a class="nav-link"
                       href="shared/logout.php"
                       onclick="return confirm('Are you sure you want to log out?');">

                        Logout

                    </a>

                </li>

            </ul>

        </div>

    </div>

</nav>

<?php endif; ?>
