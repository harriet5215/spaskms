<?php
/**
 * SISTEM PINJAMAN ASET ICT SKM NEGERI SABAH (SPASKMS)
 * Admin Dashboard
 * 
 * File ini mengandungi dashboard admin
 */

require_once(__DIR__ . '/../config/database.php');
require_once(__DIR__ . '/../includes/auth.php');
require_once(__DIR__ . '/../includes/functions.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_login();

// Check if user is admin or asset manager
if (!is_admin() && !has_role('pengurus_aset')) {
    header('Location: ' . BASE_URL . 'user/dashboard.php');
    exit();
}

// Get statistics
$total_users = count_users();
$total_assets = count_assets();
$available_assets = count_available_assets();
$pending_loans = count_pending_loans();

// Get recent loans
$recent_loans = get_pending_loans(5);

include(__DIR__ . '/../includes/header.php');
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-12">
            <h1 class="mb-3">
                <i class="bi bi-speedometer2"></i> Dashboard Admin
            </h1>
            <p class="text-muted">Selamat datang kembali, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
        </div>
    </div>
    
    <!-- Statistics Row -->
    <div class="row">
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card success">
                <div class="row align-items-center">
                    <div class="col-8">
                        <div class="stat-label">Jumlah Pengguna</div>
                        <div class="stat-number"><?php echo $total_users; ?></div>
                    </div>
                    <div class="col-4 stat-icon">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card info">
                <div class="row align-items-center">
                    <div class="col-8">
                        <div class="stat-label">Jumlah Aset</div>
                        <div class="stat-number"><?php echo $total_assets; ?></div>
                    </div>
                    <div class="col-4 stat-icon">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card warning">
                <div class="row align-items-center">
                    <div class="col-8">
                        <div class="stat-label">Aset Tersedia</div>
                        <div class="stat-number" style="color: #ea580c;"><?php echo $available_assets; ?></div>
                    </div>
                    <div class="col-4 stat-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card danger">
                <div class="row align-items-center">
                    <div class="col-8">
                        <div class="stat-label">Pinjaman Menunggu</div>
                        <div class="stat-number" style="color: #dc2626;"><?php echo $pending_loans; ?></div>
                    </div>
                    <div class="col-4 stat-icon">
                        <i class="bi bi-exclamation-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Loans Section -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5 class="mb-0">
                                <i class="bi bi-exclamation-triangle"></i> Pinjaman Menunggu Kelulusan
                            </h5>
                        </div>
                        <div class="col-md-4 text-end">
                            <a href="<?php echo BASE_URL; ?>admin/approve_loans.php" class="btn btn-sm btn-light">
                                Lihat Semua <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (count($recent_loans) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Kod Pinjaman</th>
                                    <th>Peminjam</th>
                                    <th>Aset</th>
                                    <th>Tarikh Pinjam</th>
                                    <th>Tujuan</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_loans as $loan): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($loan['loan_code']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($loan['full_name']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($loan['asset_name']); ?></span>
                                    </td>
                                    <td><?php echo format_date($loan['loan_date']); ?></td>
                                    <td>
                                        <small><?php echo substr(htmlspecialchars($loan['purpose']), 0, 30) . '...'; ?></small>
                                    </td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>admin/approve_loans.php?id=<?php echo $loan['loan_id']; ?>" class="btn btn-sm btn-primary">
                                            Luluskan
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Tiada pinjaman yang menunggu kelulusan
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Links -->
    <div class="row mt-4 mb-4">
        <div class="col-md-12">
            <h5 class="mb-3">Pautan Cepat</h5>
            <div class="btn-group" role="group">
                <a href="<?php echo BASE_URL; ?>admin/manage_users.php" class="btn btn-outline-primary">
                    <i class="bi bi-people"></i> Urus Pengguna
                </a>
                <a href="<?php echo BASE_URL; ?>admin/manage_assets.php" class="btn btn-outline-primary">
                    <i class="bi bi-box-seam"></i> Urus Aset
                </a>
                <a href="<?php echo BASE_URL; ?>admin/approve_loans.php" class="btn btn-outline-primary">
                    <i class="bi bi-check-circle"></i> Luluskan Pinjaman
                </a>
                <a href="<?php echo BASE_URL; ?>admin/reports.php" class="btn btn-outline-primary">
                    <i class="bi bi-bar-chart"></i> Laporan
                </a>
            </div>
        </div>
    </div>
</div>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
