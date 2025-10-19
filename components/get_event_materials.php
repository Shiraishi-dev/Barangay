<?php
// Set the content type to JSON so the browser knows how to handle the response
header('Content-Type: application/json');

include 'db_connection.php';

// Check if an event_id is provided in the request
if (!isset($_GET['event_id']) || !is_numeric($_GET['event_id'])) {
    // If not, return an empty JSON array and stop the script
    echo json_encode([]);
    exit();
}

$eventId = intval($_GET['event_id']);
$materials = [];

// Prepare the SQL statement to prevent SQL injection
$sql = "SELECT donation_materials FROM events WHERE event_id = ?";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $result = $stmt->get_result();

    // Fetch all materials into an array
    while ($row = $result->fetch_assoc()) {
        $materials[] = $row;
    }
    $stmt->close();
}

// Encode the array of materials into JSON and output it
echo json_encode($materials);

$conn->close();
?>