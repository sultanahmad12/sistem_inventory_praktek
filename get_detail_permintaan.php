<?php
// filepath: c:\laragon\www\sistem_inventory\get_detail_permintaan.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'auth_check.php';
require_once 'koneksi.php';

header('Content-Type: application/json');

try {
    $id = (int)$_GET['id'];
    
    if ($id <= 0) {
        throw new Exception("ID tidak valid");
    }

    $stmt = $conn->prepare("
        SELECT pb.*, u.username
        FROM permintaan_barang pb
        JOIN users u ON pb.id_user = u.id
        WHERE pb.id = ?
    ");
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $permintaan = $stmt->get_result()->fetch_assoc();
    
    if (!$permintaan) {
        throw new Exception("Permintaan tidak ditemukan");
    }

    $stmt_detail = $conn->prepare("
        SELECT dpb.*, b.kode_barang, b.nama_barang
        FROM detail_permintaan_barang dpb
        JOIN barang b ON dpb.id_barang = b.id
        WHERE dpb.id_permintaan = ?
    ");
    
    if (!$stmt_detail) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt_detail->bind_param("i", $id);
    $stmt_detail->execute();
    $details = $stmt_detail->get_result()->fetch_all(MYSQLI_ASSOC);

    echo json_encode([
        'success' => true,
        'permintaan' => $permintaan,
        'details' => $details ?? []
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'permintaan' => null,
        'details' => []
    ]);
}
?>