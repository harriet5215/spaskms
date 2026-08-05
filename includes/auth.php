<?php
/**
 * SISTEM PINJAMAN ASET ICT SKM NEGERI SABAH (SPASKMS)
 * Authentication Functions
 * 
 * File ini mengandungi fungsi-fungsi untuk authentication
 */

// Start session jika belum dimulai
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../config/database.php');

/**
 * Check if user is logged in
 */
if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

/**
 * Redirect to login if not logged in
 */
if (!function_exists('require_login')) {
    function require_login() {
        if (!is_logged_in()) {
            header('Location: ' . BASE_URL . 'login.php');
            exit();
        }
    }
}

/**
 * Check if user has specific role
 */
if (!function_exists('has_role')) {
    function has_role($role) {
        return isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }
}

/**
 * Check if user is admin or super admin
 */
if (!function_exists('is_admin')) {
    function is_admin() {
        return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'super_admin']);
    }
}

/**
 * Check if user is super admin
 */
if (!function_exists('is_super_admin')) {
    function is_super_admin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin';
    }
}

/**
 * Get current logged in user info
 */
if (!function_exists('get_current_user')) {
    function get_current_user() {
        global $conn;
        
        if (!is_logged_in()) {
            return null;
        }
        
        $user_id = $_SESSION['user_id'];
        $query = "SELECT * FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
}

/**
 * Login user
 */
if (!function_exists('login_user')) {
    function login_user($username, $password) {
        global $conn;
        
        $query = "SELECT user_id, username, password, email, full_name, role, status FROM users WHERE username = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Check if user is active
            if ($user['status'] !== 'active') {
                return ['success' => false, 'message' => 'Akaun anda tidak aktif'];
            }
            
            // Verify password
            $password_hash = hash('sha256', $password);
            if ($user['password'] === $password_hash) {
                // Set session
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                
                // Log audit
                log_audit($_SESSION['user_id'], 'LOGIN', 'users', $user['user_id'], null, null);
                
                return ['success' => true, 'message' => 'Login berjaya'];
            } else {
                return ['success' => false, 'message' => 'Password salah'];
            }
        } else {
            return ['success' => false, 'message' => 'Nama pengguna tidak ditemui'];
        }
    }
}

/**
 * Logout user
 */
if (!function_exists('logout_user')) {
    function logout_user() {
        global $conn;
        
        if (is_logged_in()) {
            log_audit($_SESSION['user_id'], 'LOGOUT', 'users', $_SESSION['user_id'], null, null);
        }
        
        session_destroy();
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

/**
 * Create notification
 */
if (!function_exists('create_notification')) {
    function create_notification($user_id, $loan_id, $type, $message) {
        global $conn;
        
        $query = "INSERT INTO notifications (user_id, loan_id, notification_type, message, read_status) VALUES (?, ?, ?, ?, 0)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('iiss', $user_id, $loan_id, $type, $message);
        
        return $stmt->execute();
    }
}

/**
 * Send email notification
 */
if (!function_exists('send_email_notification')) {
    function send_email_notification($to_email, $subject, $body) {
        try {
            // Gunakan mail() untuk simple email atau setup PHPMailer untuk SMTP
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
            $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM . ">" . "\r\n";
            
            $result = mail($to_email, $subject, $body, $headers);
            
            if ($result) {
                log_audit($_SESSION['user_id'] ?? null, 'SEND_EMAIL', 'notifications', null, null, 'Email sent to ' . $to_email);
            }
            
            return $result;
        } catch (Exception $e) {
            log_audit($_SESSION['user_id'] ?? null, 'EMAIL_ERROR', 'notifications', null, null, $e->getMessage());
            return false;
        }
    }
}

/**
 * Send WhatsApp notification
 */
if (!function_exists('send_whatsapp_notification')) {
    function send_whatsapp_notification($phone_number, $message) {
        try {
            $curl = curl_init();
            
            curl_setopt_array($curl, array(
                CURLOPT_URL => 'https://api.twilio.com/2010-04-01/Accounts/' . TWILIO_ACCOUNT_SID . '/Messages.json',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => 'From=whatsapp:' . TWILIO_PHONE_NUMBER . '&To=whatsapp:' . $phone_number . '&Body=' . urlencode($message),
                CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
                CURLOPT_USERPWD => TWILIO_ACCOUNT_SID . ':' . TWILIO_AUTH_TOKEN,
            ));
            
            $response = curl_exec($curl);
            curl_close($curl);
            
            if ($response) {
                log_audit($_SESSION['user_id'] ?? null, 'SEND_WHATSAPP', 'notifications', null, null, 'WhatsApp sent to ' . $phone_number);
                return true;
            }
            
            return false;
        } catch (Exception $e) {
            log_audit($_SESSION['user_id'] ?? null, 'WHATSAPP_ERROR', 'notifications', null, null, $e->getMessage());
            return false;
        }
    }
}

/**
 * Log audit trail
 */
if (!function_exists('log_audit')) {
    function log_audit($user_id, $action, $table_name, $record_id, $old_value, $new_value) {
        global $conn;
        
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $query = "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_value, new_value, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('issiisss', $user_id, $action, $table_name, $record_id, $old_value, $new_value, $ip_address, $user_agent);
        
        return $stmt->execute();
    }
}

?>
