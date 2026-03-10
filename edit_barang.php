<?php
require_once 'auth_check.php';
require_once 'koneksi.php';

// Validasi parameter id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: data_barang.php');
    exit;
}

$id = (int) $_GET['id'];

// Ambil data barang untuk ditampilkan di form
$query_detail = "SELECT * FROM barang WHERE id = $id LIMIT 1";
$result_detail = $conn->query($query_detail);

if (!$result_detail || $result_detail->num_rows === 0) {
    header('Location: data_barang.php');
    exit;
}

$barang = $result_detail->fetch_assoc();

// Proses update ketika form disubmit
if (isset($_POST['update_barang'])) {
    $kode     = $_POST['kode_barang'];
    $nama     = $_POST['nama_barang'];
    $kategori = $_POST['kategori'];
    $isi_kemasan = $_POST['isi_kemasan'] ?? '';
    $harga    = $_POST['harga'];
    $stok     = $_POST['stok'];

    $query_update = "UPDATE barang 
                     SET kode_barang = '$kode',
                         nama_barang = '$nama',
                         kategori = '$kategori',
                         isi_kemasan = '$isi_kemasan',
                         harga = '$harga',
                         stok = '$stok'
                     WHERE id = $id";

    if ($conn->query($query_update) === TRUE) {
        header('Location: data_barang.php');
        exit;
    } else {
        $pesan_error = "Gagal mengupdate data: " . $conn->error;
    }
}
$active_page = 'data_barang';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">
<?php include 'includes/sidebar.php'; ?>
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-8 py-5 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-semibold text-slate-800"><i class="fas fa-edit text-indigo-600 mr-2"></i> Edit Data Barang</h2>
            <?php include 'includes/header_profile.php'; ?>
        </header>
        <div class="p-8 flex-1">
    <div class="max-w-3xl mx-auto">

        <?php if(isset($pesan_error)): ?>
            <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-700 p-4 mb-6 rounded-xl shadow-sm">
                <p><?php echo $pesan_error; ?></p>
            </div>
        <?php endif; ?>

        <div class="card-modern p-6">
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Kode Barang</label>
                    <input type="text" name="kode_barang" required value="<?php echo htmlspecialchars($barang['kode_barang']); ?>" class="input-modern">
                </div>
                <div class="mb-4">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Nama Barang</label>
                    <input type="text" name="nama_barang" required value="<?php echo htmlspecialchars($barang['nama_barang']); ?>" class="input-modern">
                </div>
                <div class="mb-4">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Kategori</label>
                    <select name="kategori" required class="input-modern">
                        <option value="">-- Pilih Kategori --</option>
                        <option value="Waterbased" <?php echo ($barang['kategori'] === 'Waterbased') ? 'selected' : ''; ?>>Waterbased</option>
                        <option value="Solventbased" <?php echo ($barang['kategori'] === 'Solventbased') ? 'selected' : ''; ?>>Solventbased</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Isi Kemasan</label>
                    <input type="text" name="isi_kemasan" value="<?php echo htmlspecialchars($barang['isi_kemasan'] ?? ''); ?>" class="input-modern" placeholder="Contoh: 1 Liter / 500 ml / 1 Dus">
                </div>
                <div class="mb-4">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Harga (Rp)</label>
                    <input type="number" name="harga" required value="<?php echo htmlspecialchars($barang['harga']); ?>" class="input-modern">
                </div>
                <div class="mb-6">
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Stok</label>
                    <input type="number" name="stok" required value="<?php echo htmlspecialchars($barang['stok']); ?>" class="input-modern">
                </div>
                <div class="flex justify-end gap-3">
                    <a href="data_barang.php" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-100 font-medium transition-all">
                        Batal
                    </a>
                    <button type="submit" name="update_barang" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold transition-all hover:shadow-lg">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
        </div>
        <?php include 'includes/footer.php'; ?>
    </main>
</body>
</html>

