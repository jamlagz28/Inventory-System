<?php
session_start();
require_once 'includes/config.php'; // All functions (hashPassword, verifyPassword, logActivity) live here
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sign Up for Bukidnon Parole and Probation Office No.1 Inventory System">
    <title>Sign Up - Bukidnon Parole and Probation Office No.1</title>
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
            <h2>Create Your Account</h2>
            <p>Join our secure inventory management system. Registration is for authorized personnel only.</p>
        </section>

        <section class="login-section">
            <div class="login-container">
            <h3>Staff Registration</h3>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" required placeholder="Choose a username" minlength="3" maxlength="50">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" required placeholder="Enter your email" maxlength="100">
                </div>
                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="">Select your role</option>
                        <option value="Staff Viewing">Staff Viewing</option>
                        <option value="Staff Main">Staff Main</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required placeholder="Create a password" minlength="6">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required placeholder="Confirm your password">
                </div>
                <button type="submit" class="btn btn-primary mt-3">Register</button>
            </form>
            <p class="text-center mt-3">Already have an account? <a href="index.php">Login here</a></p>

            <?php
            // Check if database tables exist (temporary separate connection)
            try {
                $setupConn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
                if ($setupConn->connect_error) throw new Exception($setupConn->connect_error);

                $result = $setupConn->query("SHOW TABLES LIKE 'users'");
                if ($result->num_rows == 0) {
                    echo '<div class="alert alert-warning">Database not set up yet. <a href="includes/setup.php">Click here to set up the database</a>.</div>';
                }
                $setupConn->close(); // okay, this is separate
            } catch (Exception $e) {
                echo '<div class="alert alert-danger">Database connection error: ' . $e->getMessage() . '. <a href="includes/setup.php">Set up database</a>.</div>';
            }

            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                $username = sanitizeInput($_POST['username']);
                $email = sanitizeInput($_POST['email']);
                $role = sanitizeInput($_POST['role']);
                $password = $_POST['password'];
                $confirm_password = $_POST['confirm_password'];

                $errors = [];

                // Validation
                if ($password !== $confirm_password) $errors[] = "Passwords do not match.";
                if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters long.";
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
                if (strlen($username) < 3) $errors[] = "Username must be at least 3 characters long.";
                if (empty($role) || !in_array($role, ['Staff Viewing', 'Staff Main'])) $errors[] = "Please select a valid role.";

                if (empty($errors)) {
                    $conn = getDBConnection(); // main connection for registration

                    $hashed_password = hashPassword($password);

                    // Check if username or email already exists
                    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                    if ($stmt === false) die("Prepare failed: " . $conn->error);
                    $stmt->bind_param("ss", $username, $email);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows > 0) {
                        echo '<div class="alert alert-danger">Username or email already exists.</div>';
                    } else {
                        // Insert new user
                        $stmt_insert = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
                        if ($stmt_insert === false) die("Prepare failed: " . $conn->error);
                        $stmt_insert->bind_param("ssss", $username, $email, $hashed_password, $role);

                        if ($stmt_insert->execute()) {
                            $user_id = $conn->insert_id;
                            logActivity($user_id, 'Registration', 'User account created');
                            echo '<div class="alert alert-success">Registration successful! Redirecting to login...</div>';
                            echo '<script>
                                setTimeout(function() {
                                    window.location.href = "index.php";
                                }, 2000);
                            </script>';
                        } else {
                            echo '<div class="alert alert-danger">Registration failed: ' . $stmt_insert->error . '</div>';
                        }

                        $stmt_insert->close();
                    }

                    $stmt->close();
                    $conn->close(); // only close after all operations
                } else {
                    echo '<div class="alert alert-danger"><ul>';
                    foreach ($errors as $error) echo '<li>' . $error . '</li>';
                    echo '</ul></div>';
                }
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