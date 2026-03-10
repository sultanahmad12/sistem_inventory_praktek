<?php
session_start();
require_once 'koneksi.php';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$sukses = '';

// Buat tabel users jika belum ada
$conn->query("
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        nama VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (empty($nama) || empty($username) || empty($password) || empty($password2)) {
        $error = 'Semua field wajib diisi.';
    } elseif (strlen($username) < 3) {
        $error = 'Username minimal 3 karakter.';
    } elseif ($password !== $password2) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        $username_esc = $conn->real_escape_string($username);
        $cek = $conn->query("SELECT id FROM users WHERE username = '$username_esc' LIMIT 1");
        if ($cek && $cek->num_rows > 0) {
            $error = 'Username sudah digunakan. Pilih username lain.';
        } else {
            $nama_esc = $conn->real_escape_string($nama);
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $hash_esc = $conn->real_escape_string($hash);
            if ($conn->query("INSERT INTO users (username, password, nama) VALUES ('$username_esc', '$hash_esc', '$nama_esc')")) {
                $_SESSION['register_sukses'] = 'Akun berhasil dibuat. Silakan login.';
                header('Location: login.php');
                exit;
            }
            $error = 'Gagal menyimpan akun. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Akun - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-50 via-indigo-50/30 to-slate-50 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 overflow-hidden">
            <div class="bg-gradient-to-br from-indigo-600 to-indigo-700 text-white px-8 py-8 text-center">
                <div class="w-16 h-16 rounded-2xl bg-white/20 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-user-plus text-3xl"></i>
                </div>
                <h1 class="text-2xl font-bold tracking-tight">Buat Akun</h1>
                <p class="text-indigo-200 text-sm mt-1">InvenTech - Sistem Inventory</p>
            </div>
            <form method="POST" action="" class="p-8">
                <?php if ($error): ?>
                    <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                <div class="mb-4">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Nama Lengkap</label>
                    <input type="text" name="nama" value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>"
                           class="input-modern" placeholder="Contoh: Ahmad Wijaya" required>
                </div>
                <div class="mb-4">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Username</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                           class="input-modern" placeholder="Min. 3 karakter" required>
                </div>
                <div class="mb-4">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Password</label>
                    <input type="password" name="password" class="input-modern" placeholder="Min. 6 karakter" required>
                </div>
                <div class="mb-6">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Konfirmasi Password</label>
                    <input type="password" name="password2" class="input-modern" placeholder="Ulangi password" required>
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-4 rounded-xl transition-all duration-200 hover:shadow-lg">
                    <i class="fas fa-user-plus mr-2"></i> Daftar
                </button>
            </form>
        </div>
        <p class="text-center text-slate-600 text-sm mt-4">
            Sudah punya akun? <a href="login.php" class="text-indigo-600 hover:text-indigo-700 font-semibold">Masuk</a>
        </p>
    </div>
</body>
</html>
