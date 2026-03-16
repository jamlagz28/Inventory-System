<?php
session_start();
require_once 'includes/config.php';

requireLogin();

$user = getCurrentUser();

$search_query = trim($_GET['search'] ?? '');
$filter_officer = $_GET['filter_officer'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'last_name';
$clients = [];
$officers = [];
$params = [];
$types = '';

// Get unique officers for filter dropdown
$conn = getDBConnection();
$result = $conn->query("SELECT DISTINCT assigned_officer FROM clients WHERE assigned_officer IS NOT NULL AND assigned_officer != '' ORDER BY assigned_officer");
if ($result) {
    $officers = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}

// Build query
$query = "SELECT * FROM clients WHERE 1=1";

if (!empty($search_query)) {
    $query .= " AND (case_number LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR pi_docket_number LIKE ? OR offense LIKE ? OR sentence LIKE ?)";
    $search_param = "%$search_query%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssssss';
}

if (!empty($filter_officer)) {
    $query .= " AND assigned_officer = ?";
    $params[] = $filter_officer;
    $types .= 's';
}

$order_by = 'last_name, first_name';
if ($sort_by === 'case_number') {
    $order_by = 'case_number';
} elseif ($sort_by === 'status') {
    $order_by = 'status, last_name';
}

$query .= " ORDER BY $order_by";

$result = safeQuery($conn, $query, $params, $types);
if (is_string($result)) {
    $error_message = $result;
    $clients = [];
} elseif ($result) {
    $clients = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
} else {
    $clients = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients - Bukidnon Parole and Probation Office No.1</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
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
        <h2>Clients</h2>
        <p>Manage parole clients. Add new clients, and view investigation reports.</p>
    </section>

    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
            <h3 class="mb-3 mb-md-0">Client Records</h3>
            <div class="d-flex gap-2">
                <form class="d-flex" method="get" action="clients.php">
                    <input name="search" class="form-control me-2" type="search" placeholder="Search by name, case #, or address" value="<?php echo htmlspecialchars($search_query); ?>">
                    <select name="filter_officer" class="form-select me-2" style="width: auto;">
                        <option value="">All Officers</option>
                        <?php foreach ($officers as $officer): ?>
                            <option value="<?php echo htmlspecialchars($officer['assigned_officer']); ?>" <?php echo $filter_officer === $officer['assigned_officer'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($officer['assigned_officer']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="sort_by" class="form-select me-2" style="width: auto;">
                        <option value="last_name" <?php echo $sort_by === 'last_name' ? 'selected' : ''; ?>>Sort by Name</option>
                        <option value="case_number" <?php echo $sort_by === 'case_number' ? 'selected' : ''; ?>>Sort by Case #</option>
                        <option value="status" <?php echo $sort_by === 'status' ? 'selected' : ''; ?>>Sort by Status</option>
                    </select>
                    <button class="btn btn-primary" type="submit">Apply</button>
                </form>
                <a class="btn btn-success" href="client.php">Add New Client</a>
            </div>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Case #</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Registered By</th>
                        <th>Address</th>
                        <th>PI Docket #</th>
                        <th>Offense</th>
                        <th>Sentence</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clients)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted">No clients found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clients as $c): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($c['case_number']); ?></td>
                                <td><?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($c['status']); ?></td>
                                <td><?php echo htmlspecialchars($c['assigned_officer'] ?: 'Unassigned'); ?></td>
                                <td><?php echo htmlspecialchars($c['address']); ?></td>
                                <td><?php echo htmlspecialchars($c['pi_docket_number'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($c['offense'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($c['sentence'] ?: '-'); ?></td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="client.php?client_id=<?php echo $c['id']; ?>">Edit</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="investigation.php?client_id=<?php echo $c['id']; ?>">Investigation</a>
                                    <a class="btn btn-sm btn-outline-info" href="psi.php?client_id=<?php echo $c['id']; ?>">PSI</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="text-center mt-4">
            <a href="dashboard.php" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-home me-2"></i>Back to Dashboard
            </a>
        </div>
    </div>
</main>

<footer>
    <div class="footer-content">
        <p>&copy; 2026 Bukidnon Parole and Probation Office No.1. All rights reserved. | For authorized use only.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
