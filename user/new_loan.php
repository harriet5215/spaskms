<?php
/**
 * SISTEM PINJAMAN ASET ICT SKM NEGERI SABAH (SPASKMS)
 * New Loan Form
 * 
 * File ini untuk membuat pinjaman baru
 */

require_once(__DIR__ . '/../config/database.php');
require_once(__DIR__ . '/../includes/auth.php');
require_once(__DIR__ . '/../includes/functions.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_login();

$message = '';
$error = '';

// Handle new loan submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_loan') {
    $asset_id = (int)($_POST['asset_id'] ?? 0);
    $expected_return_date = $_POST['expected_return_date'] ?? null;
    $purpose = sanitize($_POST['purpose'] ?? '');
    $department = sanitize($_POST['department'] ?? '');
    $contact_number = sanitize($_POST['contact_number'] ?? '');
    
    if (!$asset_id || empty($expected_return_date) || empty($purpose)) {
        $error = 'Sila isikan semua medan yang diperlukan';
    } else {
        // Check if asset is available
        $asset_query = "SELECT * FROM assets WHERE asset_id = ? AND status = 'available'";
        $asset_stmt = $conn->prepare($asset_query);
        $asset_stmt->bind_param('i', $asset_id);
        $asset_stmt->execute();
        $asset = $asset_stmt->get_result()->fetch_assoc();
        
        if (!$asset) {
            $error = 'Aset tidak tersedia untuk dipinjam';
        } else {
            $loan_code = generate_loan_code();
            $user_id = $_SESSION['user_id'];
            $loan_date = date('Y-m-d');
            $status = 'pending';
            
            $query = "INSERT INTO loans (loan_code, user_id, asset_id, loan_date, expected_return_date, purpose, department, contact_number, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param('siisssss', $loan_code, $user_id, $asset_id, $loan_date, $expected_return_date, $purpose, $department, $contact_number, $status);
            
            if ($stmt->execute()) {
                $message = 'Permintaan pinjaman berjaya dihantar. Kod pinjaman: ' . $loan_code;
                create_notification($user_id, $stmt->insert_id, 'loan_created', 'Permintaan pinjaman berjaya dihantar');
                log_audit($user_id, 'CREATE_LOAN', 'loans', $stmt->insert_id, null, $loan_code);
                
                // Reset form
                $_POST = array();
            } else {
                $error = 'Gagal menghantar permintaan pinjaman';
            }
        }
    }
}

// Get available assets
$assets = get_available_assets();

include(__DIR__ . '/../includes/header.php');
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1>
                <i class="bi bi-plus-circle"></i> Pinjam Aset Baru
            </h1>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?php echo BASE_URL; ?>user/my_loans.php" class="btn btn-outline-primary">
                <i class="bi bi-arrow-left"></i> Kembali ke Pinjaman Saya
            </a>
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
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Borang Permintaan Pinjaman</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="submit_loan">
                        
                        <div class="mb-4">
                            <label class="form-label" for="asset_id">
                                Pilih Aset <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="asset_id" name="asset_id" required>
                                <option value="">-- Pilih Aset yang Ingin Dipinjam --</option>
                                <?php foreach ($assets as $asset): ?>
                                <option value="<?php echo $asset['asset_id']; ?>">
                                    <?php echo htmlspecialchars($asset['asset_name']); ?> (<?php echo htmlspecialchars($asset['asset_code']); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Hanya aset yang tersedia akan ditunjukkan</small>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label" for="expected_return_date">
                                Tarikh Jangka Balik <span class="text-danger">*</span>
                            </label>
                            <input type="date" class="form-control" id="expected_return_date" name="expected_return_date" required>
                            <small class="form-text text-muted">Tarikh yang dijangka anda akan mengembalikan aset</small>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label" for="purpose">
                                Tujuan Pinjaman <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control" id="purpose" name="purpose" rows="4" placeholder="Nyatakan tujuan penggunaan aset" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label class="form-label" for="department">
                                        Jabatan <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" id="department" name="department" placeholder="Cth: IT Support" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label class="form-label" for="contact_number">
                                        Nombor Telefon <span class="text-danger">*</span>
                                    </label>
                                    <input type="tel" class="form-control" id="contact_number" name="contact_number" placeholder="Cth: 088-1234567" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> <strong>Perhatian:</strong> Permintaan pinjaman anda akan dihantar kepada Pengurus Aset untuk persetujuan. Anda akan menerima pemberitahuan setelah ia diluluskan atau ditolak.
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="<?php echo BASE_URL; ?>user/my_loans.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i> Batal
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Hantar Permintaan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card bg-light">
                <div class="card-header">
                    <h5 class="mb-0">Aset Tersedia</h5>
                </div>
                <div class="card-body">
                    <?php if (count($assets) > 0): ?>
                    <p>Terdapat <strong><?php echo count($assets); ?></strong> aset yang tersedia untuk dipinjam:</p>
                    <div class="list-group">
                        <?php foreach (array_slice($assets, 0, 5) as $asset): ?>
                        <a href="#" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><?php echo htmlspecialchars($asset['asset_name']); ?></h6>
                                <small><?php echo htmlspecialchars($asset['asset_code']); ?></small>
                            </div>
                            <small class="text-muted"><?php echo htmlspecialchars($asset['category_name'] ?? 'Tanpa Kategori'); ?></small>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-exclamation-triangle"></i> Tiada aset yang tersedia untuk dipinjam pada masa ini
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
