<?php
session_start();
include '../components/db_connection.php';
include '../functions/login-checker.php';

// Check if the logged-in user is an admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// 1. Determine the filter type from the URL and get today's date
$filter_type = $_GET['type'] ?? 'all'; // Default to 'all'
$today = date('Y-m-d');

// 2. Build the base SQL query
$sql = "
    SELECT
        d.donation_id, d.donation_type, d.amount, d.item_description,
        d.reference_number, d.receipt_path, d.status, d.donation_date, d.delivery_date,
        u.first_name, u.last_name,
        e.title AS event_title
    FROM donations AS d
    LEFT JOIN users_info AS u ON d.user_id = u.user_id
    LEFT JOIN events AS e ON d.event_id = e.event_id
";

// 3. Add a WHERE clause and parameters based on the filter
$params = [];
$types = '';

if ($filter_type === 'monetary' || $filter_type === 'material') {
    $sql .= " WHERE d.donation_type = ?";
    $params[] = ucfirst($filter_type);
    $types .= 's';
} elseif ($filter_type === 'ongoing') {
    // The 'ongoing' filter finds material donations scheduled for today
    $sql .= " WHERE d.donation_type = 'Material' AND d.delivery_date = ?";
    $params[] = $today;
    $types .= 's';
}

$sql .= " ORDER BY d.donation_date DESC";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("SQL Prepare Error: " . $conn->error);
}

// Bind the parameters only if a filter is active
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../design/admin.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <title>Donation List</title>
    <style>
        /* Style for the filter button container */
        .filter-buttons {
            margin-bottom: 1.5rem;
            display: flex;
            gap: 10px;
        }
        /* Style for the buttons themselves */
        .filter-buttons a {
            padding: 10px 20px;
            text-decoration: none;
            color: #333;
            border: none;
            border-radius: 5px;
            transition: background-color 0.3s;
        }
        .filter-buttons a:hover {
            background-color: #e0e0e0;
        }
        /* Style for the currently active button */
        .filter-buttons a.active {
            background-color: #96A78D;
            color: #fff;
            border-color: #96A78D;
        }
    </style>
</head>
<body>
    <?php include '../components/sidebar.php'; ?>
    <main>
        <h1>Donation List</h1> <br>

        <div class="filter-buttons">
            <a href="?type=all" class="<?php echo ($filter_type === 'all') ? 'active' : ''; ?>">Show All</a>
            <a href="?type=monetary" class="<?php echo ($filter_type === 'monetary') ? 'active' : ''; ?>">Monetary</a>
            <a href="?type=material" class="<?php echo ($filter_type === 'material') ? 'active' : ''; ?>">Material</a>
            <a href="?type=ongoing" class="<?php echo ($filter_type === 'ongoing') ? 'active' : ''; ?>">Ongoing Deliveries</a>
        </div>

        <div class="event_list">
            <table>
                <thead>
                    <tr>
                        <th>Donor Name</th>
                        <th>Event</th>
                        <th>Type / Delivery Date</th>
                        <th>Details</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['event_title'] ?? 'N/A'); ?></td>
                            <td>
                                <?php echo htmlspecialchars($row['donation_type']); ?>
                                <?php if ($row['donation_type'] == 'Material'): ?>
                                    <br><small>(Scheduled: <?php echo date('M j, Y', strtotime($row['delivery_date'])); ?>)</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['donation_type'] == 'Monetary'): ?>
                                    Amount: <strong>PHP <?php echo number_format($row['amount'], 2); ?></strong><br>
                                    Ref #: <?php echo htmlspecialchars($row['reference_number']); ?><br>
                                    <a href="<?php echo htmlspecialchars($row['receipt_path']); ?>" target="_blank">View Receipt</a>
                                <?php else: // Material ?>
                                    <?php echo htmlspecialchars($row['item_description']); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td>
                                <?php if ($row['status'] == 'Pending Confirmation'): ?>
                                    <a href="../functions/verify_donation.php?id=<?php echo $row['donation_id']; ?>" class="btn btn-view">Verify</a>
                                <?php elseif ($row['donation_type'] == 'Material' && $row['status'] == 'Scheduled'): ?>
                                    <a href="../functions/receive_donation.php?id=<?php echo $row['donation_id']; ?>" class="btn btn-view">Mark as Received</a>
                                <?php else: ?>
                                    <span>No Action</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No donations found for this filter.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>