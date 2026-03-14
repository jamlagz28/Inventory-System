<?php
session_start();
require_once 'includes/config.php'; // All functions live here
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Official Inventory System for Bukidnon Parole and Probation Office No.1 - Secure access for authorized personnel only.">
    <meta name="keywords" content="Bukidnon, Parole, Probation, Office, Inventory, System, Management">
    <title>Bukidnon Parole and Probation Office No.1 - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header>
    <div class="header-content">
        <div class="logo">
            <h1>Bukidnon Parole and Probation Office No.1</h1>
            <div class="tagline">Inventory Management System</div>
        </div>
        <div class="contact-info">
            <small>Secure Access Portal</small>
        </div>
    </div>
</header>

<main>
    <div class="container">
        <section class="hero-section">
            <h2>Welcome to Our Inventory System</h2>
            <p>Manage parole and probation records efficiently and securely. This system is designed for authorized personnel to track, update, and maintain inventory data with the highest standards of confidentiality and accuracy.</p>
        </section>

        <section class="login-section">
            <div class="login-container">
                <h3>User Login</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="form-control" required placeholder="Enter your username">
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required placeholder="Enter your password">
                    </div>
                    <button type="submit" class="btn btn-primary mt-3">Access System</button>
                </form>
                <p class="text-center mt-3">Don't have an account? <a href="signup.php">Sign Up here</a></p>

                <?php
                // Use a separate connection only for setup check, do NOT close it
                try {
                    $setupConn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
                    if ($setupConn->connect_error) throw new Exception($setupConn->connect_error);

                    $result = $setupConn->query("SHOW TABLES LIKE 'users'");
                    if ($result->num_rows == 0) {
                        echo '<div class="alert alert-warning">Database not set up yet. <a href="includes/setup.php">Click here to set up the database</a>.</div>';
                    }
                    $setupConn->close(); // okay here since it's a separate temporary connection
                } catch (Exception $e) {
                    echo '<div class="alert alert-danger">Database connection error: ' . $e->getMessage() . '. <a href="includes/setup.php">Set up database</a>.</div>';
                }

                // Handle login
                if ($_SERVER['REQUEST_METHOD'] == 'POST') {

                    $username = sanitizeInput($_POST['username']);
                    $password = $_POST['password'];

                    // Use a fresh connection from getDBConnection()
                    $conn = getDBConnection();

                    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username = ?");
                    if ($stmt === false) {
                        die("Prepare failed: " . $conn->error);
                    }
                    $stmt->bind_param("s", $username);
                    $stmt->execute();

                    $result = $stmt->get_result();

                    if ($result && $result->num_rows === 1) {
                        $user = $result->fetch_assoc();

                        if (verifyPassword($password, $user['password'])) {
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['username'] = $username;
                            $_SESSION['role'] = $user['role'];

                            // Log activity
                            logActivity($user['id'], 'Login', 'Successful login');

                            // Redirect to dashboard immediately
                            header("Location: dashboard.php");
                            exit();
                        } else {
                            echo '<div class="alert alert-danger">Invalid username or password.</div>';
                        }
                    } else {
                        echo '<div class="alert alert-danger">Invalid username or password.</div>';
                    }

                    $stmt->close();
                    $conn->close(); // only close this main connection
                }
                ?>

            </div>
        </section>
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