<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../user/login.php"); 
    exit();
}

// Check if a donation ID is provided in the URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../user/donation_history.php?error=invalid_id");
    exit();
}

$donation_id = $_GET['id'];
$current_user_id = $_SESSION['user_id'];

// *** SECURITY CHECK ***
// Verify that the donation belongs to the currently logged-in user before cancelling.
$sql_verify = "SELECT user_id FROM donations WHERE donation_id = ? AND user_id = ?";
$stmt_verify = $conn->prepare($sql_verify);
$stmt_verify->bind_param("ii", $donation_id, $current_user_id);
$stmt_verify->execute();
$result_verify = $stmt_verify->get_result();

if ($result_verify->num_rows == 1) {
    // Verification successful. Proceed with update.
    $sql_update = "UPDATE donations SET status = 'canceled' WHERE donation_id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("i", $donation_id);
    
    if ($stmt_update->execute()) {
        header("Location: ../user/donation_history.php?status=cancelled");
    } else {
        header("Location: ../user/donation_history.php?error=update_failed");
    }
    $stmt_update->close();

} else {
    // Verification failed. Donation does not exist or does not belong to the user.
    header("Location: ../user/donation_history.php?error=unauthorized");
}

$stmt_verify->close();
$conn->close();
exit();