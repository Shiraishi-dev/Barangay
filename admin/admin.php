<?php
include '../components/db_connection.php';
include '../functions/login-checker.php';

// Sanitize session data
$adminName = htmlspecialchars($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$user_type = htmlspecialchars($_SESSION['user_type']);

// ===================================================
// 1. Total Events (Only Pending or Ongoing)
// ===================================================
$eventCount = 0;
$stmt = $conn->prepare("SELECT COUNT(event_id) FROM events WHERE status IN ('pending', 'ongoing')");
if ($stmt && $stmt->execute()) {
    $stmt->store_result();
    $stmt->bind_result($eventCount);
    $stmt->fetch();
    $stmt->close();
}

// ===================================================
// 2. Total Volunteers
// ===================================================
$volunteerCount = 0;
$stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) FROM volunteer_events");
if ($stmt && $stmt->execute()) {
    $stmt->store_result();
    $stmt->bind_result($volunteerCount);
    $stmt->fetch();
    $stmt->close();
}

// ===================================================
// 3. Total Appointments
// ===================================================
$appointmentCount = 0;
$stmt = $conn->prepare("SELECT COUNT(appointment_id) FROM appointments");
if ($stmt && $stmt->execute()) {
    $stmt->store_result();
    $stmt->bind_result($appointmentCount);
    $stmt->fetch();
    $stmt->close();
}

// ===================================================
// 4. Fetch Events (Only Pending or Ongoing) + Pending Volunteer Counts
// ===================================================
$eventPendingCounts = [];
$query = "
    SELECT 
        e.event_id, 
        e.title, 
        COUNT(ve.volunteer_event_id) AS pending_count
    FROM events e
    LEFT JOIN volunteer_events ve 
        ON e.event_id = ve.event_id AND ve.status = 'pending'
    WHERE e.status IN ('pending', 'ongoing')
    GROUP BY e.event_id, e.title
    ORDER BY e.title ASC
";
$stmt = $conn->prepare($query);
if ($stmt && $stmt->execute()) {
    $stmt->store_result();
    $stmt->bind_result($event_id, $title, $pending_count);

    while ($stmt->fetch()) {
        $eventPendingCounts[] = [
            'event_id' => $event_id,
            'title' => $title,
            'pending_count' => $pending_count
        ];
    }
    $stmt->close();
}

// ===================================================
// 5. Fetch Ongoing Events (With status 'ongoing')
// ===================================================
$ongoingEvents = [];
$query = "
    SELECT event_id, title, start_date, end_date 
    FROM events 
    WHERE status = 'ongoing'
    ORDER BY start_date ASC
";
$stmt = $conn->prepare($query);
if ($stmt && $stmt->execute()) {
    $stmt->store_result();
    $stmt->bind_result($event_id, $title, $start_date, $end_date);

    while ($stmt->fetch()) {
        $ongoingEvents[] = [
            'event_id' => $event_id,
            'title' => $title,
            'start_date' => $start_date,
            'end_date' => $end_date
        ];
    }
    $stmt->close();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../design/admin.css">
    
    <style>
        /* ========== GLOBAL STYLES ========== */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f6f8;
            color: #333;
            margin: 0;
            padding: 0;
        }

        main {
            padding: 40px;
        }

        /* ========== DASHBOARD TITLE ========== */
        main h1 {
            font-size: 2rem;
            font-weight: 700;
            color: #222;
            margin-bottom: 25px;
        }

        /* ========== DASHBOARD REPORT CARDS ========== */
        .dashboard_reports {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .report-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.08);
            text-align: center;
            transition: all 0.3s ease;
        }

        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 14px rgba(0,0,0,0.12);
        }

        .report-card h3 {
            font-size: 2.5rem;
            color: #0b7285;
            margin: 0;
        }

        .report-card p {
            font-size: 1rem;
            color: #666;
            margin-top: 10px;
        }

        /* ========== NOTIFICATION SECTIONS ========== */
        .notifications {
            display: grid;
            grid-template-columns: 2fr 1.2fr;
            gap: 25px;
        }

        /* Responsive */
        @media (max-width: 900px) {
            .notifications {
                grid-template-columns: 1fr;
            }
        }

        /* ========== EVENTS CONTAINERS ========== */
        .events-participants,
        .ongoing-events {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.08);
            padding: 25px 30px;
        }

        .events-participants h1,
        .ongoing-events h1 {
            font-size: 1.3rem;
            color: #0b7285;
            margin-bottom: 15px;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 8px;
        }

        /* ========== EVENT ITEMS ========== */
        .event-item {
            background-color: #f9fafb;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 12px;
            border-left: 5px solid #0b7285;
            transition: 0.3s;
        }

        .event-item:hover {
            background-color: #eef8f9;
            transform: translateX(5px);
        }

        .event-item p {
            margin: 5px 0;
            font-size: 0.95rem;
        }

        .event-item strong {
            color: #111;
        }

        p {
            color: #555;
        }
    </style>
</head>
<body>
    <?php include '../components/sidebar.php'; ?>
    <main>
        <h1>Dashboard</h1>

        <div class="dashboard_reports">
            <div class="report-card">
                <h3><?php echo $eventCount; ?></h3>
                <p>Events</p>
            </div>
            <div class="report-card">
                <p>Donations</p>
            </div>
            <div class="report-card">
                <h3><?php echo $appointmentCount; ?></h3>
                <p>Appointments</p>
            </div>
            <div class="report-card">
                <h3><?php echo $volunteerCount; ?></h3>
                <p>Participants</p>
            </div>
        </div>

        <div class="notifications">
            <div class="events-participants">
                <h1>Events Request Participants</h1>
                <?php if (!empty($eventPendingCounts)): ?>
                    <?php foreach ($eventPendingCounts as $event): ?>
                        <div class="event-item">
                            <p><strong>Event Title:</strong> <?= htmlspecialchars($event['title']); ?></p>
                            <p>Number of Pending Volunteers: <?= htmlspecialchars($event['pending_count']); ?></p>
                        </div>	
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No pending volunteer events right now.</p>
                <?php endif; ?>
            </div>

            <div class="ongoing-events">
                <h1>Ongoing Events</h1>
                <?php if (!empty($ongoingEvents)): ?>
                    <?php foreach ($ongoingEvents as $event): ?>
                        <div class="event-item">
                            <p><strong>Event Title:</strong> <?= htmlspecialchars($event['title']); ?></p>
                            <p>Start Date: <?= htmlspecialchars($event['start_date']); ?></p>
                            <p>End Date: <?= htmlspecialchars($event['end_date']); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No ongoing events right now.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
