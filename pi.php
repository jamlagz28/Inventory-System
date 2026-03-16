<?php
session_start();
require_once 'includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// Check if client_id is provided
if (!isset($_GET['client_id']) || !is_numeric($_GET['client_id'])) {
    header('Location: dashboard.php');
    exit();
}

$client_id = (int)$_GET['client_id'];

$conn = getDBConnection();

// Get client information
$stmt = $conn->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$client = $stmt->get_result()->fetch_assoc();

if (!$client) {
    header('Location: dashboard.php');
    exit();
}

// Handle add PI form submission
$add_pi_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_pi'])) {
    $docket_number = sanitizeInput($_POST['docket_number']);
    $criminal_case_number = sanitizeInput($_POST['criminal_case_number']);
    $court = sanitizeInput($_POST['court']);
    $offense = sanitizeInput($_POST['offense']);
    $sentence = sanitizeInput($_POST['sentence']);
    $investigation_date = $_POST['investigation_date'];
    $investigator = sanitizeInput($_POST['investigator']);
    $notes = sanitizeInput($_POST['notes']);

    // Validate required fields
    if (empty($docket_number) || empty($criminal_case_number) || empty($court) || empty($offense) || empty($sentence)) {
        $add_pi_message = '<div class="alert alert-danger">Please fill in all required fields.</div>';
    } else {
        // Check if docket number already exists
        $stmt = $conn->prepare("SELECT id FROM parole_investigations WHERE docket_number = ?");
        $stmt->bind_param("s", $docket_number);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $add_pi_message = '<div class="alert alert-danger">Docket number already exists. Please use a unique docket number.</div>';
        } else {
            // Insert new PI record
            $stmt = $conn->prepare("INSERT INTO parole_investigations (client_id, docket_number, criminal_case_number, court, offense, sentence, address, investigation_date, investigator, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssssssss", $client_id, $docket_number, $criminal_case_number, $court, $offense, $sentence, $client['address'], $investigation_date, $investigator, $notes);

            if ($stmt->execute()) {
                $add_pi_message = '<div class="alert alert-success">Parole Investigation record added successfully!</div>';
                // Refresh the investigation data
                $stmt = $conn->prepare("SELECT * FROM parole_investigations WHERE client_id = ?");
                $stmt->bind_param("i", $client_id);
                $stmt->execute();
                $investigation = $stmt->get_result()->fetch_assoc();
                // Log the activity
                logActivity($_SESSION['user_id'], 'Added PI record', "Client: {$client['case_number']} - Docket: $docket_number");
            } else {
                $add_pi_message = '<div class="alert alert-danger">Error adding PI record. Please try again.</div>';
            }
        }
        $stmt->close();
    }
}

// Get parole investigation information
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT * FROM parole_investigations WHERE client_id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$pi_investigation = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

// Get user info for header
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parole Investigation - <?php echo htmlspecialchars($client['first_name'] . ' ' . $client['last_name']); ?> - Bukidnon Parole and Probation Office No.1</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">
                <h1>Bukidnon Parole and Probation Office No.1</h1>
                <div class="tagline">Inventory Management System</div>
            </div>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['role']); ?>) | <a href="dashboard.php">Dashboard</a> | <a href="logout.php">Logout</a></span>
            </div>
        </div>
    </header>

    <main>
        <section class="hero-section">
            <h2>Parole Investigation Record</h2>
            <p>Case Number: <?php echo htmlspecialchars($client['case_number']); ?></p>
        </section>

        <section class="investigation-details">
            <div class="container">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h4>Client Information</h4>
                            </div>
                            <div class="card-body">
                                <dl class="row">
                                    <dt class="col-sm-4">Full Name:</dt>
                                    <dd class="col-sm-8"><?php echo htmlspecialchars($client['first_name'] . ' ' . ($client['middle_name'] ? $client['middle_name'] . ' ' : '') . $client['last_name']); ?></dd>

                                    <dt class="col-sm-4">Case Number:</dt>
                                    <dd class="col-sm-8"><?php echo htmlspecialchars($client['case_number']); ?></dd>

                                    <dt class="col-sm-4">Date of Birth:</dt>
                                    <dd class="col-sm-8"><?php echo $client['date_of_birth'] ? date('F j, Y', strtotime($client['date_of_birth'])) : 'Not specified'; ?></dd>

                                    <dt class="col-sm-4">Gender:</dt>
                                    <dd class="col-sm-8"><?php echo htmlspecialchars($client['gender']); ?></dd>

                                    <dt class="col-sm-4">Status:</dt>
                                    <dd class="col-sm-8">
                                        <span class="badge bg-<?php echo $client['status'] === 'Active' ? 'success' : ($client['status'] === 'Terminated' ? 'secondary' : ($client['status'] === 'Revoked' ? 'danger' : 'warning')); ?>">
                                            <?php echo htmlspecialchars($client['status']); ?>
                                        </span>
                                    </dd>

                                    <dt class="col-sm-4">Supervision Type:</dt>
                                    <dd class="col-sm-8"><?php echo htmlspecialchars($client['supervision_type']); ?></dd>

                                    <dt class="col-sm-4">Assigned Officer:</dt>
                                    <dd class="col-sm-8"><?php echo htmlspecialchars($client['assigned_officer']); ?></dd>

                                    <dt class="col-sm-4">Contact:</dt>
                                    <dd class="col-sm-8"><?php echo htmlspecialchars($client['contact_number']); ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h4>Parole Investigation Details</h4>
                            </div>
                            <div class="card-body">
                                <?php if ($pi_investigation): ?>
                                    <dl class="row">
                                        <dt class="col-sm-4">Docket #:</dt>
                                        <dd class="col-sm-8"><?php echo htmlspecialchars($pi_investigation['docket_number']); ?></dd>

                                        <dt class="col-sm-4">Criminal Case #:</dt>
                                        <dd class="col-sm-8"><?php echo htmlspecialchars($pi_investigation['criminal_case_number']); ?></dd>

                                        <dt class="col-sm-4">Court:</dt>
                                        <dd class="col-sm-8"><?php echo htmlspecialchars($pi_investigation['court']); ?></dd>

                                        <dt class="col-sm-4">Offense:</dt>
                                        <dd class="col-sm-8"><?php echo htmlspecialchars($pi_investigation['offense']); ?></dd>

                                        <dt class="col-sm-4">Sentence:</dt>
                                        <dd class="col-sm-8"><?php echo htmlspecialchars($pi_investigation['sentence']); ?></dd>

                                        <dt class="col-sm-4">Address:</dt>
                                        <dd class="col-sm-8"><?php echo htmlspecialchars($pi_investigation['address']); ?></dd>

                                        <dt class="col-sm-4">Investigation Date:</dt>
                                        <dd class="col-sm-8"><?php echo $pi_investigation['investigation_date'] ? date('F j, Y', strtotime($pi_investigation['investigation_date'])) : 'Not specified'; ?></dd>

                                        <dt class="col-sm-4">Investigator:</dt>
                                        <dd class="col-sm-8"><?php echo htmlspecialchars($pi_investigation['investigator']); ?></dd>
                                    </dl>
                                <?php else: ?>
                                    <p class="text-muted mb-4">No parole investigation record found for this client.</p>

                                    <div class="add-investigation-section">
                                        <h5 class="mb-3">Add Parole Investigation Record</h5>
                                        <?php echo $add_pi_message; ?>
                                        <form method="POST" action="">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group mb-3">
                                                        <label for="docket_number" class="form-label">Docket Number <span class="text-danger">*</span></label>
                                                        <input type="text" id="docket_number" name="docket_number" class="form-control" required placeholder="e.g., DOCKET-006">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group mb-3">
                                                        <label for="criminal_case_number" class="form-label">Criminal Case Number <span class="text-danger">*</span></label>
                                                        <input type="text" id="criminal_case_number" name="criminal_case_number" class="form-control" required placeholder="e.g., CRIM-2024-001">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="form-group mb-3">
                                                <label for="court" class="form-label">Court <span class="text-danger">*</span></label>
                                                <input type="text" id="court" name="court" class="form-control" required placeholder="e.g., Regional Trial Court Branch 1, Malaybalay City">
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group mb-3">
                                                        <label for="offense" class="form-label">Offense <span class="text-danger">*</span></label>
                                                        <input type="text" id="offense" name="offense" class="form-control" required placeholder="e.g., Theft">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group mb-3">
                                                        <label for="sentence" class="form-label">Sentence <span class="text-danger">*</span></label>
                                                        <input type="text" id="sentence" name="sentence" class="form-control" required placeholder="e.g., 2 years imprisonment">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group mb-3">
                                                        <label for="investigation_date" class="form-label">Investigation Date</label>
                                                        <input type="date" id="investigation_date" name="investigation_date" class="form-control">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group mb-3">
                                                        <label for="investigator" class="form-label">Investigator</label>
                                                        <input type="text" id="investigator" name="investigator" class="form-control" placeholder="Investigator Name">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="form-group mb-3">
                                                <label for="notes" class="form-label">Notes</label>
                                                <textarea id="notes" name="notes" class="form-control" rows="3" placeholder="Additional investigation notes"></textarea>
                                            </div>

                                            <button type="submit" name="add_pi" class="btn btn-primary">
                                                <i class="fas fa-plus"></i> Add Parole Investigation Record
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-center">
                    <a href="dashboard.php" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-home me-2"></i>Back to Dashboard
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="footer-content">
            <p>&copy; 2026 Bukidnon Parole and Probation Office No.1. All rights reserved. | For authorized use only.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>