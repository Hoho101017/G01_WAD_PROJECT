
<?php

require_once 'includes/db_connect.php';

$email = '104763@siswa.unimas.my';
$password = 'Hong@427';

$stmt = $conn->prepare(
    "SELECT CUSTOMER_ID, CUSTOMER_PASSWORD
     FROM registered_member
     WHERE CUSTOMER_EMAIL = ?"
);

$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo "RESULT 1: USER NOT FOUND";
} else {
    echo "RESULT 1: USER FOUND<br>";

    if (password_verify($password, $user['CUSTOMER_PASSWORD'])) {
        echo "RESULT 2: PASSWORD MATCH";
    } else {
        echo "RESULT 2: PASSWORD DOES NOT MATCH";
    }
}

$stmt->close();
$conn->close();

?>
