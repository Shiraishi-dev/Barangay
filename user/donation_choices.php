<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
include '../components/db_connection.php';
include '../functions/login-checker.php';

// Fetch all user information in one go
$current_user_id = $_SESSION['user_id'] ?? 0;

// Corrected SQL query to fetch event data
// IMPORTANT: Ensure the column name is exactly "donation_materials" in your database.
$sql_events = "SELECT event_id, title, donation_materials FROM events WHERE status IN ('ongoing', 'pending') ORDER BY event_id DESC";
$result_events = $conn->query($sql_events);

// Add an error check to see if the query failed
if ($result_events === false) {
    die("SQL Error: " . $conn->error);
}

// Fetch user info
$user_info_sql = "SELECT first_name, last_name, user_id, user_type, email FROM users_info WHERE user_id = ?";
$stmt = $conn->prepare($user_info_sql);

if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}

$stmt->bind_param("i", $current_user_id);
$stmt->execute();
$result = $stmt->get_result();

$user = null;
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
}
$stmt->close();

// Handle user info safely
$userName = htmlspecialchars(($user['first_name'] ?? '') . " " . ($user['last_name'] ?? ''));
$user_id = htmlspecialchars($user['user_id'] ?? '');
$usertype = htmlspecialchars($user['user_type'] ?? '');
$email = htmlspecialchars($user['email'] ?? '');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../design/profile.css">
    <link rel="stylesheet" href="../design/donation_form.css"> 
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <title>Make a Donation</title>
    <style>
        .material-requirements-list { margin-top: 1rem; padding: 1rem; background-color: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 5px; display: none; }
        .material-requirements-list h4 { margin-top: 0; margin-bottom: 0.5rem; color: #333; }
        .material-requirements-list ul { padding-left: 20px; margin-bottom: 0; list-style-type: disc; }
        .material-requirements-list li { margin-bottom: 5px; }
        .qr-code-instructions { text-align: center; margin-bottom: 1.5rem; padding: 1rem; border: 1px dashed #ccc; border-radius: 5px; background-color: #f9f9f9; }
        .qr-code-instructions img { max-width: 200px; margin: 10px 0; border: 1px solid #eee; }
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
                <li><a href="donation_choices.php" class="active"><span class="material-symbols-outlined">volunteer_activism</span>Make a Donation</a></li>
                <li><a href="donation_history.php"><span class="material-symbols-outlined">history_edu</span>Donations History</a></li>
                <li><a href="appointment_history.php"><span class="material-symbols-outlined">schedule</span>Appointments History</a></li>
                <li><a href="../components/logout.php"><span class="material-symbols-outlined">logout</span>Logout</a></li>
            </ul>
        </aside>

        <div class="main-content-area">
            <nav class="navbar">
                <div class="search-bar"></div>
            </nav>

            <main class="content-body">
                <div class="content-header">
                    <h1>Make a Donation</h1>
                </div>
                
                <div class="donation-container">
                    <div class="tab-nav">
                        <button class="tab-button active" data-tab="monetary">Monetary Donation</button>
                        <button class="tab-button" data-tab="material">Material Donation</button>
                    </div>

                    <div id="monetary" class="tab-content active">
                        <h2>Donate via Gcash</h2>
                        <p>Follow the steps below to complete your donation and upload the receipt for confirmation.</p>
                        <form action="../components/handle_qr_donation.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                            <div class="qr-code-instructions">
                                <p><strong>Step 1:</strong> Scan the QR code below using your GCash app.</p>
                                <img src="../images/gcash_qr_code.png" alt="GCash QR Code">
                                <p><strong>Step 2:</strong> Enter your donation amount and complete the payment.</p>
                                <p><strong>Step 3:</strong> Take a screenshot of your official GCash receipt.</p>
                                <p><strong>Step 4:</strong> Fill out the form below and upload the receipt screenshot to confirm.</p>
                            </div>
                            <div class="form-group">
                                <label for="event_id_money">Select an Event/Campaign</label>
                                <select id="event_id_money" name="event_id" class="form-select" required>
                                    <option value="" disabled selected>-- Choose an Event --</option>
                                    <?php
                                    if ($result_events && $result_events->num_rows > 0) {
                                        $result_events->data_seek(0);
                                        while ($event = $result_events->fetch_assoc()) {
                                            echo '<option value="' . htmlspecialchars($event['event_id']) . '">' . htmlspecialchars($event['title']) . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="reference_number">GCash Reference Number</label>
                                <input type="text" id="reference_number" name="reference_number" class="form-input" placeholder="Enter the 13-digit reference number" required>
                            </div>
                            <div class="form-group">
                                <label for="receipt_image">Upload GCash Receipt</label>
                                <input type="file" id="receipt_image" name="receipt_image" class="form-input" accept="image/png, image/jpeg, image/jpg" required>
                            </div>
                            <button type="submit" class="form-button">Submit Donation Confirmation</button>
                        </form>
                    </div>

                    <div id="material" class="tab-content">
                        <h2>Schedule a Material Donation</h2>
                        <p>Your material donations are greatly appreciated. Please describe the items and select a preferred delivery date.</p>
                        <form action="../components/handle_material.php" method="POST">
                            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                            <div class="form-group">
                                <label for="event_id_material">Select an Event/Campaign</label>
                                <select id="event_id_material" name="event_id" class="form-select" required>
                                    <option value="" disabled selected>-- Choose an Event --</option>
                                    <?php
                                    if ($result_events && $result_events->num_rows > 0) {
                                        $result_events->data_seek(0);
                                        while ($event = $result_events->fetch_assoc()) {
                                            // Get the raw materials string from the database
                                            $materialsString = $event['donation_materials'];

                                            // 1. Replace all types of newline characters with a comma.
                                            $cleanedString = str_replace(["\r\n", "\r", "\n"], ",", $materialsString);

                                            // 2. Clean up any resulting multiple commas (e.g., 'item1,,item2')
                                            $cleanedString = preg_replace('/,+/', ',', $cleanedString);
                                            
                                            // 3. Remove any leading or trailing comma that might exist
                                            $cleanedString = trim($cleanedString, ',');

                                            // 4. Safely encode the final, clean string for the HTML attribute
                                            $materials_for_html = htmlspecialchars($cleanedString);
                                            
                                            // 5. Echo the final, clean <option> tag
                                            echo '<option value="' . htmlspecialchars($event['event_id']) . '" data-materials="' . $materials_for_html . '">' . htmlspecialchars($event['title']) . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <div id="material-requirements" class="material-requirements-list"></div>
                            <div class="form-group">
                                <label for="item_description">Description of Items</label>
                                <textarea id="item_description" name="item_description" class="form-textarea" rows="4" placeholder="e.g., 3 boxes of canned goods, 1 sack of rice" required></textarea>
                            </div>
                            <div class="form-group">
                                <label for="delivery_date">Preferred Delivery Date</label>
                                <input type="date" id="delivery_date" name="delivery_date" class="form-input" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <button type="submit" class="form-button">Schedule Donation</button>
                        </form>
                    </div>
                </div>
            </main>
            <?php include '../components/footer.php'; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // --- Logic for Tab Switching ---
            const tabs = document.querySelectorAll('.tab-button');
            const tabContents = document.querySelectorAll('.tab-content');

            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    tabs.forEach(item => item.classList.remove('active'));
                    tabContents.forEach(content => content.classList.remove('active'));
                    tab.classList.add('active');
                    document.getElementById(tab.dataset.tab).classList.add('active');
                });
            });

            // --- Logic for Dynamic Materials List ---
            const eventDropdown = document.getElementById('event_id_material');
            const materialsDiv = document.getElementById('material-requirements');

            eventDropdown.addEventListener('change', function() {
                if (!this.value) {
                    materialsDiv.style.display = 'none';
                    materialsDiv.innerHTML = '';
                    return;
                }
                const selectedOption = this.options[this.selectedIndex];
                const materialsData = selectedOption.dataset.materials;

                if (materialsData && materialsData.trim() !== '') {
                    const materialsArray = materialsData.split(',');
                    let html = '<h4>Required Materials for this Event:</h4><ul>';
                    materialsArray.forEach(item => {
                        if (item.trim()) {
                            html += `<li>${item.trim()}</li>`;
                        }
                    });
                    html += '</ul>';
                    materialsDiv.innerHTML = html;
                    materialsDiv.style.display = 'block';
                } else {
                    materialsDiv.innerHTML = '<h4>No specific materials are listed for this event. General donations are welcome!</h4>';
                    materialsDiv.style.display = 'block';
                }
            });
        });
    </script>
</body>
</html>