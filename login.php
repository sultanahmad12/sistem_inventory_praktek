<?php
session_start();
require_once 'koneksi.php';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$sukses = isset($_SESSION['register_sukses']) ? $_SESSION['register_sukses'] : '';
if (isset($_SESSION['register_sukses'])) {
    unset($_SESSION['register_sukses']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $username = $conn->real_escape_string($username);
        $q = "SELECT id, username, password, nama, role FROM users WHERE username = '$username' LIMIT 1";
        $res = $conn->query($q);

        if ($res && $res->num_rows === 1) {
            $user = $res->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['role'] = $user['role'] ?? 'user';
                header('Location: index.php');
                exit;
            }
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-50 via-indigo-50/30 to-slate-50 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 overflow-hidden">
            <div class="bg-gradient-to-br from-indigo-600 to-indigo-700 text-white px-8 py-8 text-center">
                <div class="w-16 h-16 rounded-2xl bg-white/20 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-boxes text-3xl"></i>
                </div>
                <h1 class="text-2xl font-bold tracking-tight">InvenTech</h1>
                <p class="text-indigo-200 text-sm mt-1">Sistem Inventory Cerdas</p>
            </div>
            <form method="POST" action="" class="p-8">
                <?php if ($sukses): ?>
                    <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">
                        <?php echo htmlspecialchars($sukses); ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                <div class="mb-4">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Username</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                        class="input-modern" placeholder="Masukkan username" required autofocus>
                </div>
                <div class="mb-6">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Password</label>
                    <input type="password" name="password" class="input-modern" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-4 rounded-xl transition-all duration-200 hover:shadow-lg">
                    <i class="fas fa-sign-in-alt mr-2"></i> Masuk
                </button>
            </form>
        </div>
        <p class="text-center text-slate-600 text-sm mt-4">
            Belum punya akun? <a href="register.php" class="text-indigo-600 hover:text-indigo-700 font-semibold">Buat akun</a>
        </p>
    </div>
</body>
</html>
