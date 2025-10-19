<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Use require_once for critical files
require_once '../components/db_connection.php';
require_once '../functions/login-checker.php';

$current_user_id = $_SESSION['user_id'] ?? 0;

// Fetch user's info for the sidebar
$user_info_sql = "SELECT first_name, last_name, user_type FROM users_info WHERE user_id = ?";
$stmt_user = $conn->prepare($user_info_sql);
$stmt_user->bind_param("i", $current_user_id);
$stmt_user->execute();
$user_result = $stmt_user->get_result();
$user = $user_result->fetch_assoc();
$stmt_user->close();

$userName = htmlspecialchars(($user['first_name'] ?? '') . " " . ($user['last_name'] ?? ''));
$usertype = htmlspecialchars($user['user_type'] ?? '');

// Fetch all donations for the current user, joining with the events table
$sql_donations = "SELECT d.*, e.title AS event_title 
                  FROM donations d
                  LEFT JOIN events e ON d.event_id = e.event_id
                  WHERE d.user_id = ?
                  ORDER BY d.donation_date DESC"; // FIX 1: Changed pledge_date to donation_date for consistency

$stmt_donations = $conn->prepare($sql_donations);

// FIX 2: Added the crucial error check to prevent fatal errors
if ($stmt_donations === false) {
    die("SQL Prepare Error: " . $conn->error);
}

$stmt_donations->bind_param("i", $current_user_id);
$stmt_donations->execute();
$result_donations = $stmt_donations->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Donation History</title>
    <link rel="stylesheet" href="../design/profile.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    
    <style>
        /* Your CSS from the original file is perfect, no changes needed here */
        .history-container { background-color: #fff; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); max-width: 1200px; margin: 1rem auto; overflow-x: auto; }
        .history-table { width: 100%; border-collapse: collapse; margin-top: 1.5rem; }
        .history-table th, .history-table td { padding: 12px 15px; border-bottom: 1px solid #e0e0e0; text-align: left; white-space: nowrap; }
        .history-table th { background-color: #f8f9fa; font-weight: 600; color: #333; }
        .history-table tbody tr:hover { background-color: #f1f1f1; }
        .status-badge { display: inline-block; padding: 5px 12px; border-radius: 15px; font-size: 0.85rem; font-weight: 500; text-transform: capitalize; }
        .status-completed { background-color: #d4edda; color: #155724; }
        .status-scheduled, .status-pending-confirmation { background-color: #fff3cd; color: #856404; } /* Added pending-confirmation */
        .status-rejected, .status-canceled { background-color: #f8d7da; color: #721c24; } /* Added rejected */
        .cancel-button { display: inline-block; padding: 6px 14px; border: none; border-radius: 5px; background-color: #dc3545; color: #fff; font-size: 0.9rem; font-weight: 500; cursor: pointer; text-decoration: none; transition: background-color 0.3s; }
        .cancel-button:hover { background-color: #c82333; }
        .no-records { text-align: center; padding: 3rem; color: #777; }
    </style>
</head>
<body>
    <div class="page-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="user.php"><img src="../images/logo.png" alt="logo" class="sidebar-logo"></a>
            </div>
            <div class="sidebar-profile">
                <img src="../images/prof.png" alt="profile picture" class="profile-image">
                <h2 class="profile-name"><?php echo $userName; ?></h2>
                <p class="profile-role"><?php echo ucfirst($usertype); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="profile.php"><span class="material-symbols-outlined">person</span>Profile</a></li>
                <li><a href="appointment.php"><span class="material-symbols-outlined">calendar_add_on</span>Make an Appointment</a></li>
                <li><a href="donation_choices.php"><span class="material-symbols-outlined">volunteer_activism</span>Make a Donation</a></li>
                <li><a href="donation_history.php" class="active"><span class="material-symbols-outlined">history_edu</span>Donations History</a></li>
                <li><a href="appointment_history.php"><span class="material-symbols-outlined">schedule</span>Appointments History</a></li>
                <li><a href="../components/logout.php"><span class="material-symbols-outlined">logout</span>Logout</a></li>
            </ul>
        </aside>

        <div class="main-content-area">
            <main class="content-body">
                <div class="content-header">
                    <h1>My Donation History</h1>
                </div>
                <div class="history-container">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Date Donated</th>
                                <th>Event</th>
                                <th>Type</th>
                                <th>Details</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_donations->num_rows > 0): ?>
                                <?php while ($row = $result_donations->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y, g:i a', strtotime($row['donation_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['event_title'] ?? 'N/A'); ?></td>
                                        <td><?php echo ucfirst(htmlspecialchars($row['donation_type'])); ?></td>
                                        <td>
                                            <?php // FIX 3: Changed 'money' to 'Monetary' to match the database value ?>
                                            <?php if ($row['donation_type'] == 'Monetary'): ?>
                                                <?php if ($row['status'] == 'Pending Confirmation'): ?>
                                                    Ref #: <?php echo htmlspecialchars($row['reference_number']); ?>
                                                <?php else: ?>
                                                    PHP <?php echo number_format($row['amount'], 2); ?>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <?php echo htmlspecialchars($row['item_description']); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $row['status'])); ?>">
                                                <?php echo htmlspecialchars($row['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                            // FIX 4: Changed 'material' to 'Material'
                                            if ($row['donation_type'] == 'Material' && in_array($row['status'], ['Scheduled'])):
                                            ?>
                                                <a href="../components/cancel_donation.php?id=<?php echo $row['donation_id']; ?>" 
                                                   class="cancel-button" 
                                                   onclick="return confirm('Are you sure you want to cancel this scheduled donation?');">
                                                   Cancel
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="no-records">You have not made any donations yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </main>
            <?php include '../components/footer.php'; ?>
        </div>
    </div>
</body>
</html>
<?php
$stmt_donations->close();
$conn->close();
?>