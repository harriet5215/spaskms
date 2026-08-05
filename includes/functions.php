<?php
/**
 * SISTEM PINJAMAN ASET ICT SKM NEGERI SABAH (SPASKMS)
 * General Functions
 * 
 * File ini mengandungi fungsi-fungsi umum sistem
 */

require_once(__DIR__ . '/../config/database.php');

/**
 * Sanitize input
 */
function sanitize($input) {
    global $conn;
    return $conn->real_escape_string(htmlspecialchars(strip_tags($input)));
}

/**
 * Get user by ID
 */
function get_user_by_id($user_id) {
    global $conn;
    
    $query = "SELECT * FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get asset by ID
 */
function get_asset_by_id($asset_id) {
    global $conn;
    
    $query = "SELECT a.*, c.category_name FROM assets a LEFT JOIN asset_categories c ON a.category_id = c.category_id WHERE a.asset_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $asset_id);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get loan by ID
 */
function get_loan_by_id($loan_id) {
    global $conn;
    
    $query = "SELECT l.*, u.full_name as borrower_name, a.asset_name, a.asset_code FROM loans l 
              JOIN users u ON l.user_id = u.user_id 
              JOIN assets a ON l.asset_id = a.asset_id 
              WHERE l.loan_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $loan_id);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get all users
 */
function get_all_users($limit = 10, $offset = 0) {
    global $conn;
    
    $query = "SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $limit, $offset);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Count total users
 */
function count_users() {
    global $conn;
    
    $query = "SELECT COUNT(*) as total FROM users";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    
    return $row['total'];
}

/**
 * Get all assets
 */
function get_all_assets($limit = 10, $offset = 0) {
    global $conn;
    
    $query = "SELECT a.*, c.category_name FROM assets a LEFT JOIN asset_categories c ON a.category_id = c.category_id ORDER BY a.created_at DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $limit, $offset);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get available assets
 */
function get_available_assets() {
    global $conn;
    
    $status = 'available';
    $query = "SELECT a.*, c.category_name FROM assets a LEFT JOIN asset_categories c ON a.category_id = c.category_id WHERE a.status = ? ORDER BY a.asset_name";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('s', $status);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Count total assets
 */
function count_assets() {
    global $conn;
    
    $query = "SELECT COUNT(*) as total FROM assets";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    
    return $row['total'];
}

/**
 * Count available assets
 */
function count_available_assets() {
    global $conn;
    
    $status = 'available';
    $query = "SELECT COUNT(*) as total FROM assets WHERE status = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('s', $status);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['total'];
}

/**
 * Get user loans
 */
function get_user_loans($user_id, $limit = 10, $offset = 0) {
    global $conn;
    
    $query = "SELECT l.*, a.asset_name, a.asset_code FROM loans l 
              JOIN assets a ON l.asset_id = a.asset_id 
              WHERE l.user_id = ? 
              ORDER BY l.created_at DESC 
              LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('iii', $user_id, $limit, $offset);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get pending loans for approval
 */
function get_pending_loans($limit = 10, $offset = 0) {
    global $conn;
    
    $status = 'pending';
    $query = "SELECT l.*, u.full_name, a.asset_name, a.asset_code FROM loans l 
              JOIN users u ON l.user_id = u.user_id 
              JOIN assets a ON l.asset_id = a.asset_id 
              WHERE l.status = ? 
              ORDER BY l.created_at DESC 
              LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('sii', $status, $limit, $offset);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Count pending loans
 */
function count_pending_loans() {
    global $conn;
    
    $status = 'pending';
    $query = "SELECT COUNT(*) as total FROM loans WHERE status = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('s', $status);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['total'];
}

/**
 * Generate loan code
 */
function generate_loan_code() {
    $timestamp = time();
    $random = rand(1000, 9999);
    return 'LN' . date('YmdHis') . $random;
}

/**
 * Generate asset code
 */
function generate_asset_code() {
    $random = strtoupper(substr(md5(microtime()), 0, 6));
    return 'AS' . date('YmdHis') . $random;
}

/**
 * Format date to Malaysia format
 */
function format_date($date) {
    if (empty($date)) return '-';
    return date('d/m/Y', strtotime($date));
}

/**
 * Format datetime to Malaysia format
 */
function format_datetime($datetime) {
    if (empty($datetime)) return '-';
    return date('d/m/Y H:i', strtotime($datetime));
}

/**
 * Get asset status badge
 */
function get_asset_status_badge($status) {
    $badges = [
        'available' => '<span class="badge bg-success">Tersedia</span>',
        'borrowed' => '<span class="badge bg-warning">Dipinjam</span>',
        'maintenance' => '<span class="badge bg-info">Penyelenggaraan</span>',
        'damaged' => '<span class="badge bg-danger">Rosak</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge bg-secondary">Tidak diketahui</span>';
}

/**
 * Get loan status badge
 */
function get_loan_status_badge($status) {
    $badges = [
        'pending' => '<span class="badge bg-secondary">Belum Diluluskan</span>',
        'approved' => '<span class="badge bg-success">Diluluskan</span>',
        'rejected' => '<span class="badge bg-danger">Ditolak</span>',
        'borrowed' => '<span class="badge bg-info">Dipinjam</span>',
        'returned' => '<span class="badge bg-success">Dipulangkan</span>',
        'overdue' => '<span class="badge bg-danger">Lampau Tempoh</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge bg-secondary">Tidak diketahui</span>';
}

/**
 * Get user role label
 */
function get_role_label($role) {
    $roles = [
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'peminjam' => 'Peminjam/Pegawai',
        'pengurus_aset' => 'Pengurus Aset',
        'pemantau' => 'Pemantau'
    ];
    
    return $roles[$role] ?? 'Tidak diketahui';
}

/**
 * Get days until due
 */
function get_days_until_due($return_date) {
    if (empty($return_date)) return null;
    
    $return = new DateTime($return_date);
    $today = new DateTime(date('Y-m-d'));
    $diff = $today->diff($return);
    
    return $diff->days * ($diff->invert ? -1 : 1);
}

?>