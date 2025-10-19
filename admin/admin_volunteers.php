<?php
session_start();
include '../components/db_connection.php';
include '../functions/login-checker.php';

// Check if logged in admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$adminName = htmlspecialchars($_SESSION['first_name'] . " " . $_SESSION['last_name']);

// Fetch all events
$result = $conn->query("SELECT * FROM events WHERE status = 'pending' OR status = 'ongoing' ORDER BY event_id DESC");

// FIX 1: Added a check to prevent fatal errors if the query fails
if ($result === false) {
    die("SQL Error: " . $conn->error);
}
// FIX 2: Removed the extra closing tag that was here.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../design/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <title>Admin Events Management</title>
</head>
<body>
    <?php include '../components/sidebar.php'; ?>
    <main>
        <h1>Events Volunteer List</h1> <br>
        <div class="event_list">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Image</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Volunteers</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['event_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><?php echo htmlspecialchars(substr($row['description'], 0, 30)) . '...'; ?></td>
                            <td><img src="../uploads/<?php echo htmlspecialchars($row['image']); ?>" width="100" alt="Event Image"></td>
                            <td><?php echo htmlspecialchars($row['start_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['end_date']); ?></td>
                            <td>
                                <a href="../functions/view_volunteers.php?event_id=<?php echo $row['event_id']; ?>" class="btn btn-view">VIEW</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No pending or ongoing events found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>