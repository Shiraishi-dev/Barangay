<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// IMPROVEMENT: Use require_once for critical files.
require_once 'db_connection.php';

// 1. Check if the form was submitted via POST method
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../user/donation_form.php");
    exit();
}

// 2. Retrieve and Sanitize Form Data
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$event_id = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
// CHANGED: Replaced deprecated FILTER_SANITIZE_STRING
$item_description = trim(filter_input(INPUT_POST, 'item_description', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
$delivery_date = trim(filter_input(INPUT_POST, 'delivery_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS));


// 3. Validate the Data
if (!$user_id || !$event_id || empty($item_description) || empty($delivery_date)) {
    // IMPROVEMENT: Redirect back with a user-friendly error message instead of die().
    $_SESSION['error_message'] = "All fields are required. Please fill out the form completely.";
    header("Location: ../pages/donation_form.php");
    exit();
}

$delivery_timestamp = strtotime($delivery_date);
$current_timestamp = strtotime('today'); // strtotime('today') is efficient for this check

if ($delivery_timestamp === false || $delivery_timestamp < $current_timestamp) {
    // IMPROVEMENT: Redirect back with a specific error.
    $_SESSION['error_message'] = "The selected delivery date is invalid or in the past. Please choose a valid date.";
    header("Location: ../pages/donation_form.php");
    exit();
}

// 4. Prepare and Execute the Database Insertion
$sql = "INSERT INTO donations (user_id, event_id, donation_type, item_description, delivery_date, status, donation_date) 
        VALUES (?, ?, 'Material', ?, ?, 'Scheduled', NOW())";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    // This is a developer error, so die() is acceptable here.
    die("Error preparing the database statement: " . $conn->error);
}

$stmt->bind_param("iiss", $user_id, $event_id, $item_description, $delivery_date);

// 5. Provide Feedback to the User
if ($stmt->execute()) {
    // Success! Set a success message.
    $_SESSION['message'] = "Your material donation has been successfully scheduled! Thank you for your generosity.";
    
    // CHANGED: Redirect path made consistent with previous examples.
    header("Location: ../user/donation_history.php");
    exit();
} else {
    // IMPROVEMENT: Redirect with a generic error for database issues.
    $_SESSION['error_message'] = "We could not process your request at this time. Please try again later.";
    header("Location: ../user/donation_form.php");
    exit();
}

// These lines are now unreachable but are good practice to keep.
$stmt->close();
$conn->close();
?>