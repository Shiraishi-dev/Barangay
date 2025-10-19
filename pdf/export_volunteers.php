<?php
// 1. SETUP & DATA FETCHING
// ===================================

require '../components/fetch_accept_volunteers.php'; 
require 'fpdf.php';

// --- YOU MUST FETCH YOUR EVENT DETAILS HERE ---
// For example, you would run a query like:
// $event_id = $_GET['event_id'];
// $stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
// $stmt->bind_param("i", $event_id);
// $stmt->execute();
// $event_result = $stmt->get_result();
// $event = $event_result->fetch_assoc();
// For this example, we'll use placeholder data:
$event = [
    'title' => 'Anti-Drug Campaign / Peace and Order Forums',
    'start_date' => '2025-10-25 09:00:00',
    'end_date' => '2025-10-25 17:00:00',
    'details' => 'A full-day event focused on community awareness and engagement. Includes talks from local law enforcement, community leaders, and recovered individuals. The goal is to promote a safe and drug-free environment.'
];


// 2. PDF GENERATION
// ===================================

if ($volunteers_result && $volunteers_result->num_rows > 0) {

    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->AddPage();

    // ===================================
    // ## PDF Header Section (NEW CODE) ##
    // ===================================

    // Main Event Title
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, $event['title'], 0, 1, 'C');
    $pdf->Ln(5);

    // Subtitle
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 10, 'List of Accepted Volunteers', 0, 1, 'C');
    $pdf->Ln(10);

    // Event Details
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(30, 8, 'Start Date:', 0, 0);
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 8, date("F j, Y, g:i a", strtotime($event['start_date'])), 0, 1);

    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(30, 8, 'End Date:', 0, 0);
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 8, date("F j, Y, g:i a", strtotime($event['end_date'])), 0, 1);

    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(30, 8, 'Event Details:', 0, 0);
    $pdf->SetFont('Arial', '', 11);
    // Use MultiCell for details in case it's a long description
    $pdf->MultiCell(0, 8, $event['details'], 0, 1);
    $pdf->Ln(10); // Add space before the table

    // ===================================
    // ## Table Section (EXISTING CODE) ##
    // ===================================

    // Define Table Header
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(25, 10, 'ID Number', 1, 0, 'C', true);
    $pdf->Cell(45, 10, 'Name', 1, 0, 'C', true);
    $pdf->Cell(60, 10, 'Address', 1, 0, 'C', true);
    $pdf->Cell(35, 10, 'Phone Number', 1, 0, 'C', true);
    $pdf->Cell(70, 10, 'Reason for Joining', 1, 0, 'C', true);
    $pdf->Cell(42, 10, 'Joined Date', 1, 1, 'C', true);

    // Set Font for data
    $pdf->SetFont('Arial', '', 9);

    // Loop through the data and add rows
    while ($volunteer = $volunteers_result->fetch_assoc()) {
        if ($volunteer['status'] === 'accepted') {
            $pdf->Cell(25, 10, $volunteer['user_id'], 1);
            $pdf->Cell(45, 10, $volunteer['first_name'] . ' ' . $volunteer['last_name'], 1);
            $pdf->Cell(60, 10, $volunteer['address'], 1);
            $pdf->Cell(35, 10, $volunteer['phone_number'] ?? 'N/A', 1);
            $pdf->Cell(70, 10, $volunteer['reason'] ?? 'N/A', 1);
            $pdf->Cell(42, 10, date("M d, Y H:i", strtotime($volunteer['joined_at'])), 1, 1);
        }
    }

    // 3. OUTPUT THE PDF
    // ===================================
    $pdf->Output('D', 'accepted_volunteers.pdf');

} else {
    echo "No accepted volunteers found to export.";
}
?>