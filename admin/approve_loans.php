<?php
/**
 * SISTEM PINJAMAN ASET ICT SKM NEGERI SABAH (SPASKMS)
 * Approve Loans
 * 
 * File ini untuk meluluskan permintaan pinjaman
 */

require_once(__DIR__ . '/../config/database.php');
require_once(__DIR__ . '/../includes/auth.php');
require_once(__DIR__ . '/../includes/functions.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_login();

// Check if admin or asset manager
if (!is_admin() && !has_role('pengurus_aset')) {
    header('Location: ' . BASE_URL . 'user/dashboard.php');
    exit();
}

$message = '';
$error = '';

// Handle approve/reject loan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $loan_id = (int)($_POST['loan_id'] ?? 0);
    
    if ($loan_id > 0) {
        $loan = get_loan_by_id($loan_id);
        
        if (!$loan) {
            $error = 'Pinjaman tidak dijumpai';
        } else {
            if ($_POST['action'] === 'approve') {
                $query = "UPDATE loans SET status = 'approved', approved_by = ?, approval_date = NOW() WHERE loan_id = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param('ii', $_SESSION['user_id'], $loan_id);
                
                if ($stmt->execute()) {
                    // Update asset status to borrowed
                    $asset_query = "UPDATE assets SET status = 'borrowed' WHERE asset_id = ?";
                    $asset_stmt = $conn->prepare($asset_query);
                    $asset_stmt->bind_param('i', $loan['asset_id']);
                    $asset_stmt->execute();
                    
                    // Create notification
                    create_notification($loan['user_id'], $loan_id, 'loan_approved', 'Pinjaman anda telah diluluskan');
                    
                    $message = 'Pinjaman berjaya diluluskan';
                    log_audit($_SESSION['user_id'], 'APPROVE_LOAN', 'loans', $loan_id, null, 'Approved');
                } else {
                    $error = 'Gagal meluluskan pinjaman';
                }
            } elseif ($_POST['action'] === 'reject') {
                $rejection_reason = sanitize($_POST['rejection_reason'] ?? '');
                $query = "UPDATE loans SET status = 'rejected', approved_by = ?, approval_date = NOW(), rejection_reason = ? WHERE loan_id = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param('isi', $_SESSION['user_id'], $rejection_reason, $loan_id);
                
                if ($stmt->execute()) {
                    // Create notification
                    create_notification($loan['user_id'], $loan_id, 'loan_rejected', 'Pinjaman anda telah ditolak');
                    
                    $message = 'Pinjaman berjaya ditolak';
                    log_audit($_SESSION['user_id'], 'REJECT_LOAN', 'loans', $loan_id, null, 'Rejected');
                } else {
                    $error = 'Gagal menolak pinjaman';
                }
            }
        }
    }
}

// Get pending loans
$limit = ITEMS_PER_PAGE;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;
$loans = get_pending_loans($limit, $offset);
$total_pending = count_pending_loans();
$total_pages = ceil($total_pending / $limit);

include(__DIR__ . '/../includes/header.php');
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1>
                <i class="bi bi-check-circle"></i> Luluskan Pinjaman
            </h1>
        </div>
    </div>
    
    <?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Pinjaman Menunggu Kelulusan (<?php echo $total_pending; ?> total)</h5>
        </div>
        <div class="card-body">
            <?php if (count($loans) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Kod Pinjaman</th>
                            <th>Peminjam</th>
                            <th>Aset</th>
                            <th>Tarikh Pinjam</th>
                            <th>Tarikh Jangka Balik</th>
                            <th>Tujuan</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($loans as $loan): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($loan['loan_code']); ?></strong></td>
                            <td><?php echo htmlspecialchars($loan['full_name']); ?></td>
                            <td>
                                <span class="badge bg-info"><?php echo htmlspecialchars($loan['asset_name']); ?></span>
                            </td>
                            <td><?php echo format_date($loan['loan_date']); ?></td>
                            <td><?php echo format_date($loan['expected_return_date']); ?></td>
                            <td>
                                <small><?php echo substr(htmlspecialchars($loan['purpose']), 0, 30) . '...'; ?></small>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#approveLoanModal<?php echo $loan['loan_id']; ?>">
                                    <i class="bi bi-check"></i> Luluskan
                                </button>
                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectLoanModal<?php echo $loan['loan_id']; ?>">
                                    <i class="bi bi-x"></i> Tolak
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=1">Pertama</a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>">Sebelumnya</a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>">Seterusnya</a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $total_pages; ?>">Terakhir</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
            
            <?php else: ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Tiada pinjaman menunggu kelulusan
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Approve Loan Modals -->
<?php foreach ($loans as $loan): ?>
<div class="modal fade" id="approveLoanModal<?php echo $loan['loan_id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Luluskan Pinjaman</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <p>Adakah anda pasti mahu meluluskan pinjaman <strong><?php echo htmlspecialchars($loan['loan_code']); ?></strong> untuk <strong><?php echo htmlspecialchars($loan['full_name']); ?></strong>?</p>
                    <div class="alert alert-info">
                        <p><strong>Aset:</strong> <?php echo htmlspecialchars($loan['asset_name']); ?></p>
                        <p><strong>Tarikh Jangka Balik:</strong> <?php echo format_date($loan['expected_return_date']); ?></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="loan_id" value="<?php echo $loan['loan_id']; ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Ya, Luluskan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="rejectLoanModal<?php echo $loan['loan_id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tolak Pinjaman</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <p>Adakah anda pasti mahu menolak pinjaman <strong><?php echo htmlspecialchars($loan['loan_code']); ?></strong>?</p>
                    <div class="mb-3">
                        <label class="form-label">Sebab Penolakan</label>
                        <textarea class="form-control" name="rejection_reason" rows="3" placeholder="Masukkan sebab penolakan..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="loan_id" value="<?php echo $loan['loan_id']; ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Tolak</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
