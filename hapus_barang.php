<?php
require_once 'auth_check.php';
require_once 'koneksi.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: data_barang.php');
    exit;
}

$id = (int) $_GET['id'];

$query_hapus = "DELETE FROM barang WHERE id = $id";
$conn->query($query_hapus);

header('Location: data_barang.php');
exit;

