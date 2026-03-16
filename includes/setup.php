<?php
// Database setup script for Bukidnon Parole and Probation Office No.1 Inventory System
require_once 'config.php';

echo "<h1>Database Setup</h1>";

try {
    $conn = getDBConnection();
    echo "<p style='color: green;'>✓ Database connection successful!</p>";

    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('Staff Viewing', 'Staff Main', 'Admin') NOT NULL DEFAULT 'Staff Viewing',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";

    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'>✓ Users table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating users table: " . $conn->error . "</p>";
    }

    // Create sessions table
    $sql = "CREATE TABLE IF NOT EXISTS user_sessions (
        session_id VARCHAR(255) PRIMARY KEY,
        user_id INT NOT NULL,
        login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        ip_address VARCHAR(45),
        user_agent TEXT,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";

    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'>✓ User sessions table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating user sessions table: " . $conn->error . "</p>";
    }

    // Create audit log table
    $sql = "CREATE TABLE IF NOT EXISTS audit_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        action VARCHAR(100) NOT NULL,
        details TEXT,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )";

    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'>✓ Audit log table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating audit log table: " . $conn->error . "</p>";
    }

    // Create clients table
    $sql = "CREATE TABLE IF NOT EXISTS clients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        case_number VARCHAR(100) NOT NULL UNIQUE,
        first_name VARCHAR(100) NOT NULL,
        middle_name VARCHAR(100) DEFAULT NULL,
        last_name VARCHAR(100) NOT NULL,
        date_of_birth DATE DEFAULT NULL,
        gender ENUM('Male', 'Female', 'Other') DEFAULT 'Male',
        status ENUM('Active', 'Terminated', 'Revoked', 'Denied') DEFAULT 'Active',
        supervision_type VARCHAR(100) DEFAULT NULL,
        assigned_officer VARCHAR(100) DEFAULT NULL,
        contact_number VARCHAR(50) DEFAULT NULL,
        address VARCHAR(255) DEFAULT NULL,
        start_date DATE DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";

    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'>✓ Clients table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating clients table: " . $conn->error . "</p>";
    }

    // Create parole investigations table
    $sql = "CREATE TABLE IF NOT EXISTS parole_investigations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        docket_number VARCHAR(100) NOT NULL UNIQUE,
        criminal_case_number VARCHAR(100) DEFAULT NULL,
        court VARCHAR(255) DEFAULT NULL,
        offense TEXT DEFAULT NULL,
        sentence VARCHAR(255) DEFAULT NULL,
        address VARCHAR(255) DEFAULT NULL,
        investigation_date DATE DEFAULT NULL,
        investigator VARCHAR(255) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
    )";

    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'>✓ Parole investigations table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating parole investigations table: " . $conn->error . "</p>";
    }

    // Create post-sentence investigations table
    $sql = "CREATE TABLE IF NOT EXISTS post_sentence_investigations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        docket_number VARCHAR(100) NOT NULL UNIQUE,
        offense TEXT DEFAULT NULL,
        payment DECIMAL(12,2) DEFAULT 0.00,
        payment_status ENUM('Pending', 'Paid', 'Partial', 'Exempted') DEFAULT 'Pending',
        address VARCHAR(255) DEFAULT NULL,
        start_date DATE DEFAULT NULL,
        end_date DATE DEFAULT NULL,
        investigator VARCHAR(255) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
    )";

    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'>✓ Post-sentence investigations table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating post-sentence investigations table: " . $conn->error . "</p>";
    }

    // Insert default admin user
    $hashed_password = hashPassword('admin123');
    $sql = "INSERT INTO users (username, email, password, role) VALUES
            ('admin', 'admin@paroleoffice1.gov', ?, 'Admin')
            ON DUPLICATE KEY UPDATE username=username";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $hashed_password);

    if ($stmt->execute()) {
        echo "<p style='color: green;'>✓ Default admin user created/updated successfully!</p>";
        echo "<p><strong>Default login credentials:</strong></p>";
        echo "<ul>";
        echo "<li>Username: admin</li>";
        echo "<li>Password: admin123</li>";
        echo "<li>Role: Admin</li>";
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>✗ Error creating admin user: " . $stmt->error . "</p>";
    }

    // Create indexes
    $indexes = [
        "CREATE INDEX IF NOT EXISTS idx_username ON users(username)",
        "CREATE INDEX IF NOT EXISTS idx_email ON users(email)",
        "CREATE INDEX IF NOT EXISTS idx_user_sessions_user_id ON user_sessions(user_id)",
        "CREATE INDEX IF NOT EXISTS idx_audit_log_user_id ON audit_log(user_id)",
        "CREATE INDEX IF NOT EXISTS idx_audit_log_created_at ON audit_log(created_at)"
    ];

    foreach ($indexes as $index_sql) {
        if ($conn->query($index_sql) === TRUE) {
            echo "<p style='color: green;'>✓ Index created successfully!</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Warning creating index: " . $conn->error . "</p>";
        }
    }

    $conn->close();
    echo "<hr>";
    echo "<p style='color: green; font-weight: bold;'>Database setup completed successfully!</p>";
    echo "<p><a href='index.php'>Go to Login Page</a></p>";

} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database setup failed: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database configuration in config.php</p>";
}
?>