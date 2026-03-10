<?php
require_once 'auth_check.php';
require_once 'koneksi.php';

$user_id = (int) ($_SESSION['user_id'] ?? 0);
$pesan_sukses = '';
$pesan_error = '';

$r = $conn->query("SELECT id, username, nama, created_at FROM users WHERE id = $user_id LIMIT 1");
if (!$r || $r->num_rows === 0) {
    header('Location: index.php');
    exit;
}
$user = $r->fetch_assoc();

// Update profil (nama)
if (isset($_POST['update_profil'])) {
    $nama_baru = trim($conn->real_escape_string($_POST['nama'] ?? ''));
    if (strlen($nama_baru) < 2) {
        $pesan_error = 'Nama minimal 2 karakter.';
    } else {
        $conn->query("UPDATE users SET nama = '$nama_baru' WHERE id = $user_id");
        $_SESSION['nama'] = $nama_baru;
        $user['nama'] = $nama_baru;
        $pesan_sukses = 'Profil berhasil diperbarui.';
    }
}

// Ganti password
if (isset($_POST['ganti_password'])) {
    $pass_lama = $_POST['password_lama'] ?? '';
    $pass_baru = $_POST['password_baru'] ?? '';
    $pass_konf = $_POST['password_konfirmasi'] ?? '';
    $cek = $conn->query("SELECT password FROM users WHERE id = $user_id LIMIT 1");
    if ($cek && $row = $cek->fetch_assoc()) {
        if (!password_verify($pass_lama, $row['password'])) {
            $pesan_error = 'Password lama salah.';
        } elseif (strlen($pass_baru) < 6) {
            $pesan_error = 'Password baru minimal 6 karakter.';
        } elseif ($pass_baru !== $pass_konf) {
            $pesan_error = 'Konfirmasi password tidak cocok.';
        } else {
            $hash = password_hash($pass_baru, PASSWORD_DEFAULT);
            $hash_esc = $conn->real_escape_string($hash);
            $conn->query("UPDATE users SET password = '$hash_esc' WHERE id = $user_id");
            $pesan_sukses = 'Password berhasil diubah.';
        }
    }
}

$active_page = 'profile';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data User - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">
<?php include 'includes/sidebar.php'; ?>
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-8 py-5 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-semibold text-slate-800"><i class="fas fa-user text-indigo-600 mr-2"></i> Data User</h2>
            <?php include 'includes/header_profile.php'; ?>
        </header>
        <div class="p-8 flex-1">
            <div class="max-w-2xl mx-auto space-y-6">
                <?php if ($pesan_sukses): ?>
                    <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 rounded-xl"><?php echo $pesan_sukses; ?></div>
                <?php endif; ?>
                <?php if ($pesan_error): ?>
                    <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-700 p-4 rounded-xl"><?php echo $pesan_error; ?></div>
                <?php endif; ?>

                <div class="card-modern p-6">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4 border-b border-slate-100 pb-2">Informasi Akun</h3>
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between py-2 border-b border-slate-100">
                            <dt class="text-slate-500 font-medium">Nama Lengkap</dt>
                            <dd class="text-slate-800 font-semibold"><?php echo htmlspecialchars($user['nama']); ?></dd>
                        </div>
                        <div class="flex justify-between py-2 border-b border-slate-100">
                            <dt class="text-slate-500 font-medium">Username</dt>
                            <dd class="text-slate-800 font-mono"><?php echo htmlspecialchars($user['username']); ?></dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-slate-500 font-medium">Terdaftar sejak</dt>
                            <dd class="text-slate-800"><?php echo date('d M Y', strtotime($user['created_at'])); ?></dd>
                        </div>
                    </dl>
                </div>

                <div class="card-modern p-6">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4 border-b border-slate-100 pb-2">Ubah Nama</h3>
                    <form method="POST" action="" class="space-y-4">
                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-2">Nama Lengkap</label>
                            <input type="text" name="nama" class="input-modern" value="<?php echo htmlspecialchars($user['nama']); ?>" required>
                        </div>
                        <button type="submit" name="update_profil" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-xl transition-all">Simpan Perubahan</button>
                    </form>
                </div>

                <div class="card-modern p-6">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4 border-b border-slate-100 pb-2">Ganti Password</h3>
                    <form method="POST" action="" class="space-y-4">
                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-2">Password Lama</label>
                            <input type="password" name="password_lama" class="input-modern" required>
                        </div>
                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-2">Password Baru</label>
                            <input type="password" name="password_baru" class="input-modern" minlength="6" required>
                        </div>
                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-2">Konfirmasi Password Baru</label>
                            <input type="password" name="password_konfirmasi" class="input-modern" minlength="6" required>
                        </div>
                        <button type="submit" name="ganti_password" class="bg-amber-500 hover:bg-amber-600 text-white font-semibold py-2 px-4 rounded-xl transition-all">Ganti Password</button>
                    </form>
                </div>
            </div>
        </div>
        <?php include 'includes/footer.php'; ?>
    </main>
</body>
</html>
