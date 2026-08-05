<?php
/**
 * SISTEM PINJAMAN ASET ICT SKM NEGERI SABAH (SPASKMS)
 * User Dashboard
 * 
 * File ini mengandungi dashboard peminjam
 */

require_once(__DIR__ . '/../config/database.php');
require_once(__DIR__ . '/../includes/auth.php');
require_once(__DIR__ . '/../includes/functions.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_login();

// Get user loans
$user_id = $_SESSION['user_id'];
$loans = get_user_loans($user_id, 5);
$total_loans = count_user_loans($user_id);

// Get notifications
$notifications_query = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
$notifications_stmt = $conn->prepare($notifications_query);
$notifications_stmt->bind_param('i', $user_id);
$notifications_stmt->execute();
$notifications = $notifications_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include(__DIR__ . '/../includes/header.php');
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="mb-3">
                <i class="bi bi-house"></i> Dashboard Saya
            </h1>
            <p class="text-muted">Selamat datang, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
        </div>
    </div>
    
    <!-- Statistics Row -->
    <div class="row">
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card success">
                <div class="row align-items-center">
                    <div class="col-8">
                        <div class="stat-label">Jumlah Pinjaman</div>
                        <div class="stat-number"><?php echo $total_loans; ?></div>
                    </div>
                    <div class="col-4 stat-icon">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card info">
                <div class="row align-items-center">
                    <div class="col-8">
                        <div class="stat-label">Dipinjam Sekarang</div>
                        <div class="stat-number">0</div>
                    </div>
                    <div class="col-4 stat-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card warning">
                <div class="row align-items-center">
                    <div class="col-8">
                        <div class="stat-label">Menunggu Kelulusan</div>
                        <div class="stat-number" style="color: #ea580c;">0</div>
                    </div>
                    <div class="col-4 stat-icon">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card danger">
                <div class="row align-items-center">
                    <div class="col-8">
                        <div class="stat-label">Notifikasi Baru</div>
                        <div class="stat-number" style="color: #dc2626;"><?php echo count($notifications); ?></div>
                    </div>
                    <div class="col-4 stat-icon">
                        <i class="bi bi-bell"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-8">
            <!-- Recent Loans Section -->
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5 class="mb-0">
                                <i class="bi bi-list-check"></i> Pinjaman Terbaru
                            </h5>
                        </div>
                        <div class="col-md-4 text-end">
                            <a href="<?php echo BASE_URL; ?>user/my_loans.php" class="btn btn-sm btn-primary">
                                Lihat Semua <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (count($loans) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Kod Pinjaman</th>
                                    <th>Aset</th>
                                    <th>Status</th>
                                    <th>Tarikh Pinjam</th>
                                    <th>Tarikh Balik</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($loans as $loan): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($loan['loan_code']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($loan['asset_name']); ?></td>
                                    <td>
                                        <?php echo get_loan_status_badge($loan['status']); ?>
                                    </td>
                                    <td><?php echo format_date($loan['loan_date']); ?></td>
                                    <td><?php echo format_date($loan['expected_return_date']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Anda belum membuat pinjaman. <a href="<?php echo BASE_URL; ?>user/new_loan.php">Pinjam Aset Sekarang</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Notifications Section -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-bell"></i> Notifikasi Terbaru
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (count($notifications) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($notifications as $notif): ?>
                        <a href="#" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <small class="text-muted"><?php echo format_datetime($notif['created_at']); ?></small>
                            </div>
                            <p class="mb-1"><?php echo htmlspecialchars($notif['message']); ?></p>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <small><i class="bi bi-info-circle"></i> Tiada notifikasi</small>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-lightning"></i> Tindakan Cepat
                    </h5>
                </div>
                <div class="card-body">
                    <a href="<?php echo BASE_URL; ?>user/new_loan.php" class="btn btn-primary w-100 mb-2">
                        <i class="bi bi-plus-circle"></i> Pinjam Aset Baru
                    </a>
                    <a href="<?php echo BASE_URL; ?>user/profile.php" class="btn btn-outline-primary w-100">
                        <i class="bi bi-person"></i> Profil Saya
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
