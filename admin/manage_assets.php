<?php
/**
 * SISTEM PINJAMAN ASET ICT SKM NEGERI SABAH (SPASKMS)
 * Manage Assets
 * 
 * File ini untuk pengurusan aset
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

// Handle add/update asset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $asset_code = generate_asset_code();
        $asset_name = sanitize($_POST['asset_name'] ?? '');
        $asset_type = sanitize($_POST['asset_type'] ?? '');
        $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $brand = sanitize($_POST['brand'] ?? '');
        $model = sanitize($_POST['model'] ?? '');
        $serial_number = sanitize($_POST['serial_number'] ?? '');
        $purchase_date = $_POST['purchase_date'] ?? null;
        $purchase_price = isset($_POST['purchase_price']) ? (float)$_POST['purchase_price'] : null;
        $condition = $_POST['condition'] ?? 'good';
        $location = sanitize($_POST['location'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        
        if (empty($asset_name) || empty($asset_type)) {
            $error = 'Sila isikan semua medan yang diperlukan';
        } else {
            $query = "INSERT INTO assets (asset_code, asset_name, asset_type, category_id, brand, model, serial_number, purchase_date, purchase_price, `condition`, location, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param('sssissssdss', $asset_code, $asset_name, $asset_type, $category_id, $brand, $model, $serial_number, $purchase_date, $purchase_price, $condition, $location, $notes);
            
            if ($stmt->execute()) {
                $message = 'Aset berjaya ditambah';
                log_audit($_SESSION['user_id'], 'ADD_ASSET', 'assets', $stmt->insert_id, null, $asset_name);
            } else {
                $error = 'Gagal menambah aset';
            }
        }
    }
}

// Handle delete asset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $asset_id = (int)$_POST['asset_id'];
    
    // Check if asset is borrowed
    $check_query = "SELECT COUNT(*) as count FROM loans WHERE asset_id = ? AND status IN ('pending', 'approved', 'borrowed')";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param('i', $asset_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result()->fetch_assoc();
    
    if ($check_result['count'] > 0) {
        $error = 'Tidak boleh memadam aset yang sedang dipinjam';
    } else {
        $query = "DELETE FROM assets WHERE asset_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $asset_id);
        
        if ($stmt->execute()) {
            $message = 'Aset berjaya dipadamkan';
            log_audit($_SESSION['user_id'], 'DELETE_ASSET', 'assets', $asset_id, null, null);
        } else {
            $error = 'Gagal memadam aset';
        }
    }
}

// Get all assets
$limit = ITEMS_PER_PAGE;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;
$assets = get_all_assets($limit, $offset);
$total_assets = count_assets();
$total_pages = ceil($total_assets / $limit);

// Get categories
$categories_query = "SELECT * FROM asset_categories ORDER BY category_name";
$categories = $conn->query($categories_query)->fetch_all(MYSQLI_ASSOC);

include(__DIR__ . '/../includes/header.php');
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1>
                <i class="bi bi-box-seam"></i> Urus Aset
            </h1>
        </div>
        <div class="col-md-4 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAssetModal">
                <i class="bi bi-plus-circle"></i> Tambah Aset Baru
            </button>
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
            <h5 class="mb-0">Senarai Aset (<?php echo $total_assets; ?> total)</h5>
        </div>
        <div class="card-body">
            <?php if (count($assets) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Kod Aset</th>
                            <th>Nama Aset</th>
                            <th>Kategori</th>
                            <th>Merk/Model</th>
                            <th>Keadaan</th>
                            <th>Status</th>
                            <th>Lokasi</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assets as $asset): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($asset['asset_code']); ?></strong></td>
                            <td><?php echo htmlspecialchars($asset['asset_name']); ?></td>
                            <td>
                                <span class="badge bg-info">
                                    <?php echo htmlspecialchars($asset['category_name'] ?? 'Tidak Berkategori'); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($asset['brand'] ?? '-') . ' ' . htmlspecialchars($asset['model'] ?? '-'); ?>
                            </td>
                            <td>
                                <?php 
                                $condition_colors = [
                                    'excellent' => 'success',
                                    'good' => 'info',
                                    'fair' => 'warning',
                                    'poor' => 'danger'
                                ];
                                $color = $condition_colors[$asset['condition']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?php echo $color; ?>">
                                    <?php echo ucfirst(htmlspecialchars($asset['condition'])); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo get_asset_status_badge($asset['status']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($asset['location'] ?? '-'); ?></td>
                            <td>
                                <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewAssetModal<?php echo $asset['asset_id']; ?>">
                                    <i class="bi bi-eye"></i> Lihat
                                </button>
                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAssetModal<?php echo $asset['asset_id']; ?>">
                                    <i class="bi bi-trash"></i> Padam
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
                <i class="bi bi-info-circle"></i> Tiada aset dijumpai
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Asset Modal -->
<div class="modal fade" id="addAssetModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Aset Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Nama Aset <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="asset_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Jenis Aset <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="asset_type" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Kategori</label>
                                <select class="form-select" name="category_id">
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Merk</label>
                                <input type="text" class="form-control" name="brand">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Model</label>
                                <input type="text" class="form-control" name="model">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Nombor Siri</label>
                                <input type="text" class="form-control" name="serial_number">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Tarikh Pembelian</label>
                                <input type="date" class="form-control" name="purchase_date">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Harga Pembelian (RM)</label>
                                <input type="number" class="form-control" name="purchase_price" step="0.01" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Keadaan</label>
                                <select class="form-select" name="condition">
                                    <option value="excellent">Sangat Baik</option>
                                    <option value="good" selected>Baik</option>
                                    <option value="fair">Sederhana</option>
                                    <option value="poor">Rosak</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Lokasi</label>
                                <input type="text" class="form-control" name="location" placeholder="Cth: Bilik 101">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Catatan</label>
                        <textarea class="form-control" name="notes" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah Aset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modals -->
<?php foreach ($assets as $asset): ?>
<div class="modal fade" id="deleteAssetModal<?php echo $asset['asset_id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Padam Aset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Adakah anda pasti mahu memadam aset <strong><?php echo htmlspecialchars($asset['asset_name']); ?></strong>?</p>
                <p class="text-danger"><small>Tindakan ini tidak boleh diterbalikkan.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="asset_id" value="<?php echo $asset['asset_id']; ?>">
                    <button type="submit" class="btn btn-danger">Ya, Padam</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
