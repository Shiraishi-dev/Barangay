<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db_connection.php';

// Check if the form was submitted via POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/donation_form.php");
    exit();
}

// --- Retrieve and Sanitize Data ---
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$event_id = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
$reference_number = trim(filter_input(INPUT_POST, 'reference_number', FILTER_SANITIZE_STRING));

// Basic validation
if (!$user_id || !$event_id || empty($reference_number) || !isset($_FILES['receipt_image']) || $_FILES['receipt_image']['error'] == UPLOAD_ERR_NO_FILE) {
    die("Error: All fields are required, including the receipt image.");
}

// --- File Upload Handling ---
$receipt_image = $_FILES['receipt_image'];
$upload_dir = '../uploads/receipts/';

// Create directory if it doesn't exist
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0775, true)) {
        die("Failed to create upload directory.");
    }
}

// Check for upload errors
if ($receipt_image['error'] !== UPLOAD_ERR_OK) {
    die("Error uploading file. Code: " . $receipt_image['error']);
}

// Check file size (e.g., 5MB limit)
if ($receipt_image['size'] > 5 * 1024 * 1024) {
    die("Error: File size is too large. Maximum is 5MB.");
}

// Check file type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($finfo, $receipt_image['tmp_name']);
$allowed_mime_types = ['image/jpeg', 'image/png', 'image/jpg'];
if (!in_array($mime_type, $allowed_mime_types)) {
    die("Error: Invalid file type. Only JPG, JPEG, and PNG are allowed.");
}
finfo_close($finfo);

// Create a unique filename to prevent overwriting
$file_extension = pathinfo($receipt_image["name"], PATHINFO_EXTENSION);
$unique_filename = "receipt_" . $user_id . "_" . time() . "." . $file_extension;
$target_file_path = $upload_dir . $unique_filename;

// Move the uploaded file to the target directory
if (move_uploaded_file($receipt_image["tmp_name"], $target_file_path)) {
    
    // --- Database Insertion ---
    // The amount is set to 0 and status is 'Pending Confirmation'. An admin will verify the receipt and update these fields.
    $sql = "INSERT INTO donations (user_id, event_id, donation_type, amount, reference_number, receipt_path, status, donation_date) VALUES (?, ?, 'Monetary', 0.00, ?, ?, 'Pending Confirmation', NOW())";
    
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }
    
    // Note: The receipt path is stored relative to the project root
    $stmt->bind_param("iiss", $user_id, $event_id, $reference_number, $target_file_path);
    
    if ($stmt->execute()) {
        // Success
        $_SESSION['message'] = "Your donation confirmation has been submitted successfully! Please wait for an admin to verify it.";
        header("Location: ../user/donation_history.php");
        exit();
    } else {
        // Database insert error
        // Optional: Delete the uploaded file if DB insert fails
        unlink($target_file_path);
        die("Error submitting donation: " . $stmt->error);
    }

    $stmt->close();
    
} else {
    // File move error
    die("Sorry, there was an error uploading your receipt.");
}

$conn->close();
?>