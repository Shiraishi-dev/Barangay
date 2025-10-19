<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../components/db_connection.php';
include '../functions/login-checker.php';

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

// Fetch all appointments for the current user
// ** FIX IS ON THIS LINE: Changed `appointment` to `appointments` **
$sql_appointments = "SELECT * FROM `appointments` WHERE `user_id` = ? ORDER BY `created_at` DESC";
$stmt_appointments = $conn->prepare($sql_appointments);

// Check if the prepare() statement failed.
if ($stmt_appointments === false) {
    die("Error preparing statement: " . htmlspecialchars($conn->error));
}

$stmt_appointments->bind_param("i", $current_user_id);
$stmt_appointments->execute();
$result_appointments = $stmt_appointments->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointment History</title>
    <link rel="stylesheet" href="../design/profile.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    
    <style>
        .history-container {
            background-color: #fff;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            max-width: 1200px;
            margin: 1rem auto;
            overflow-x: auto;
        }
        .history-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
        }
        .history-table th, .history-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #e0e0e0;
            text-align: left;
            white-space: nowrap;
        }
        .history-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #333;
        }
        .history-table tbody tr:hover {
            background-color: #f1f1f1;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: capitalize;
        }
        .status-approved {
            background-color: #d4edda;
            color: #155724;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-declined, .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        .cancel-button {
            display: inline-block;
            padding: 6px 14px;
            border: none;
            border-radius: 5px;
            background-color: #dc3545;
            color: #fff;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        .cancel-button:hover {
            background-color: #c82333;
        }
        .no-records {
            text-align: center;
            padding: 3rem;
            color: #777;
        }
        .success-message {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 5px;
            text-align: center;
        }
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
                <li><a href="donation_choices.php"><span class="material-symbols-outlined">volunteer_activism</span>Make an Donation</a></li>
                <li><a href="donation_history.php"><span class="material-symbols-outlined">history_edu</span>Donations History</a></li>
                <li><a href="appointment_history.php" class="active"><span class="material-symbols-outlined">schedule</span>Appointments History</a></li>
                <li><a href="../components/logout.php"><span class="material-symbols-outlined">logout</span>Logout</a></li>
            </ul>
        </aside>

        <div class="main-content-area">
            <main class="content-body">
                <div class="content-header">
                    <h1>My Appointment History</h1>
                </div>
                <div class="history-container">
                    <?php if (isset($_GET['status']) && $_GET['status'] == 'cancelled'): ?>
                        <p class="success-message">Appointment successfully cancelled.</p>
                    <?php endif; ?>
                    
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Date Submitted</th>
                                <th>NGO Name</th>
                                <th>Proposal Title</th>
                                <th>Proposed Event Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_appointments->num_rows > 0): ?>
                                <?php while ($row = $result_appointments->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y, g:i a', strtotime($row['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['ngo_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['proposal_title']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($row['event_date'])) . ' at ' . date('g:i A', strtotime($row['event_time'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower(htmlspecialchars($row['status'])); ?>">
                                                <?php echo htmlspecialchars($row['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($row['status'] == 'pending'): ?>
                                                <a href="../functions/cancel_appointment.php?id=<?php echo $row['appointment_id']; ?>" 
                                                   class="cancel-button" 
                                                   onclick="return confirm('Are you sure you want to cancel this appointment?');">
                                                   Cancel
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="no-records">You have not made any appointments yet.</td>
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
$stmt_appointments->close();
$conn->close();
?>