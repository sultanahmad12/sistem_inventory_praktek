<?php
/**
 * Jalankan file ini SEKALI untuk membuat user admin awal.
 * Setelah berhasil login, hapus atau rename file ini untuk keamanan.
 *
 * Default: username = admin, password = admin123
 */
require_once 'koneksi.php';

// Buat tabel users jika belum ada
$conn->query("
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        nama VARCHAR(100) NOT NULL,
        role VARCHAR(20) DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// Tambahkan kolom role jika belum ada
if ($result = $conn->query("SHOW COLUMNS FROM users LIKE 'role'")) {
    if ($result->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN role VARCHAR(20) DEFAULT 'user'");
    }
}

$username = 'admin';
$password = 'admin123';
$nama = 'Administrator';
$role = 'admin';
$hash = password_hash($password, PASSWORD_DEFAULT);
$username_esc = $conn->real_escape_string($username);
$nama_esc = $conn->real_escape_string($nama);
$hash_esc = $conn->real_escape_string($hash);

// Cek apakah admin sudah ada
$cek = $conn->query("SELECT id FROM users WHERE username = '$username_esc' LIMIT 1");
if ($cek && $cek->num_rows > 0) {
    // Update role ke admin
    $conn->query("UPDATE users SET role = 'admin' WHERE username = '$username_esc'");
    $msg = "User '$username' sudah ada. Role tersimpan sebagai <strong>admin</strong>. Silakan login.";
} else {
    $conn->query("INSERT INTO users (username, password, nama, role) VALUES ('$username_esc', '$hash_esc', '$nama_esc', '$role')");
    $msg = "User admin berhasil dibuat. Username: <strong>admin</strong>, Password: <strong>admin123</strong>. Silakan login.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup User - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-50 via-indigo-50/30 to-slate-50 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-100 p-8 max-w-md w-full">
        <h1 class="text-xl font-bold text-slate-800 mb-4">Setup User Admin</h1>
        <p class="text-slate-600 mb-6"><?php echo $msg; ?></p>
        <a href="login.php" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-5 rounded-xl transition-all hover:shadow-lg">Ke Halaman Login</a>
    </div>
</body>
</html>
