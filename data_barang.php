<?php
require_once 'auth_check.php';
require_once 'koneksi.php';

// --- LOGIKA CREATE (TAMBAH BARANG) ---
if (isset($_POST['tambah_barang'])) {
    $kode = $_POST['kode_barang'];
    $nama = $_POST['nama_barang'];
    $kategori = $_POST['kategori'];
    $isi_kemasan = $_POST['isi_kemasan'] ?? '';
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];

    // Query untuk menyimpan data barang baru
    $query_insert = "INSERT INTO barang (kode_barang, nama_barang, kategori, isi_kemasan, harga, stok) 
                     VALUES ('$kode', '$nama', '$kategori', '$isi_kemasan', '$harga', '$stok')";
    
    if ($conn->query($query_insert) === TRUE) {
        // Ambil id barang yang baru dimasukkan
        $id_barang_baru = $conn->insert_id;

        // Simpan juga ke tabel transaksi sebagai barang masuk
        $query_log_masuk = "INSERT INTO transaksi (id_barang, jenis_transaksi, jumlah, harga_baru)
                            VALUES ($id_barang_baru, 'Masuk', $stok, NULL)";

        if ($conn->query($query_log_masuk) === TRUE) {
            $pesan_sukses = "Barang berhasil ditambahkan dan dicatat sebagai barang masuk.";
        } else {
            $pesan_error = "Barang berhasil ditambahkan, tetapi gagal menyimpan ke riwayat transaksi: " . $conn->error;
        }
    } else {
        $pesan_error = "Error: " . $conn->error;
    }
}

// --- LOGIKA BARANG KELUAR (MENGURANGI STOK) ---
if (isset($_POST['barang_keluar'])) {
    $id_barang      = (int) $_POST['id_barang'];
    $jumlah_keluar  = (int) $_POST['jumlah_keluar'];

    // Ambil stok saat ini
    $q_stok = "SELECT stok, nama_barang FROM barang WHERE id = $id_barang LIMIT 1";
    $r_stok = $conn->query($q_stok);

    if ($r_stok && $r_stok->num_rows > 0) {
        $data_stok = $r_stok->fetch_assoc();
        $stok_sekarang = (int) $data_stok['stok'];

        if ($jumlah_keluar <= 0) {
            $pesan_error = "Jumlah keluar harus lebih dari 0.";
        } elseif ($jumlah_keluar > $stok_sekarang) {
            $pesan_error = "Stok barang '" . $data_stok['nama_barang'] . "' tidak mencukupi.";
        } else {
            $stok_baru = $stok_sekarang - $jumlah_keluar;
            $q_update_stok = "UPDATE barang SET stok = $stok_baru WHERE id = $id_barang";
            if ($conn->query($q_update_stok) === TRUE) {
                // Simpan log transaksi barang keluar ke tabel transaksi
                $q_log_keluar = "INSERT INTO transaksi (id_barang, jenis_transaksi, jumlah, harga_baru)
                                 VALUES ($id_barang, 'Keluar', $jumlah_keluar, NULL)";
                if ($conn->query($q_log_keluar) === TRUE) {
                    $pesan_sukses = "Barang keluar berhasil dicatat dan stok diperbarui.";
                } else {
                    $pesan_error = "Stok sudah berkurang, tetapi gagal menyimpan riwayat transaksi keluar: " . $conn->error;
                }
            } else {
                $pesan_error = "Gagal memperbarui stok: " . $conn->error;
            }
        }
    } else {
        $pesan_error = "Data barang tidak ditemukan.";
    }
}

// --- LOGIKA READ (TAMPILKAN DATA) ---
$query_tampil = "SELECT * FROM barang ORDER BY id DESC";
$hasil_tampil = $conn->query($query_tampil);

// Data untuk pilihan barang pada form Barang Keluar
$query_pilihan_barang = "SELECT id, kode_barang, nama_barang FROM barang ORDER BY nama_barang ASC";
$hasil_pilihan_barang = $conn->query($query_pilihan_barang);
$active_page = 'data_barang';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Barang - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">
<?php include 'includes/sidebar.php'; ?>
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-8 py-5 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-semibold text-slate-800"><i class="fas fa-box text-indigo-600 mr-2"></i> Kelola Data Barang</h2>
            <?php include 'includes/header_profile.php'; ?>
        </header>
        <div class="p-8 flex-1">
    <div class="max-w-6xl mx-auto">

        <?php if(isset($pesan_sukses)): ?>
            <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm">
                <p><?php echo $pesan_sukses; ?></p>
            </div>
        <?php endif; ?>

        <?php if(isset($pesan_error)): ?>
            <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-700 p-4 mb-6 rounded-xl shadow-sm">
                <p><?php echo $pesan_error; ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="card-modern p-6 h-fit">
                <h3 class="text-lg font-semibold mb-4 border-b border-slate-100 pb-2 text-slate-800">Tambah Barang Baru</h3>
                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Kode Barang</label>
                        <input type="text" name="kode_barang" required class="input-modern">
                    </div>
                    <div class="mb-4">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Nama Barang</label>
                        <input type="text" name="nama_barang" required class="input-modern">
                    </div>
                    <div class="mb-4">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Kategori</label>
                        <select name="kategori" required class="input-modern">
                            <option value="">-- Pilih Kategori --</option>
                            <option value="Waterbased">Waterbased</option>
                            <option value="Solventbased">Solventbased</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Isi Kemasan</label>
                        <input type="text" name="isi_kemasan" class="input-modern" placeholder="Contoh: 1 Liter / 500 ml / 1 Dus">
                    </div>
                    <div class="mb-4">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Harga (Rp)</label>
                        <input type="number" name="harga" required class="input-modern">
                    </div>
                    <div class="mb-6">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Stok Awal</label>
                        <input type="number" name="stok" required class="input-modern">
                    </div>
                    <button type="submit" name="tambah_barang" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-4 rounded-xl transition-all hover:shadow-lg">
                        Simpan Barang
                    </button>
                </form>
            </div>

            <div class="card-modern p-6 h-fit">
                <h3 class="text-lg font-semibold mb-4 border-b border-slate-100 pb-2 text-slate-800">Barang Keluar</h3>
                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Pilih Barang</label>
                        <select name="id_barang" required class="input-modern">
                            <option value="">-- Pilih Barang --</option>
                            <?php
                            if ($hasil_pilihan_barang && $hasil_pilihan_barang->num_rows > 0) {
                                while ($b = $hasil_pilihan_barang->fetch_assoc()) {
                                    echo "<option value='" . $b['id'] . "'>" .
                                         $b['kode_barang'] . " - " . $b['nama_barang'] .
                                         "</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-6">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Jumlah Keluar</label>
                        <input type="number" name="jumlah_keluar" min="1" required class="input-modern">
                    </div>
                    <button type="submit" name="barang_keluar" class="w-full bg-rose-600 hover:bg-rose-700 text-white font-semibold py-2.5 px-4 rounded-xl transition-all hover:shadow-lg">
                        Simpan Barang Keluar
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 card-modern overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse table-modern">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 font-medium">Kode</th>
                                <th class="px-4 py-3 font-medium">Nama Barang</th>
                                <th class="px-4 py-3 font-medium">Kategori</th>
                                <th class="px-4 py-3 font-medium">Isi Kemasan</th>
                                <th class="px-4 py-3 font-medium">Harga</th>
                                <th class="px-4 py-3 font-medium text-center">Stok</th>
                                <th class="px-4 py-3 font-medium text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm">
                            <?php
                            if ($hasil_tampil->num_rows > 0) {
                                while($row = $hasil_tampil->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td class='px-4 py-3 font-medium text-indigo-600'>" . $row['kode_barang'] . "</td>";
                                    echo "<td class='px-4 py-3'>" . $row['nama_barang'] . "</td>";
                                    echo "<td class='px-4 py-3'>" . $row['kategori'] . "</td>";
                                    echo "<td class='px-4 py-3'>" . htmlspecialchars($row['isi_kemasan'] ?? '-') . "</td>";
                                    echo "<td class='px-4 py-3'>Rp " . number_format($row['harga'], 0, ',', '.') . "</td>";
                                    
                                    // Warna stok berbeda jika menipis
                                    $warna_stok = ($row['stok'] < 5) ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700';
                                    echo "<td class='px-4 py-3 text-center'><span class='$warna_stok px-2 py-1 rounded-full font-bold'>" . $row['stok'] . "</span></td>";
                                    
                                    // Tombol Edit & Hapus (Persiapan untuk Update & Delete)
                                    echo "<td class='px-4 py-3 text-center'>
                                            <a href='edit_barang.php?id=" . $row['id'] . "' class='text-indigo-600 hover:text-indigo-700 mr-2' title='Edit'><i class='fas fa-edit'></i></a>
                                            <a href='hapus_barang.php?id=" . $row['id'] . "' onclick=\"return confirm('Yakin ingin menghapus barang ini?');\" class='text-rose-600 hover:text-rose-700' title='Hapus'><i class='fas fa-trash'></i></a>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='7' class='px-4 py-8 text-center text-slate-500'>Belum ada data barang. Silakan tambahkan.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
        </div>
        <?php include 'includes/footer.php'; ?>
    </main>
</body>
</html>