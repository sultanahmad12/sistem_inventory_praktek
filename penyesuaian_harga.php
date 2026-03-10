<?php
require_once 'auth_check.php';
require_once 'koneksi.php';

// Pastikan kolom harga_lama ada di tabel transaksi (untuk menyimpan harga sebelum disesuaikan)
$cek = @$conn->query("SHOW COLUMNS FROM transaksi LIKE 'harga_lama'");
if ($cek && $cek->num_rows === 0) {
    $conn->query("ALTER TABLE transaksi ADD COLUMN harga_lama DECIMAL(10,2) NULL AFTER jumlah");
}

$pesan_sukses = '';
$pesan_error = '';

// Proses penyesuaian harga
if (isset($_POST['sesuaikan_harga'])) {
    $id_barang = (int) ($_POST['id_barang'] ?? 0);
    $harga_baru = (float) ($_POST['harga_baru'] ?? 0);

    if ($id_barang <= 0 || $harga_baru < 0) {
        $pesan_error = 'Pilih barang dan masukkan harga baru yang valid.';
    } else {
        $r = $conn->query("SELECT nama_barang, harga FROM barang WHERE id = $id_barang LIMIT 1");
        if ($r && $r->num_rows > 0) {
            $b = $r->fetch_assoc();
            $harga_lama = (float) $b['harga'];

            if ($harga_baru == $harga_lama) {
                $pesan_error = 'Harga baru sama dengan harga saat ini. Tidak ada perubahan.';
            } else {
                $conn->query("UPDATE barang SET harga = $harga_baru WHERE id = $id_barang");
                $conn->query("INSERT INTO transaksi (id_barang, jenis_transaksi, jumlah, harga_lama, harga_baru) VALUES ($id_barang, 'Penyesuaian Harga', 0, $harga_lama, $harga_baru)");
                $pesan_sukses = "Harga {$b['nama_barang']} berhasil disesuaikan dari Rp " . number_format($harga_lama, 0, ',', '.') . " menjadi Rp " . number_format($harga_baru, 0, ',', '.') . ".";
            }
        } else {
            $pesan_error = 'Barang tidak ditemukan.';
        }
    }
}

// Data untuk dropdown barang
$hasil_barang = $conn->query("SELECT id, kode_barang, nama_barang, harga FROM barang ORDER BY nama_barang ASC");

// Riwayat penyesuaian harga
$query_riwayat = "SELECT t.id, t.tanggal, t.harga_lama, t.harga_baru, b.kode_barang, b.nama_barang 
                  FROM transaksi t 
                  JOIN barang b ON t.id_barang = b.id 
                  WHERE t.jenis_transaksi = 'Penyesuaian Harga' 
                  ORDER BY t.tanggal DESC";
$hasil_riwayat = $conn->query($query_riwayat);
$active_page = 'penyesuaian_harga';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penyesuaian Harga - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">
<?php include 'includes/sidebar.php'; ?>
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-8 py-5 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-semibold text-slate-800"><i class="fas fa-tags text-amber-500 mr-2"></i> Penyesuaian Harga</h2>
            <?php include 'includes/header_profile.php'; ?>
        </header>
        <div class="p-8 flex-1">
    <div class="max-w-6xl mx-auto">

        <?php if ($pesan_sukses): ?>
            <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm"><?php echo $pesan_sukses; ?></div>
        <?php endif; ?>
        <?php if ($pesan_error): ?>
            <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-700 p-4 mb-6 rounded-xl shadow-sm"><?php echo $pesan_error; ?></div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="card-modern p-6 h-fit">
                <h3 class="text-lg font-semibold mb-4 border-b border-slate-100 pb-2 text-slate-800">Sesuaikan Harga Barang</h3>
                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Pilih Barang</label>
                        <select name="id_barang" id="id_barang" required class="input-modern">
                            <option value="">-- Pilih Barang --</option>
                            <?php
                            if ($hasil_barang && $hasil_barang->num_rows > 0) {
                                while ($brg = $hasil_barang->fetch_assoc()) {
                                    $h = number_format($brg['harga'], 0, ',', '.');
                                    echo "<option value='{$brg['id']}' data-harga='{$brg['harga']}'>{$brg['kode_barang']} - {$brg['nama_barang']} (Rp $h)</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Harga Saat Ini</label>
                        <input type="text" id="harga_saat_ini" readonly class="input-modern bg-slate-50 text-slate-600" placeholder="Pilih barang dulu">
                    </div>
                    <div class="mb-6">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Harga Baru (Rp)</label>
                        <input type="number" name="harga_baru" id="harga_baru" min="0" step="1" required class="input-modern" placeholder="Masukkan harga baru">
                    </div>
                    <button type="submit" name="sesuaikan_harga" class="w-full bg-amber-500 hover:bg-amber-600 text-white font-semibold py-2.5 px-4 rounded-xl transition-all hover:shadow-lg">
                        <i class="fas fa-edit mr-2"></i> Simpan Penyesuaian
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 card-modern overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                    <h3 class="font-semibold text-slate-800">Riwayat Penyesuaian Harga</h3>
                    <p class="text-sm text-slate-500 mt-1">Perbedaan harga lama dengan harga baru</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse table-modern">
                        <thead>
                            <tr>
                                <th class="px-6 py-3 font-medium">Tanggal</th>
                                <th class="px-6 py-3 font-medium">Barang</th>
                                <th class="px-6 py-3 font-medium text-right">Harga Lama</th>
                                <th class="px-6 py-3 font-medium text-right">Harga Baru</th>
                                <th class="px-6 py-3 font-medium text-center">Selisih</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm">
                            <?php
                            if ($hasil_riwayat && $hasil_riwayat->num_rows > 0) {
                                while ($row = $hasil_riwayat->fetch_assoc()) {
                                    $harga_lama = (float) ($row['harga_lama'] ?? $row['harga_baru']);
                                    $harga_baru = (float) $row['harga_baru'];
                                    $selisih = $harga_baru - $harga_lama;
                                    $tanggal = date('d M Y H:i', strtotime($row['tanggal']));
                                    $naik_turun = $selisih >= 0 ? 'naik' : 'turun';
                                    $badge = $selisih >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700';
                                    $tanda = $selisih >= 0 ? '+' : '';
                                    echo "<tr>";
                                    echo "<td class='px-6 py-3 text-gray-700'>$tanggal</td>";
                                    echo "<td class='px-6 py-3 font-medium'>{$row['kode_barang']} - {$row['nama_barang']}</td>";
                                    echo "<td class='px-6 py-3 text-right'>Rp " . number_format($harga_lama, 0, ',', '.') . "</td>";
                                    echo "<td class='px-6 py-3 text-right font-semibold'>Rp " . number_format($harga_baru, 0, ',', '.') . "</td>";
                                    echo "<td class='px-6 py-3 text-center'><span class='$badge px-2 py-1 rounded-full font-semibold'>$tanda" . number_format($selisih, 0, ',', '.') . "</span></td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' class='px-6 py-8 text-center text-slate-500'>Belum ada riwayat penyesuaian harga.</td></tr>";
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
    <script>
        document.getElementById('id_barang').addEventListener('change', function() {
            var opt = this.options[this.selectedIndex];
            var harga = opt.getAttribute('data-harga');
            var inp = document.getElementById('harga_saat_ini');
            var inpBaru = document.getElementById('harga_baru');
            if (harga) {
                inp.value = 'Rp ' + parseInt(harga).toLocaleString('id-ID');
                inpBaru.placeholder = 'Harga baru (saat ini: Rp ' + parseInt(harga).toLocaleString('id-ID') + ')';
            } else {
                inp.value = '';
                inpBaru.placeholder = 'Masukkan harga baru';
            }
        });
    </script>
</body>
</html>
