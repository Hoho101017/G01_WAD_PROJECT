<?php

// MAIN PAGE CONTROLLER

// START PHP SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

<<<<<<< HEAD
// GET REQUESTED PAGE
$page = $_GET['page'] ?? 'home';

// PROCESS LOGIN BEFORE HTML OUTPUT
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/shared/login.php';
    exit();
}
=======
//IDENTIFY CURRENT USER
>>>>>>> 50197657eb83d36c0251969d7725eb3031400728

// IDENTIFY CURRENT USER
$loggedIn = isset($_SESSION['admin_id']) || isset($_SESSION['user_id']);

$userRole = $loggedIn
    ? strtolower($_SESSION['role'] ?? 'public')
    : 'public';


// Default page is Home
// Services (Temporary Testing)
<<<<<<< HEAD
$page = $_GET['page'] ?? 'home';
=======
$page = $_GET['page'] ?? 'services';
>>>>>>> 50197657eb83d36c0251969d7725eb3031400728


// DEFINE AVAILABLE PAGES

$pages = [

    // PUBLIC USER AND MEMBERS PAGES


    'home' => [
        'file' => 'shared/home.php',
        'role' => 'public',
        'title' => 'Home'
    ],

    'login' => [
        'file' => 'shared/login.php',
        'role' => 'public',
        'title' => 'Login'
    ],

    'signup' => [
        'file' => 'shared/signup.php',
        'role' => 'public',
        'title' => 'Sign Up'
    ],

    'services' => [
        'file' => 'shared/services.php',
        'role' => 'public',
        'title' => 'Our Services'
    ],

    'booking' => [
        'file' => 'shared/booking.php',
        'role' => 'public',
        'title' => 'Booking'
    ],

    'cart' => [
        'file' => 'shared/cart.php',
        'role' => 'public',
        'title' => 'Shopping Cart'
    ],

    'contact_us' => [
        'file' => 'shared/contact_us.php',
        'role' => 'public',
        'title' => 'Contact Us'
    ],


    // REGISTERED MEMBER PAGES

    'profile' => [
        'file' => 'member/profile.php',
        'role' => 'member',
        'title' => 'My Profile'
    ],

    'checkout' => [
        'file' => 'member/checkout.php',
        'role' => 'member',
        'title' => 'Checkout'
    ],

    'order_history' => [
        'file' => 'member/order_history.php',
        'role' => 'member',
        'title' => 'Order History'
    ],

    'receipt' => [
        'file' => 'member/receipt.php',
        'role' => 'member',
        'title' => 'Payment Receipt'
    ],


    // ADMINISTRATOR PAGES

    'dashboard' => [
        'file' => 'admin/dashboard.php',
        'role' => 'admin',
        'title' => 'Administrator Dashboard'
    ],

    'members' => [
        'file' => 'admin/members.php',
        'role' => 'admin',
        'title' => 'Member Management'
    ],

    'booking_management' => [
        'file' => 'admin/booking_management.php',
        'role' => 'admin',
        'title' => 'Booking Management'
    ],

    'transactions' => [
        'file' => 'admin/transactions.php',
        'role' => 'admin',
        'title' => 'Transaction Management'
    ],

    'reports' => [
        'file' => 'admin/reports.php',
        'role' => 'admin',
        'title' => 'Reports'
    ]

];



// VALIDATE REQUESTED PAGE


if (!array_key_exists($page, $pages)) {

    http_response_code(404);
    $page = null;
}


// CHECK USER AUTHORIZATION


if ($page !== null) {

    $requiredRole = $pages[$page]['role'];

    // Member-only pages
    if ($requiredRole === 'member') {

        if (!$loggedIn) {

            header("Location: index.php?page=login");
            exit();
        }

        if ($userRole !== 'member') {

            http_response_code(403);
            $page = null;
        }
    }


    // Administrator pages
    elseif ($requiredRole === 'admin') {

        if (!$loggedIn) {

            header("Location: index.php?page=login");
            exit();
        }

        if ($userRole !== 'admin') {

            http_response_code(403);
            $page = null;
        }
    }
}



// SET PAGE TITLE


$pageTitle = ($page !== null)
    ? $pages[$page]['title']
    : 'Access Denied';


// SELECT HEADER (NAVIGATION BAR) BASED ON USER ROLE

if ($userRole === 'admin') {

    $headerFile = 'includes/admin_header.php';
} else {

    $headerFile = 'includes/header.php';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($pageTitle); ?>
        | Madam Housekeeping Service
    </title>


    <!-- Bootstrap 5 CSS -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
        rel="stylesheet">


    <!-- Custom CSS -->

    <link rel="stylesheet" href="assets/css/style.css">

</head>


<body>

    <!--HEADER AND NAVIGATION-->
    <?php include $headerFile; ?>


    <!--MAIN PAGE CONTENT-->
    <main class="container-fluid mt-4 mb-4">

        <?php

        if ($page !== null) {

            // Include the selected page content
            include $pages[$page]['file'];
        } else {

            // Display error message
        ?>

            <div class="container text-center mt-5">

                <h2>Access Denied</h2>

                <p>
                    The requested page does not exist
                    or you do not have permission to access it.
                </p>

                <a href="index.php?page=home"
                    class="btn btn-success">

                    Back to Home

                </a>

            </div>

        <?php

        }

        ?>

    </main>


    <!--FOOTER-->

    <?php include 'includes/footer.php'; ?>


    <!--JAVASCRIPT-->
    <!--Bootstrap 5 JavaScript-->

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js">
    </script>


    <!--Custom JavaScript-->
    <script src="assets/js/script.js"></script>

    <!--Load chart script for admin dashboard-->
    <?php if ($page === 'dashboard'): ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.1/chart.min.js"></script>
        <script src="assets/js/bookings-by-service-chart.js"></script>
        <script src="assets/js/bookings-week-chart.js"></script>
    <?php endif; ?>



</body>

</html>