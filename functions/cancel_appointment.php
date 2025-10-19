<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../components/db_connection.php'; 
include '../functions/login-checker.php'; 

// Ensure an appointment ID is provided and is a number
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../user/appointment_history.php?error=invalid_id");
    exit();
}

$appointment_id = intval($_GET['id']);
$current_user_id = $_SESSION['user_id'] ?? 0;

// Prepare the statement to update the appointment status to 'cancelled'
// We also verify that the appointment belongs to the current user for security
$sql = "UPDATE appointments SET status = 'cancelled' WHERE appointment_id = ? AND user_id = ? AND status = 'pending'";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    // Handle SQL prepare error
    header("Location: ../user/appointment_history.php?error=db_error");
    exit();
}

$stmt->bind_param("ii", $appointment_id, $current_user_id);

// Execute the update
if ($stmt->execute()) {
    // Check if any row was actually affected
    if ($stmt->affected_rows > 0) {
        // Redirect back to the history page with a success message
        header("Location: ../user/appointment_history.php?status=cancelled");
    } else {
        // Redirect back with an error if no rows were updated
        // (e.g., appointment not found, not owned by user, or not in 'pending' state)
        header("Location: ../user/appointment_history.php?error=not_cancellable");
    }
} else {
    // Handle execution error
    header("Location: ../user/appointment_history.php?error=update_failed");
}

$stmt->close();
$conn->close();

exit();
?>