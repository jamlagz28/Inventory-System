# Bukidnon Parole and Probation Office No.1 - Inventory System

## Quick Start
1. Start XAMPP (Apache and MySQL)
2. Open your browser and go to: `http://localhost/Solo%20Inventory%20System/setup.php`
3. The setup script will create all database tables automatically
4. Use the default admin credentials to login

## Overview
This is the official landing page and login portal for the Bukidnon Parole and Probation Office No.1 Inventory Management System. The system is designed to provide secure access for authorized personnel to manage inventory data related to parole and probation records.

## Features
- Professional, responsive design
- Secure user authentication with database
- Role-based access control (Staff Viewing, Staff Main, Admin)
- User registration system with role selection
- Password hashing for security
- Audit logging
- Bootstrap-based UI for modern appearance
- Mobile-friendly layout

## Setup Instructions
1. Ensure you have XAMPP installed and running.
2. Place the project files in `C:\xampp\htdocs\Solo Inventory System\`
3. Start Apache and MySQL in XAMPP control panel.
4. Access the site at: `http://localhost/Solo%20Inventory%20System/`

## Usage
- Navigate to the login page.
- Enter valid credentials (default: username `admin`, password `admin123`).
- If you don't have an account, click "Sign Up here" to register and select your role (Staff Viewing or Staff Main).
- Upon successful login, you'll be granted access to the system based on your role permissions.

## Testing
- Visit `http://localhost/Solo%20Inventory%20System/test.php` to verify system functionality
- The test page checks database connection, table existence, and user authentication

## Troubleshooting
- **"Table doesn't exist" error**: Run `setup.php` to create database tables
- **Cannot login after registration**: Check that passwords match and meet requirements (6+ characters)
- **Database connection error**: Ensure XAMPP MySQL is running and config.php has correct credentials
- **Permission errors**: Check user roles in the dashboard - different roles have different access levels

## Database Setup
1. Start XAMPP and ensure MySQL is running.
2. Open your browser and go to: `http://localhost/Solo%20Inventory%20System/setup.php`
3. The setup script will automatically create all necessary tables and the default admin user.
4. Alternatively, you can manually import `parole_inventory.sql` into phpMyAdmin.

**Default Admin Credentials:**
- Username: `admin`
- Password: `admin123`
- Role: `Admin`

## User Roles
The system supports three user roles with different permissions:
- **Staff Viewing**: Can view inventory and reports (read-only access)
- **Staff Main**: Can manage inventory (full CRUD operations) and view reports
- **Admin**: Full system access including user management and audit logs

## Testing
- Visit `http://localhost/Solo%20Inventory%20System/test.php` to verify system functionality
- The test page checks database connection, table existence, and user authentication

## Troubleshooting
This implementation uses database-backed authentication with password hashing. For production, ensure proper security measures like HTTPS, input validation, and regular security audits.

## Technologies Used
- HTML5
- CSS3
- PHP
- Bootstrap 5

## Troubleshooting
- If the page doesn't load, ensure XAMPP is running and the file paths are correct.
- For styling issues, check that `style.css` is in the same directory.
- If login fails, verify the credentials and PHP configuration.

## Contact
For support or inquiries, contact the IT department of Bukidnon Parole and Probation Office No.1.