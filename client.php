<?php
session_start();
require_once 'includes/config.php';

requireLogin();

$user = getCurrentUser();

$client_id = isset($_GET['client_id']) && is_numeric($_GET['client_id']) ? (int)$_GET['client_id'] : null;
$client = null;
$pi = null;
$psi = null;
$message = '';
$active_tab = $_GET['tab'] ?? 'pi';

$conn = getDBConnection();

if ($client_id) {
    // Load client
    $stmt = $conn->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->bind_param('i', $client_id);
    $stmt->execute();
    $client = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$client) {
        redirect('clients.php');
    }

    // Load PI from clients table
    $pi = null;
    if (!empty($client['pi_docket_number'])) {
        $pi = [
            'id' => $client['id'], // dummy
            'docket_number' => $client['pi_docket_number'],
            'criminal_case_number' => $client['criminal_case_number'],
            'court' => $client['court'],
            'offense' => $client['offense'],
            'sentence' => $client['sentence'],
            'investigation_date' => $client['investigation_date'],
            'investigator' => $client['investigator'],
            'address' => $client['address']
        ];
    }

    // Load PSI
    $stmt = $conn->prepare("SELECT * FROM post_sentence_investigations WHERE client_id = ?");
    $stmt->bind_param('i', $client_id);
    $stmt->execute();
    $psi = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Load client list for selector (for switching between clients)
$all_clients = [];
$result = $conn->query("SELECT id, case_number, first_name, last_name FROM clients ORDER BY last_name, first_name");
if ($result) {
    $all_clients = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_pi'])) {
        if ($client_id) {
            // Save PI only for existing client
            $docket_number = sanitizeInput($_POST['pi_docket_number'] ?? '');
            $criminal_case_number = sanitizeInput($_POST['criminal_case_number'] ?? '');
            $court = sanitizeInput($_POST['court'] ?? '');
            $offense = sanitizeInput($_POST['offense'] ?? '');
            $sentence = sanitizeInput($_POST['sentence'] ?? '');
            $investigation_date = $_POST['investigation_date'] ?: null;
            $investigator = sanitizeInput($_POST['investigator'] ?? '');

            if (empty($docket_number) || empty($criminal_case_number) || empty($court) || empty($offense) || empty($sentence)) {
                $message = displayError('All fields are required for Probation Investigation.');
            } else {
                // Check unique docket
                $stmt = $conn->prepare("SELECT id FROM clients WHERE pi_docket_number = ?" . ($pi ? " AND id != ?" : ""));
                if ($pi) {
                    $stmt->bind_param('si', $docket_number, $client_id);
                } else {
                    $stmt->bind_param('s', $docket_number);
                }
                $stmt->execute();
                $conflict = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($conflict) {
                    $message = displayError('Docket number already exists.');
                } else {
                    // Update client with PI fields
                    $stmt = $conn->prepare(
                        "UPDATE clients SET pi_docket_number=?, criminal_case_number=?, court=?, offense=?, sentence=?, investigation_date=?, investigator=? WHERE id=?"
                    );
                    $stmt->bind_param('sssssssi', $docket_number, $criminal_case_number, $court, $offense, $sentence, $investigation_date, $investigator, $client_id);
                    $action = 'Updated';

                    if ($stmt->execute()) {
                        logActivity($_SESSION['user_id'], "$action PI record", "Client: {$client['case_number']} | Docket: $docket_number");
                        $message = displaySuccess('Probation Investigation saved successfully.');
                        // Reload client and PI
                        $stmt = $conn->prepare("SELECT * FROM clients WHERE id = ?");
                        $stmt->bind_param('i', $client_id);
                        $stmt->execute();
                        $client = $stmt->get_result()->fetch_assoc();
                        $stmt->close();
                        $pi = [
                            'id' => $client['id'],
                            'docket_number' => $client['pi_docket_number'],
                            'criminal_case_number' => $client['criminal_case_number'],
                            'court' => $client['court'],
                            'offense' => $client['offense'],
                            'sentence' => $client['sentence'],
                            'investigation_date' => $client['investigation_date'],
                            'investigator' => $client['investigator'],
                            'address' => $client['address']
                        ];
                    } else {
                        $message = displayError('Error saving Probation Investigation.');
                    }
                    $stmt->close();
                }
            }
        } else {
            // Save Client and PI for new client
            $case_number = sanitizeInput($_POST['case_number'] ?? '');
            $first_name = sanitizeInput($_POST['first_name'] ?? '');
            $middle_name = sanitizeInput($_POST['middle_name'] ?? '');
            $last_name = sanitizeInput($_POST['last_name'] ?? '');
            $date_of_birth = $_POST['date_of_birth'] ?: null;
            $gender = $_POST['gender'] ?? 'Male';
            $status = $_POST['status'] ?? 'Active';
            $supervision_type = sanitizeInput($_POST['supervision_type'] ?? '');
            $assigned_officer = sanitizeInput($_POST['assigned_officer'] ?? '');
            $contact_number = sanitizeInput($_POST['contact_number'] ?? '');
            $address = sanitizeInput($_POST['address'] ?? '');
            $start_date = $_POST['start_date'] ?: null;

            $docket_number = sanitizeInput($_POST['pi_docket_number'] ?? '');
            $criminal_case_number = sanitizeInput($_POST['criminal_case_number'] ?? '');
            $court = sanitizeInput($_POST['court'] ?? '');
            $offense = sanitizeInput($_POST['offense'] ?? '');
            $sentence = sanitizeInput($_POST['sentence'] ?? '');
            $investigation_date = $_POST['investigation_date'] ?: null;
            $investigator = sanitizeInput($_POST['investigator'] ?? '');

            if (empty($case_number) || empty($first_name) || empty($last_name) || empty($docket_number) || empty($criminal_case_number) || empty($court) || empty($offense) || empty($sentence)) {
                $message = displayError('All required fields must be filled for Probation Investigation.');
            } else {
                // Check unique case_number
                $stmt = $conn->prepare("SELECT id FROM clients WHERE case_number = ?");
                $stmt->bind_param('s', $case_number);
                $stmt->execute();
                $conflict = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($conflict) {
                    $message = displayError('Case number already exists.');
                } else {
                    // Check unique docket
                    $stmt = $conn->prepare("SELECT id FROM clients WHERE pi_docket_number = ?");
                    $stmt->bind_param('s', $docket_number);
                    $stmt->execute();
                    $conflict_pi = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($conflict_pi) {
                        $message = displayError('Docket number already exists.');
                    } else {
                        // Save client with PI fields
                        $stmt = $conn->prepare(
                            "INSERT INTO clients (case_number, first_name, middle_name, last_name, date_of_birth, gender, status, supervision_type, assigned_officer, contact_number, address, start_date, pi_docket_number, criminal_case_number, court, offense, sentence, investigation_date, investigator) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                        );
                        $stmt->bind_param('sssssssssssssssssss', $case_number, $first_name, $middle_name, $last_name, $date_of_birth, $gender, $status, $supervision_type, $assigned_officer, $contact_number, $address, $start_date, $docket_number, $criminal_case_number, $court, $offense, $sentence, $investigation_date, $investigator);
                        $client_action = 'Created';

                        if ($stmt->execute()) {
                            $new_client_id = $stmt->insert_id;
                            logActivity($_SESSION['user_id'], "$client_action client", "Client ID: $new_client_id | Case #: $case_number");
                            redirect("client.php?client_id=$new_client_id&tab=pi");
                        } else {
                            $message = displayError('Error saving client.');
                        }
                        $stmt->close();
                    }
                }
            }
        }
        $active_tab = 'pi';
    } elseif (isset($_POST['save_psi'])) {
        if ($client_id) {
            // Save PSI only for existing client
            $docket_number = sanitizeInput($_POST['psi_docket_number'] ?? '');
            $offense = sanitizeInput($_POST['psi_offense'] ?? '');
            $payment = floatval($_POST['payment'] ?? 0);
            $payment_status = $_POST['payment_status'] ?? 'Pending';
            $psi_start_date = $_POST['psi_start_date_invest'] ?: null;
            $end_date = $_POST['end_date'] ?: null;
            $investigator = sanitizeInput($_POST['psi_investigator'] ?? '');

            if (empty($docket_number) || empty($offense)) {
                $message = displayError('Docket number and offense are required for Post-Sentence Investigation.');
            } else {
                // Check unique docket
                $stmt = $conn->prepare("SELECT id FROM post_sentence_investigations WHERE docket_number = ?" . ($psi ? " AND id != ?" : ""));
                if ($psi) {
                    $stmt->bind_param('si', $docket_number, $psi['id']);
                } else {
                    $stmt->bind_param('s', $docket_number);
                }
                $stmt->execute();
                $conflict = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($conflict) {
                    $message = displayError('Docket number already exists.');
                } else {
                    if ($psi) {
                        $stmt = $conn->prepare(
                            "UPDATE post_sentence_investigations SET docket_number=?, offense=?, payment=?, payment_status=?, address=?, start_date=?, end_date=?, investigator=? WHERE id=?"
                        );
                        $stmt->bind_param('sdssssssi', $docket_number, $offense, $payment, $payment_status, $client['address'], $psi_start_date, $end_date, $investigator, $psi['id']);
                        $action = 'Updated';
                    } else {
                        $stmt = $conn->prepare(
                            "INSERT INTO post_sentence_investigations (client_id, docket_number, offense, payment, payment_status, address, start_date, end_date, investigator) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                        );
                        $stmt->bind_param('issdsssss', $client_id, $docket_number, $offense, $payment, $payment_status, $client['address'], $psi_start_date, $end_date, $investigator);
                        $action = 'Created';
                    }

                    if ($stmt->execute()) {
                        logActivity($_SESSION['user_id'], "$action PSI record", "Client: {$client['case_number']} | Docket: $docket_number");
                        $message = displaySuccess('Post-Sentence Investigation saved successfully.');
                        // Reload PSI
                        $stmt = $conn->prepare("SELECT * FROM post_sentence_investigations WHERE client_id = ?");
                        $stmt->bind_param('i', $client_id);
                        $stmt->execute();
                        $psi = $stmt->get_result()->fetch_assoc();
                        $stmt->close();
                    } else {
                        $message = displayError('Error saving Post-Sentence Investigation.');
                    }
                    $stmt->close();
                }
            }
        } else {
            // Save Client and PSI for new client
            $case_number = sanitizeInput($_POST['psi_case_number'] ?? '');
            $first_name = sanitizeInput($_POST['psi_first_name'] ?? '');
            $middle_name = sanitizeInput($_POST['psi_middle_name'] ?? '');
            $last_name = sanitizeInput($_POST['psi_last_name'] ?? '');
            $date_of_birth = $_POST['psi_date_of_birth'] ?: null;
            $gender = $_POST['psi_gender'] ?? 'Male';
            $status = $_POST['psi_status'] ?? 'Active';
            $supervision_type = sanitizeInput($_POST['psi_supervision_type'] ?? '');
            $assigned_officer = sanitizeInput($_POST['psi_assigned_officer'] ?? '');
            $contact_number = sanitizeInput($_POST['psi_contact_number'] ?? '');
            $address = sanitizeInput($_POST['psi_address'] ?? '');
            $start_date = $_POST['psi_start_date'] ?: null;

            $docket_number = sanitizeInput($_POST['psi_docket_number'] ?? '');
            $offense = sanitizeInput($_POST['psi_offense'] ?? '');
            $payment = floatval($_POST['payment'] ?? 0);
            $payment_status = $_POST['payment_status'] ?? 'Pending';
            $psi_start_date = $_POST['psi_start_date_invest'] ?: null;
            $end_date = $_POST['end_date'] ?: null;
            $investigator = sanitizeInput($_POST['psi_investigator'] ?? '');

            if (empty($case_number) || empty($first_name) || empty($last_name) || empty($docket_number) || empty($offense)) {
                $message = displayError('All required fields must be filled for Post-Sentence Investigation.');
            } else {
                // Check unique case_number
                $stmt = $conn->prepare("SELECT id FROM clients WHERE case_number = ?");
                $stmt->bind_param('s', $case_number);
                $stmt->execute();
                $conflict = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($conflict) {
                    $message = displayError('Case number already exists.');
                } else {
                    // Check unique docket
                    $stmt = $conn->prepare("SELECT id FROM post_sentence_investigations WHERE docket_number = ?");
                    $stmt->bind_param('s', $docket_number);
                    $stmt->execute();
                    $conflict_psi = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($conflict_psi) {
                        $message = displayError('Docket number already exists.');
                    } else {
                        // Save client
                        $stmt = $conn->prepare(
                            "INSERT INTO clients (case_number, first_name, middle_name, last_name, date_of_birth, gender, status, supervision_type, assigned_officer, contact_number, address, start_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                        );
                        $stmt->bind_param('ssssssssssss', $case_number, $first_name, $middle_name, $last_name, $date_of_birth, $gender, $status, $supervision_type, $assigned_officer, $contact_number, $address, $start_date);
                        $client_action = 'Created';

                        if ($stmt->execute()) {
                            $new_client_id = $stmt->insert_id;
                            logActivity($_SESSION['user_id'], "$client_action client", "Client ID: $new_client_id | Case #: $case_number");

                            // Save PSI
                            $stmt = $conn->prepare(
                                "INSERT INTO post_sentence_investigations (client_id, docket_number, offense, payment, payment_status, address, start_date, end_date, investigator) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                            );
                            $stmt->bind_param('issdsssss', $new_client_id, $docket_number, $offense, $payment, $payment_status, $address, $psi_start_date, $end_date, $investigator);
                            $psi_action = 'Created';

                            if ($stmt->execute()) {
                                logActivity($_SESSION['user_id'], "$psi_action PSI record", "Client: {$case_number} | Docket: $docket_number");
                                redirect("client.php?client_id=$new_client_id&tab=psi");
                            } else {
                                $message = displayError('Error saving Post-Sentence Investigation.');
                            }
                        } else {
                            $message = displayError('Error saving client.');
                        }
                        $stmt->close();
                    }
                }
            }
        }
        $active_tab = 'psi';
    } elseif (isset($_POST['delete']) && $client_id) {
        $stmt = $conn->prepare("DELETE FROM clients WHERE id = ?");
        $stmt->bind_param('i', $client_id);
        $stmt->execute();
        $stmt->close();
        logActivity($_SESSION['user_id'], 'Deleted client', "Client ID: $client_id");
        redirect('clients.php?deleted=1');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $client_id ? 'Manage Client Investigations' : 'Add New Client'; ?> - Bukidnon Parole and Probation Office No.1</title>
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
        <h2><?php echo $client_id ? 'Manage Client Investigations' : 'Add New Client'; ?></h2>
        <p><?php echo $client_id ? 'Update investigation details for this client.' : 'Register a new client with Probation Investigation or Post-Sentence Investigation.'; ?></p>
    </section>

    <div class="container">
        <?php echo $message; ?>

        <?php if ($client_id): ?>
        <div class="mb-3">
            <form method="get" action="client.php" class="d-flex align-items-center gap-2">
                <label class="mb-0" for="selectClient">Select Client:</label>
                <select id="selectClient" name="client_id" class="form-select" style="max-width: 320px;">
                    <option value="">-- Select client --</option>
                    <?php foreach ($all_clients as $ac): ?>
                        <option value="<?php echo $ac['id']; ?>" <?php echo $client_id == $ac['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($ac['case_number'] . ' - ' . $ac['first_name'] . ' ' . $ac['last_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit">Go</button>
            </form>
        </div>
        <?php endif; ?>

        <ul class="nav nav-tabs" id="clientTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $active_tab === 'pi' ? 'active' : ''; ?>" id="pi-tab" data-bs-toggle="tab" data-bs-target="#pi" type="button" role="tab">Probation Investigation</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $active_tab === 'psi' ? 'active' : ''; ?>" id="psi-tab" data-bs-toggle="tab" data-bs-target="#psi" type="button" role="tab">Post-Sentence Investigation</button>
            </li>
        </ul>

        <div class="tab-content" id="clientTabContent">
            <!-- Probation Investigation Tab -->
            <div class="tab-pane fade <?php echo $active_tab === 'pi' ? 'show active' : ''; ?>" id="pi" role="tabpanel">
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><?php echo $client_id ? 'Probation Investigation' : 'Add Client with Probation Investigation'; ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                           
                            <h6 class="mb-3">Investigation Details</h6>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Docket # <span class="text-danger">*</span></label>
                                        <input type="text" name="pi_docket_number" class="form-control" required value="<?php echo htmlspecialchars($pi['docket_number'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Name</label>
                                        <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars(($client ? $client['first_name'] . ' ' . $client['last_name'] : '')); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Criminal Case Number <span class="text-danger">*</span></label>
                                        <input type="text" name="criminal_case_number" class="form-control" required value="<?php echo htmlspecialchars($pi['criminal_case_number'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Court <span class="text-danger">*</span></label>
                                        <input type="text" name="court" class="form-control" required value="<?php echo htmlspecialchars($pi['court'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Offense <span class="text-danger">*</span></label>
                                        <input type="text" name="offense" class="form-control" required value="<?php echo htmlspecialchars($pi['offense'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Sentence <span class="text-danger">*</span></label>
                                        <input type="text" name="sentence" class="form-control" required value="<?php echo htmlspecialchars($pi['sentence'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Address</label>
                                        <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($client['address'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Investigation Date</label>
                                        <input type="date" name="investigation_date" class="form-control" value="<?php echo htmlspecialchars($pi['investigation_date'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Investigator</label>
                                <input type="text" name="investigator" class="form-control" value="<?php echo htmlspecialchars($pi['investigator'] ?? ''); ?>">
                            </div>

                            <div class="d-flex justify-content-between">
                                <button type="submit" name="save_pi" class="btn btn-primary"><?php echo $client_id ? 'Save Probation Investigation' : 'Create Client & Save Probation Investigation'; ?></button>
                                <?php if ($client_id): ?>
                                    <button type="submit" name="delete" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this client? This cannot be undone.');">Delete Client</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Post-Sentence Investigation Tab -->
            <div class="tab-pane fade <?php echo $active_tab === 'psi' ? 'show active' : ''; ?>" id="psi" role="tabpanel">
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><?php echo $client_id ? 'Post-Sentence Investigation' : 'Add Client with Post-Sentence Investigation'; ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                         
                            <h6 class="mb-3">Investigation Details</h6>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Docket # <span class="text-danger">*</span></label>
                                        <input type="text" name="psi_docket_number" class="form-control" required value="<?php echo htmlspecialchars($psi['docket_number'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Name</label>
                                        <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars(($client ? $client['first_name'] . ' ' . $client['last_name'] : '')); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Offense <span class="text-danger">*</span></label>
                                        <input type="text" name="psi_offense" class="form-control" required value="<?php echo htmlspecialchars($psi['offense'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Payment</label>
                                        <div class="input-group">
                                            <span class="input-group-text">₱</span>
                                            <input type="number" name="payment" class="form-control" step="0.01" min="0" value="<?php echo htmlspecialchars($psi['payment'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Payment Status</label>
                                        <select name="payment_status" class="form-control">
                                            <option value="Pending" <?php echo ($psi['payment_status'] ?? 'Pending') === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="Paid" <?php echo ($psi['payment_status'] ?? 'Pending') === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                                            <option value="Partial" <?php echo ($psi['payment_status'] ?? 'Pending') === 'Partial' ? 'selected' : ''; ?>>Partial</option>
                                            <option value="Exempted" <?php echo ($psi['payment_status'] ?? 'Pending') === 'Exempted' ? 'selected' : ''; ?>>Exempted</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Address</label>
                                        <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($client['address'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Date Start</label>
                                        <input type="date" name="psi_start_date_invest" class="form-control" value="<?php echo htmlspecialchars($psi['start_date'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Date End</label>
                                        <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($psi['end_date'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Investigator</label>
                                        <input type="text" name="psi_investigator" class="form-control" value="<?php echo htmlspecialchars($psi['investigator'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between">
                                <button type="submit" name="save_psi" class="btn btn-primary"><?php echo $client_id ? 'Save Post-Sentence Investigation' : 'Create Client & Save Post-Sentence Investigation'; ?></button>
                                <?php if ($client_id): ?>
                                    <button type="submit" name="delete" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this client? This cannot be undone.');">Delete Client</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<footer>
    <div class="footer-content">
        <p>&copy; 2026 Bukidnon Parole and Probation Office No.1. All rights reserved. | For authorized use only.</p>
    </div>
</footer>

<div class="text-center mt-4">
    <a href="clients.php" class="btn btn-outline-primary btn-lg">
        <i class="fas fa-users me-2"></i>Back to Clients
    </a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
