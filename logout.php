<?php
require __DIR__ . '/includes/init.php';

// Token CSRF mencegah logout paksa lewat tautan dari situs lain
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_GET['token'] ?? ''))) {
    redirect(is_logged_in() ? 'user/index.php' : 'index.php');
}
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'Anda sudah logout. Sampai jumpa lagi.');
redirect('login.php');
