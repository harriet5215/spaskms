<?php
/**
 * SISTEM PINJAMAN ASET ICT SKM NEGERI SABAH (SPASKMS)
 * Database Configuration
 * 
 * File ini mengandungi konfigurasi sambungan ke database MySQL
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'spaskms');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Sambungan gagal: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8");

// Define base URL
define('BASE_URL', 'http://localhost/spaskms/');

// Define app name
define('APP_NAME', 'SPASKMS - Sistem Pinjaman Aset ICT SKM Negeri Sabah');

// Define session timeout (dalam minit)
define('SESSION_TIMEOUT', 30);

// Email Configuration (Gmail SMTP)
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'your-email@gmail.com'); // Tukar dengan email anda
define('MAIL_PASSWORD', 'your-app-password');    // Tukar dengan app password Gmail
define('MAIL_FROM', 'noreply@spaskms.gov.my');
define('MAIL_FROM_NAME', 'SPASKMS System');

// WhatsApp Configuration (menggunakan Twilio)
define('TWILIO_ACCOUNT_SID', 'your-account-sid');   // Tukar dengan Twilio SID anda
define('TWILIO_AUTH_TOKEN', 'your-auth-token');     // Tukar dengan Twilio token anda
define('TWILIO_PHONE_NUMBER', '+1234567890');       // Tukar dengan Twilio phone number

// Pagination
define('ITEMS_PER_PAGE', 10);

// File upload settings
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

?>
