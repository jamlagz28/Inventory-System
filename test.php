<?php
// Test page to verify registration and login functionality
session_start();
require_once 'includes/config.php';

echo "<h1>System Test</h1>";

// Check database connection
try {
    $conn = getDBConnection();
    echo "<p style='color: green;'>✓ Database connection successful</p>";

    // Check if users table exists
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✓ Users table exists</p>";

        // Check if admin user exists
        $stmt = $conn->prepare("SELECT id, username, role FROM users WHERE username = 'admin'");
        $stmt->execute();
        $admin_result = $stmt->get_result();

        if ($admin_result->num_rows > 0) {
            $admin = $admin_result->fetch_assoc();
            echo "<p style='color: green;'>✓ Admin user exists: " . htmlspecialchars($admin['username']) . " (Role: " . htmlspecialchars($admin['role']) . ")</p>";
        } else {
            echo "<p style='color: red;'>✗ Admin user not found</p>";
        }
        $stmt->close();

        // Count total users
        $user_count = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
        echo "<p style='color: blue;'>ℹ Total registered users: " . $user_count . "</p>";

    } else {
        echo "<p style='color: red;'>✗ Users table does not exist</p>";
    }

    $conn->close();

} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database error: " . $e->getMessage() . "</p>";
}

// Check session
if (isset($_SESSION['user_id'])) {
    echo "<p style='color: green;'>✓ User is logged in: " . htmlspecialchars($_SESSION['username']) . "</p>";
    echo "<p><a href='dashboard.php'>Go to Dashboard</a> | <a href='logout.php'>Logout</a></p>";
} else {
    echo "<p style='color: orange;'>⚠ No user is currently logged in</p>";
    echo "<p><a href='index.php'>Go to Login</a> | <a href='signup.php'>Go to Sign Up</a></p>";
}

echo "<hr>";
echo "<h2>Test Registration Flow</h2>";
echo "<p>To test the complete flow:</p>";
echo "<ol>";
echo "<li><a href='includes/setup.php'>Run database setup</a> (if not done already)</li>";
echo "<li><a href='signup.php'>Create a new user account</a></li>";
echo "<li><a href='index.php'>Login with the new account</a></li>";
echo "<li><a href='dashboard.php'>Access the dashboard</a></li>";
echo "</ol>";

echo "<h2>Default Test Credentials</h2>";
echo "<ul>";
echo "<li><strong>Username:</strong> admin</li>";
echo "<li><strong>Password:</strong> admin123</li>";
echo "<li><strong>Role:</strong> Admin</li>";
echo "</ul>";
?>