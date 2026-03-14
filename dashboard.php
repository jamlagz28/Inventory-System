<?php
session_start();
require_once 'includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// Get user info
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT username, email, role, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle client search
$search_results = [];
$search_query = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = trim($_GET['search']);
    $stmt = $conn->prepare("SELECT id, case_number, first_name, last_name, middle_name, status, supervision_type, assigned_officer FROM clients WHERE case_number LIKE ? OR CONCAT(first_name, ' ', last_name) LIKE ? OR last_name LIKE ? ORDER BY last_name, first_name");
    $search_param = '%' . $search_query . '%';
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
    $stmt->execute();
    $search_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Handle status update
$status_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $client_id = (int)$_POST['client_id'];
    $new_status = $_POST['status'];

    if (in_array($new_status, ['Active', 'Terminated', 'Revoked', 'Denied'])) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("UPDATE clients SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $client_id);
        if ($stmt->execute()) {
            $status_message = '<div class="alert alert-success">Client status updated successfully!</div>';
            // Log the activity
            logActivity($_SESSION['user_id'], 'Updated client status', "Client ID: $client_id - Status: $new_status");
        } else {
            $status_message = '<div class="alert alert-danger">Error updating client status.</div>';
        }
        $stmt->close();
        $conn->close();
    }
}
$add_client_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_client'])) {
    $case_number = sanitizeInput($_POST['case_number']);
    $first_name = sanitizeInput($_POST['first_name']);
    $last_name = sanitizeInput($_POST['last_name']);
    $middle_name = sanitizeInput($_POST['middle_name']);
    $date_of_birth = $_POST['date_of_birth'];
    $gender = $_POST['gender'];
    $address = sanitizeInput($_POST['address']);
    $contact_number = sanitizeInput($_POST['contact_number']);
    $email = sanitizeInput($_POST['email']);
    $status = $_POST['status'];
    $supervision_type = $_POST['supervision_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $assigned_officer = sanitizeInput($_POST['assigned_officer']);
    $notes = sanitizeInput($_POST['notes']);

    // Validate required fields
    if (empty($case_number) || empty($first_name) || empty($last_name) || empty($status) || empty($supervision_type)) {
        $add_client_message = '<div class="alert alert-danger">Please fill in all required fields.</div>';
    } else {
        // Check if case number already exists
        $stmt = $conn->prepare("SELECT id FROM clients WHERE case_number = ?");
        $stmt->bind_param("s", $case_number);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $add_client_message = '<div class="alert alert-danger">Case number already exists. Please use a unique case number.</div>';
        } else {
            // Insert new client
            $stmt = $conn->prepare("INSERT INTO clients (case_number, first_name, last_name, middle_name, date_of_birth, gender, address, contact_number, email, status, supervision_type, start_date, end_date, assigned_officer, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssssssssss", $case_number, $first_name, $last_name, $middle_name, $date_of_birth, $gender, $address, $contact_number, $email, $status, $supervision_type, $start_date, $end_date, $assigned_officer, $notes);

            if ($stmt->execute()) {
                $add_client_message = '<div class="alert alert-success">Client added successfully!</div>';
                // Log the activity
                logActivity($_SESSION['user_id'], 'Added new client', "Case: $case_number - $first_name $last_name");
            } else {
                $add_client_message = '<div class="alert alert-danger">Error adding client. Please try again.</div>';
            }
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Bukidnon Parole and Probation Office No.1</title>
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
                <span>Welcome, <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['role']); ?>) | <a href="logout.php">Logout</a></span>
            </div>
        </div>
    </header>

    <main>
        <section class="hero-section">
            <h2>System Dashboard</h2>
            <p>Manage inventory, view reports, and access system features.</p>
        </section>

        <!-- Add Client Section -->
        <section class="add-client-section">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3>Add New Client</h3>
                    <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#addClientForm" aria-expanded="false" aria-controls="addClientForm">
                        <i class="fas fa-plus"></i> Add Client
                    </button>
                </div>

                <?php echo $add_client_message; ?>

                <div class="collapse" id="addClientForm">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="case_number" class="form-label">Case Number <span class="text-danger">*</span></label>
                                            <input type="text" id="case_number" name="case_number" class="form-control" required placeholder="e.g., CASE-006">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="supervision_type" class="form-label">Supervision Type <span class="text-danger">*</span></label>
                                            <select id="supervision_type" name="supervision_type" class="form-control" required>
                                                <option value="">Select Type</option>
                                                <option value="Parole">Parole</option>
                                                <option value="Probation">Probation</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                                            <input type="text" id="first_name" name="first_name" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label for="middle_name" class="form-label">Middle Name</label>
                                            <input type="text" id="middle_name" name="middle_name" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                                            <input type="text" id="last_name" name="last_name" class="form-control" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label for="date_of_birth" class="form-label">Date of Birth</label>
                                            <input type="date" id="date_of_birth" name="date_of_birth" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label for="gender" class="form-label">Gender</label>
                                            <select id="gender" name="gender" class="form-control">
                                                <option value="">Select Gender</option>
                                                <option value="Male">Male</option>
                                                <option value="Female">Female</option>
                                                <option value="Other">Other</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                            <select id="status" name="status" class="form-control" required>
                                                <option value="">Select Status</option>
                                                <option value="Active">Active</option>
                                                <option value="Inactive">Inactive</option>
                                                <option value="Completed">Completed</option>
                                                <option value="Terminated">Terminated</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="contact_number" class="form-label">Contact Number</label>
                                            <input type="tel" id="contact_number" name="contact_number" class="form-control" placeholder="09123456789">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" id="email" name="email" class="form-control" placeholder="client@example.com">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="address" class="form-label">Address</label>
                                    <textarea id="address" name="address" class="form-control" rows="3" placeholder="Full address"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label for="start_date" class="form-label">Start Date</label>
                                            <input type="date" id="start_date" name="start_date" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label for="end_date" class="form-label">End Date</label>
                                            <input type="date" id="end_date" name="end_date" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group mb-3">
                                            <label for="assigned_officer" class="form-label">Assigned Officer</label>
                                            <input type="text" id="assigned_officer" name="assigned_officer" class="form-control" placeholder="Officer Name">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea id="notes" name="notes" class="form-control" rows="3" placeholder="Additional notes or observations"></textarea>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" name="add_client" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Add Client
                                    </button>
                                    <button type="button" class="btn btn-secondary" data-bs-toggle="collapse" data-bs-target="#addClientForm">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="search-section">
            <div class="container">
                <h3>Client Search</h3>
                <form method="GET" action="" class="mb-4">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Search by case number, first name, or last name" value="<?php echo htmlspecialchars($search_query); ?>" required>
                        <button type="submit" class="btn btn-primary">Search</button>
                        <?php if (!empty($search_query)): ?>
                            <a href="dashboard.php" class="btn btn-secondary">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>

                <?php if (!empty($search_results)): ?>
                    <div class="search-results">
                        <h4>Search Results (<?php echo count($search_results); ?> found)</h4>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Case Number</th>
                                        <th>Name</th>
                                        <th>Status</th>
                                        <th>Supervision Type</th>
                                        <th>Assigned Officer</th>
                                        <th>Investigations</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($search_results as $client): ?>
                                    <tr>
                                            <td><?php echo htmlspecialchars($client['case_number']); ?></td>
                                            <td><?php echo htmlspecialchars($client['first_name'] . ' ' . ($client['middle_name'] ? $client['middle_name'] . ' ' : '') . $client['last_name']); ?></td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <span class="badge bg-<?php echo $client['status'] === 'Active' ? 'success' : ($client['status'] === 'Terminated' ? 'secondary' : ($client['status'] === 'Revoked' ? 'danger' : 'warning')); ?> me-2">
                                                        <?php echo htmlspecialchars($client['status']); ?>
                                                    </span>
                                                    <button class="btn btn-sm btn-outline-secondary status-edit-btn" onclick="editStatus(<?php echo $client['id']; ?>, '<?php echo htmlspecialchars($client['status']); ?>', '<?php echo htmlspecialchars($client['first_name'] . ' ' . $client['last_name']); ?>')" title="Edit Status">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($client['supervision_type']); ?></td>
                                            <td><?php echo htmlspecialchars($client['assigned_officer']); ?></td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="investigation.php?client_id=<?php echo $client['id']; ?>" class="btn btn-sm btn-outline-primary" title="Parole Investigation">
                                                        <i class="fas fa-file-alt"></i> PI
                                                    </a>
                                                    <a href="psi.php?client_id=<?php echo $client['id']; ?>" class="btn btn-sm btn-outline-info" title="Post-Sentence Investigation">
                                                        <i class="fas fa-search"></i> PSI
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php elseif (!empty($search_query)): ?>
                    <div class="alert alert-info">
                        No clients found matching "<?php echo htmlspecialchars($search_query); ?>".
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- Status Edit Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="statusModalLabel">Edit Client Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div id="statusMessage"></div>
                        <p><strong>Client:</strong> <span id="clientName"></span></p>
                        <div class="form-group">
                            <label for="statusSelect" class="form-label">Status</label>
                            <select id="statusSelect" name="status" class="form-control" required>
                                <option value="Active">Active</option>
                                <option value="Terminated">Terminated</option>
                                <option value="Revoked">Revoked</option>
                                <option value="Denied">Denied</option>
                            </select>
                        </div>
                        <input type="hidden" id="clientIdInput" name="client_id">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer>
        <div class="footer-content">
            <p>&copy; 2026 Bukidnon Parole and Probation Office No.1. All rights reserved. | For authorized use only.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editStatus(clientId, currentStatus, clientName) {
            document.getElementById('clientIdInput').value = clientId;
            document.getElementById('statusSelect').value = currentStatus;
            document.getElementById('clientName').textContent = clientName;
            document.getElementById('statusMessage').innerHTML = '';

            const modal = new bootstrap.Modal(document.getElementById('statusModal'));
            modal.show();
        }

        // Display status update message if it exists
        <?php if (!empty($status_message)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                // Create a temporary alert
                const alertDiv = document.createElement('div');
                alertDiv.innerHTML = '<?php echo addslashes($status_message); ?>';
                alertDiv.className = 'alert alert-success alert-dismissible fade show position-fixed';
                alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
                alertDiv.innerHTML += '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';

                document.body.appendChild(alertDiv);

                // Auto remove after 5 seconds
                setTimeout(function() {
                    if (alertDiv.parentNode) {
                        alertDiv.remove();
                    }
                }, 5000);
            });
        <?php endif; ?>
    </script>
</body>
</html>