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

// Get parole investigation information
$stmt = $conn->prepare("SELECT * FROM parole_investigations WHERE client_id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$investigation = $stmt->get_result()->fetch_assoc();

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
    <title>Investigation - <?php echo htmlspecialchars($client['first_name'] . ' ' . $client['last_name']); ?> - Bukidnon Parole and Probation Office No.1</title>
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
            <h2>Investigation Details</h2>
            <p>Case Number: <?php echo htmlspecialchars($client['case_number']); ?> | Client: <?php echo htmlspecialchars($client['first_name'] . ' ' . ($client['middle_name'] ? $client['middle_name'] . ' ' : '') . $client['last_name']); ?></p>
        </section>

        <section class="investigation-section">
            <div class="container">
                <?php if ($investigation): ?>
                    <div class="row justify-content-center">
                        <div class="col-lg-8">
                            <div class="card investigation-card">
                                <div class="card-header bg-primary text-white">
                                    <h4 class="mb-0"><i class="fas fa-search"></i> Investigation Record</h4>
                                </div>
                                <div class="card-body">
                                    <div class="investigation-details">
                                        <div class="detail-row">
                                            <div class="detail-label">
                                                <i class="fas fa-hashtag text-primary"></i>
                                                <strong>Docket #:</strong>
                                            </div>
                                            <div class="detail-value">
                                                <?php echo htmlspecialchars($investigation['docket_number']); ?>
                                            </div>
                                        </div>

                                        <div class="detail-row">
                                            <div class="detail-label">
                                                <i class="fas fa-user text-primary"></i>
                                                <strong>Name:</strong>
                                            </div>
                                            <div class="detail-value">
                                                <?php echo htmlspecialchars($client['first_name'] . ' ' . ($client['middle_name'] ? $client['middle_name'] . ' ' : '') . $client['last_name']); ?>
                                            </div>
                                        </div>

                                        <div class="detail-row">
                                            <div class="detail-label">
                                                <i class="fas fa-gavel text-primary"></i>
                                                <strong>Criminal Case Number:</strong>
                                            </div>
                                            <div class="detail-value">
                                                <?php echo htmlspecialchars($investigation['criminal_case_number']); ?>
                                            </div>
                                        </div>

                                        <div class="detail-row">
                                            <div class="detail-label">
                                                <i class="fas fa-balance-scale text-primary"></i>
                                                <strong>Court:</strong>
                                            </div>
                                            <div class="detail-value">
                                                <?php echo htmlspecialchars($investigation['court']); ?>
                                            </div>
                                        </div>

                                        <div class="detail-row">
                                            <div class="detail-label">
                                                <i class="fas fa-exclamation-triangle text-primary"></i>
                                                <strong>Offense:</strong>
                                            </div>
                                            <div class="detail-value">
                                                <?php echo htmlspecialchars($investigation['offense']); ?>
                                            </div>
                                        </div>

                                        <div class="detail-row">
                                            <div class="detail-label">
                                                <i class="fas fa-clock text-primary"></i>
                                                <strong>Sentence:</strong>
                                            </div>
                                            <div class="detail-value">
                                                <?php echo htmlspecialchars($investigation['sentence']); ?>
                                            </div>
                                        </div>

                                        <div class="detail-row">
                                            <div class="detail-label">
                                                <i class="fas fa-map-marker-alt text-primary"></i>
                                                <strong>Address:</strong>
                                            </div>
                                            <div class="detail-value">
                                                <?php echo htmlspecialchars($investigation['address']); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="text-center">
                        <div class="card">
                            <div class="card-body">
                                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                <h4>No Investigation Record Found</h4>
                                <p class="text-muted">There is no parole investigation record for this client yet.</p>
                                <a href="pi.php?client_id=<?php echo $client_id; ?>" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add Investigation Record
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="text-center mt-4">
                    <a href="dashboard.php" class="btn btn-outline-primary btn-lg me-2">
                        <i class="fas fa-home"></i> Back to Dashboard
                    </a>
                    <?php if ($investigation): ?>
                        <a href="pi.php?client_id=<?php echo $client_id; ?>" class="btn btn-outline-primary me-2">
                            <i class="fas fa-edit"></i> Edit Details
                        </a>
                        <a href="psi.php?client_id=<?php echo $client_id; ?>" class="btn btn-outline-info">
                            <i class="fas fa-search"></i> View PSI
                        </a>
                    <?php endif; ?>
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