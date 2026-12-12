<?php
/** Cek ketersediaan username/email untuk validasi langsung di form register. */
require __DIR__ . '/../includes/init.php';
header('Content-Type: application/json');

$field = $_GET['field'] ?? '';
$value = trim((string)($_GET['value'] ?? ''));
if (!in_array($field, ['username', 'email'], true) || $value === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Parameter tidak valid']);
    exit;
}
$exceptId = is_logged_in() ? (int)($_GET['except'] ?? 0) : 0;
echo json_encode(['taken' => exists_in_users($field, $value, is_admin() ? $exceptId : 0)]);
