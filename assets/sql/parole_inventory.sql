-- Database creation for Bukidnon Parole and Probation Office No.1 Inventory System
-- Run this script in phpMyAdmin or MySQL command line

-- Create database
CREATE DATABASE IF NOT EXISTS parole_inventory;
USE parole_inventory;

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Staff Viewing', 'Staff Main', 'Admin') NOT NULL DEFAULT 'Staff Viewing',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default admin user (password: admin123 - hashed)
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@paroleoffice1.gov', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin')
ON DUPLICATE KEY UPDATE username=username;

-- Create sessions table for better session management (optional)
CREATE TABLE IF NOT EXISTS user_sessions (
    session_id VARCHAR(255) PRIMARY KEY,
    user_id INT NOT NULL,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
-- Create audit log table for tracking user activities (optional)
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert sample audit entry
INSERT INTO audit_log (user_id, action, details) VALUES
(1, 'System Initialization', 'Default admin user created');

-- Create clients table for parolees/probationers
CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_number VARCHAR(50) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100),
    date_of_birth DATE,
    gender ENUM('Male', 'Female', 'Other'),
    address TEXT,
    contact_number VARCHAR(20),
    email VARCHAR(100),
    status ENUM('Active', 'Terminated', 'Revoked', 'Denied') NOT NULL DEFAULT 'Active',
    supervision_type ENUM('Parole', 'Probation') NOT NULL,
    start_date DATE,
    end_date DATE,
    assigned_officer VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert sample clients
INSERT INTO clients (case_number, first_name, last_name, middle_name, date_of_birth, gender, address, contact_number, status, supervision_type, start_date, end_date, assigned_officer) VALUES
('CASE-001', 'Juan', 'Dela Cruz', 'Santos', '1985-03-15', 'Male', '123 Main St, Malaybalay City, Bukidnon', '09123456789', 'Active', 'Parole', '2023-01-01', '2025-01-01', 'Officer Reyes'),
('CASE-002', 'Maria', 'Garcia', 'Lopez', '1990-07-22', 'Female', '456 Oak Ave, Valencia City, Bukidnon', '09987654321', 'Active', 'Probation', '2023-06-01', '2024-06-01', 'Officer Santos'),
('CASE-003', 'Pedro', 'Reyes', 'Mendoza', '1978-11-10', 'Male', '789 Pine Rd, Maramag, Bukidnon', '09112233445', 'Terminated', 'Parole', '2022-01-01', '2024-01-01', 'Officer Cruz'),
('CASE-004', 'Ana', 'Santos', 'Rizal', '1982-05-08', 'Female', '321 Elm St, Quezon, Bukidnon', '09223344556', 'Revoked', 'Parole', '2023-03-01', '2025-03-01', 'Officer Mendoza'),
('CASE-005', 'Carlos', 'Lopez', 'Torres', '1975-12-20', 'Male', '654 Cedar Ave, Don Carlos, Bukidnon', '09334455667', 'Denied', 'Probation', '2023-08-01', '2024-08-01', 'Officer Garcia')
ON DUPLICATE KEY UPDATE case_number=case_number;

-- Create parole_investigations table
CREATE TABLE IF NOT EXISTS parole_investigations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    docket_number VARCHAR(50) NOT NULL UNIQUE,
    criminal_case_number VARCHAR(100) NOT NULL,
    court VARCHAR(200) NOT NULL,
    offense TEXT NOT NULL,
    sentence TEXT NOT NULL,
    address TEXT,
    investigation_date DATE,
    investigator VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
);

-- Insert sample parole investigations
INSERT INTO parole_investigations (client_id, docket_number, criminal_case_number, court, offense, sentence, address, investigation_date, investigator) VALUES
(1, 'DOCKET-001', 'CRIM-2022-001', 'Regional Trial Court Branch 1, Malaybalay City', 'Robbery with Violence', '12 years imprisonment', '123 Main St, Malaybalay City, Bukidnon', '2023-01-15', 'Investigator Cruz'),
(2, 'DOCKET-002', 'CRIM-2023-045', 'Municipal Trial Court, Valencia City', 'Theft', '2 years probation', '456 Oak Ave, Valencia City, Bukidnon', '2023-06-10', 'Investigator Santos'),
(3, 'DOCKET-003', 'CRIM-2021-078', 'Regional Trial Court Branch 2, Maramag', 'Drug Possession', '8 years imprisonment', '789 Pine Rd, Maramag, Bukidnon', '2022-02-20', 'Investigator Reyes'),
(4, 'DOCKET-004', 'CRIM-2022-112', 'Regional Trial Court Branch 3, Quezon', 'Fraud', '5 years imprisonment', '321 Elm St, Quezon, Bukidnon', '2023-03-05', 'Investigator Lopez'),
(5, 'DOCKET-005', 'CRIM-2023-089', 'Municipal Trial Court, Don Carlos', 'Assault', '3 years probation', '654 Cedar Ave, Don Carlos, Bukidnon', '2023-08-15', 'Investigator Garcia');

-- Create post_sentence_investigations table
CREATE TABLE IF NOT EXISTS post_sentence_investigations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    docket_number VARCHAR(50) NOT NULL UNIQUE,
    offense TEXT NOT NULL,
    payment DECIMAL(10,2),
    payment_status ENUM('Paid', 'Pending', 'Partial', 'Exempted') DEFAULT 'Pending',
    address TEXT,
    start_date DATE,
    end_date DATE,
    investigator VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
);

-- Insert sample post-sentence investigations
INSERT INTO post_sentence_investigations (client_id, docket_number, offense, payment, payment_status, address, start_date, end_date, investigator) VALUES
(1, 'PSI-001', 'Robbery with Violence', 5000.00, 'Partial', '123 Main St, Malaybalay City, Bukidnon', '2023-01-01', '2025-01-01', 'Investigator Mendoza'),
(2, 'PSI-002', 'Theft', 2500.00, 'Paid', '456 Oak Ave, Valencia City, Bukidnon', '2023-06-01', '2024-06-01', 'Investigator Reyes'),
(3, 'PSI-003', 'Drug Possession', 7500.00, 'Pending', '789 Pine Rd, Maramag, Bukidnon', '2022-01-01', '2024-01-01', 'Investigator Santos'),
(4, 'PSI-004', 'Fraud', 3000.00, 'Paid', '321 Elm St, Quezon, Bukidnon', '2023-03-01', '2025-03-01', 'Investigator Garcia'),
(5, 'PSI-005', 'Assault', 4000.00, 'Exempted', '654 Cedar Ave, Don Carlos, Bukidnon', '2023-08-01', '2024-08-01', 'Investigator Cruz');

-- Create indexes for better performance
CREATE INDEX idx_username ON users(username);
CREATE INDEX idx_email ON users(email);
CREATE INDEX idx_user_sessions_user_id ON user_sessions(user_id);
CREATE INDEX idx_audit_log_user_id ON audit_log(user_id);
CREATE INDEX idx_audit_log_created_at ON audit_log(created_at);
CREATE INDEX idx_clients_case_number ON clients(case_number);
CREATE INDEX idx_clients_name ON clients(last_name, first_name);
CREATE INDEX idx_clients_status ON clients(status);
CREATE INDEX idx_clients_supervision_type ON clients(supervision_type);
CREATE INDEX idx_parole_investigations_client_id ON parole_investigations(client_id);
CREATE INDEX idx_parole_investigations_docket_number ON parole_investigations(docket_number);
CREATE INDEX idx_post_sentence_investigations_client_id ON post_sentence_investigations(client_id);
CREATE INDEX idx_post_sentence_investigations_docket_number ON post_sentence_investigations(docket_number);