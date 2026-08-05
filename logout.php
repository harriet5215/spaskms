<?php
/**
 * SISTEM PINJAMAN ASET ICT SKM NEGERI SABAH (SPASKMS)
 * Logout
 * 
 * File ini mengendalikan proses logout
 */

require_once('config/database.php');
require_once('includes/auth.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

logout_user();
