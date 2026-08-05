<?php
/**
 * SISTEM PINJAMAN ASET ICT SKM NEGERI SABAH (SPASKMS)
 * Home Page
 * 
 * File ini mengandungi halaman utama sistem
 */

require_once('config/database.php');
require_once('includes/auth.php');
require_once('includes/functions.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Jika sudah login, redirect ke dashboard
if (is_logged_in()) {
    if (is_super_admin() || has_role('pengurus_aset')) {
        header('Location: ' . BASE_URL . 'admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . 'user/dashboard.php');
    }
    exit();
}

?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #1e3a8a;
            --secondary-color: #0f766e;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 80px 20px;
            text-align: center;
        }
        
        .hero-section h1 {
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .hero-section p {
            font-size: 18px;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        
        .feature-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            margin-bottom: 30px;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .feature-icon {
            font-size: 40px;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 8px;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 58, 138, 0.4);
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="bi bi-diagram-3"></i> SPASKMS
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>login.php">
                        <i class="bi bi-box-arrow-in-right"></i> Log Masuk
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="hero-section">
    <div class="container">
        <div style="font-size: 60px; margin-bottom: 20px;">📦</div>
        <h1>SPASKMS</h1>
        <p>Sistem Pinjaman Aset ICT SKM Negeri Sabah</p>
        <p style="font-size: 16px; opacity: 0.85;">Platform digital untuk pengurusan pinjaman aset ICT yang efisien dan transparan</p>
        <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-light btn-lg" style="margin-top: 20px; font-weight: 600;">
            <i class="bi bi-box-arrow-in-right"></i> Mula Sekarang
        </a>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5" style="font-weight: 700; color: var(--primary-color);">
            Ciri-Ciri Sistem
        </h2>
        
        <div class="row">
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="bi bi-person-check"></i>
                        </div>
                        <h5 class="card-title">Autentikasi Selamat</h5>
                        <p class="card-text text-muted">Sistem login yang selamat dengan pelbagai peranan pengguna</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <h5 class="card-title">Pengurusan Aset</h5>
                        <p class="card-text text-muted">Jejak lengkap dan pengurusan inventori aset ICT</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="bi bi-clipboard-check"></i>
                        </div>
                        <h5 class="card-title">Pemprosesan Pinjaman</h5>
                        <p class="card-text text-muted">Borang pinjaman digital dengan alur kelulusan yang jelas</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="bi bi-bell"></i>
                        </div>
                        <h5 class="card-title">Notifikasi Real-time</h5>
                        <p class="card-text text-muted">Pemberitahuan email dan WhatsApp untuk pembaruan pinjaman</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="bi bi-bar-chart"></i>
                        </div>
                        <h5 class="card-title">Laporan Analitik</h5>
                        <p class="card-text text-muted">Laporan komprehensif dan analisis data pinjaman aset</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center">
                        <div class="feature-icon">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <h5 class="card-title">Audit Trail</h5>
                        <p class="card-text text-muted">Jejal lengkap semua aktivitas sistem untuk keamanan dan akuntabilitas</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="bg-dark text-white py-4 text-center">
    <div class="container">
        <p>&copy; 2024 SPASKMS - Sistem Pinjaman Aset ICT SKM Negeri Sabah. Semua hak terpelihara.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
