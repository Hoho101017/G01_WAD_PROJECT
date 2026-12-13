<?php

define ('APP_ENTRY', true); // prevent direct access to member profile

// MAIN PAGE CONTROLLER

// START PHP SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ob_start();

// DATABASE CONNECTION
require_once __DIR__ . '/includes/db_connect.php';

// TRACK PUBLIC VISITOR
if (
    !isset($_SESSION['guest_id']) &&
    !isset($_SESSION['user_id']) &&
    !isset($_SESSION['admin_id'])
) {

    // Generate a unique 20-character Guest ID
    $guestId = bin2hex(random_bytes(10));

    // Insert visitor information into database
    $stmt = $conn->prepare("
        INSERT INTO public_user (GUEST_ID, ENTERED_AT)
        VALUES (?, NOW())
    ");

    $stmt->bind_param("s", $guestId);
    $stmt->execute();

    $stmt->close();

    // Store Guest ID in Session
    $_SESSION['guest_id'] = $guestId;
}

// IDENTIFY CURRENT USER
$loggedIn = isset($_SESSION['admin_id']) || isset($_SESSION['user_id']);

$userRole = $loggedIn
    ? strtolower($_SESSION['role'] ?? 'public')
    : 'public';


// Default page is Home
$page = $_GET['page'] ?? 'home';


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

    'password_reset' => [
        'file' => 'shared/password_reset.php',
        'role' => 'public',
        'title' => 'Reset Password'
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

    'edit_profile' => [
        'file' => 'member/edit_profile.php',
        'role' => 'member',
        'title' => 'Edit Profile'
    ],

    'change_password' => [
        'file' => 'member/change_password.php',
        'role' => 'member',
        'title' => 'Change Password'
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

    'service_management' => [
        'file' => 'admin/service_management.php',
        'role' => 'admin',
        'title' => 'Service Management'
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

    <link
        rel="stylesheet"
        href="assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/assets/css/style.css'); ?>">

    <!-- Signup Page CSS -->
    <?php if (in_array($page, ['signup', 'password_reset'], true)): ?>

        <link rel="stylesheet"
            href="/G01_WAD_PROJECT/assets/css/sign_up.css?v=3">

    <?php endif; ?>
    <!-- Booking Page CSS -->
    <?php if ($page === 'booking'): ?>

        <link rel="stylesheet"
            href="/G01_WAD_PROJECT/assets/css/booking.css?v=1">

    <?php endif; ?>
    
    <!-- Login Page CSS -->
    <?php if ($page === 'login'): ?>

        <link rel="stylesheet"
            href="/G01_WAD_PROJECT/assets/css/login.css?v=2">

    <?php endif; ?>

    <!-- Profile Page CSS -->
     <?php if (in_array($page, ['profile', 'edit_profile', 'change_password'], true)): ?>
        <link rel="stylesheet" href="assets/css/profile.css?v=2">
    <?php endif; ?>

    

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
   
       <!--JS for Signup Page-->
            <?php if ($page === 'signup'): ?>

            <script src="/G01_WAD_PROJECT/assets/js/sign_up.js?v=4" defer></script>

        <?php endif; ?>

            <?php if ($page === 'booking'): ?>
                <script src="assets/js/booking.js?v=<?php echo filemtime(__DIR__ . '/assets/js/booking.js'); ?>" defer></script>
            <?php endif; ?>

            <?php if ($page === 'password_reset'): ?>

                <script src="/G01_WAD_PROJECT/assets/js/password_reset.js?v=3" defer></script>

            <?php endif; ?>

    <!--Load chart script for admin dashboard-->
    <?php if ($page === 'dashboard'): ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.1/chart.min.js"></script>
        <script src="assets/js/bookings-by-service-chart.js?v=2"></script>
        <script src="assets/js/bookings-week-chart.js"></script>
    <?php endif; ?>

    <!--Javascript for cart page-->
    <?php if ($page === 'cart'): ?>
        <script src="assets/js/cart_function.js?v=1"></script>
    <?php endif; ?>

    <!--Javascript for services page-->
    <?php if ($page === 'services'): ?>
        <script src="assets/js/services_function.js"></script>
    <?php endif; ?>

</body>

</html>