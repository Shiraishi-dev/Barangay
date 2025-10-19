<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Include necessary files and check for user login
require_once 'db_connection.php';
require_once '../functions/login-checker.php'; // Ensures the user is logged in

$current_user_id = $_SESSION['user_id'] ?? 0;

// 2. Get the Donation ID from the URL
// We use filter_input to safely get the ID as an integer.
$donation_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// 3. Validate the input
// If no ID is provided or the user is not logged in, redirect them.
if (!$donation_id || $current_user_id === 0) {
    header("Location: ../user/donation_history.php");
    exit();
}

// 4. Prepare the SQL statement to update the donation status
// SECURITY: The WHERE clause is critical. It ensures two things:
// a) The donation_id matches the one from the URL.
// b) The user_id matches the currently logged-in user. This prevents a user from canceling someone else's donation.
$sql = "UPDATE donations 
        SET status = 'Canceled' 
        WHERE donation_id = ? AND user_id = ?";

$stmt = $conn->prepare($sql);

// Check for SQL errors during preparation
if ($stmt === false) {
    die("Error preparing the database statement: " . $conn->error);
}

// Bind the donation ID and the user ID to the statement
$stmt->bind_param("ii", $donation_id, $current_user_id);

// 5. Execute the update and redirect the user
if ($stmt->execute()) {
    // If the update was successful, set a success message
    $_SESSION['message'] = "Your scheduled donation has been successfully canceled.";
} else {
    // If there was an error, set an error message
    $_SESSION['error_message'] = "We could not cancel the donation at this time. Please try again.";
}

// Redirect back to the donation history page to show the result
header("Location: ../user/donation_history.php");
exit();

// Close the statement and connection
$stmt->close();
$conn->close();
?>