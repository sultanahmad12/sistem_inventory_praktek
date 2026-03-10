<?php
require_once 'auth_check.php';
require_once 'koneksi.php';

// Bulan laporan (format: YYYY-MM). Default: bulan ini.
$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
    $bulan = date('Y-m');
}
$tanggal_awal = $bulan . '-01';
$tanggal_akhir = date('Y-m-t', strtotime($tanggal_awal));

// Export CSV jika diminta
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan-stok-' . $bulan . '.csv"');
    echo "\xEF\xBB\xBF"; // BOM untuk Excel

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Bulan', 'Kode Barang', 'Nama Barang', 'Kategori', 'Isi Kemasan', 'Harga', 'Stok Saat Ini', 'Total Masuk (Bulan)', 'Total Keluar (Bulan)']);

    $sql = "
        SELECT 
            b.kode_barang,
            b.nama_barang,
            b.kategori,
            b.isi_kemasan,
            b.harga,
            b.stok,
            COALESCE(SUM(CASE WHEN t.jenis_transaksi = 'Masuk' THEN t.jumlah ELSE 0 END), 0) AS total_masuk,
            COALESCE(SUM(CASE WHEN t.jenis_transaksi = 'Keluar' THEN t.jumlah ELSE 0 END), 0) AS total_keluar
        FROM barang b
        LEFT JOIN transaksi t 
            ON t.id_barang = b.id
           AND t.jenis_transaksi IN ('Masuk', 'Keluar')
           AND DATE(t.tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
        GROUP BY b.id
        ORDER BY b.nama_barang ASC
    ";
    $r = @$conn->query($sql);
    if ($r) {
        while ($row = $r->fetch_assoc()) {
            fputcsv($out, [
                $bulan,
                $row['kode_barang'],
                $row['nama_barang'],
                $row['kategori'],
                $row['isi_kemasan'] ?? '',
                (float) $row['harga'],
                (int) $row['stok'],
                (int) $row['total_masuk'],
                (int) $row['total_keluar'],
            ]);
        }
    }
    fclose($out);
    exit;
}

// Tampilkan laporan (HTML)
$sql = "
    SELECT 
        b.id,
        b.kode_barang,
        b.nama_barang,
        b.kategori,
        b.isi_kemasan,
        b.harga,
        b.stok,
        COALESCE(SUM(CASE WHEN t.jenis_transaksi = 'Masuk' THEN t.jumlah ELSE 0 END), 0) AS total_masuk,
        COALESCE(SUM(CASE WHEN t.jenis_transaksi = 'Keluar' THEN t.jumlah ELSE 0 END), 0) AS total_keluar
    FROM barang b
    LEFT JOIN transaksi t 
        ON t.id_barang = b.id
       AND t.jenis_transaksi IN ('Masuk', 'Keluar')
       AND DATE(t.tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
    GROUP BY b.id
    ORDER BY b.nama_barang ASC
";
$hasil = @$conn->query($sql);

$grand_stok = 0;
$grand_masuk = 0;
$grand_keluar = 0;
if ($hasil) {
    while ($tmp = $hasil->fetch_assoc()) {
        $grand_stok += (int) $tmp['stok'];
        $grand_masuk += (int) $tmp['total_masuk'];
        $grand_keluar += (int) $tmp['total_keluar'];
    }
    // reset pointer
    $hasil->data_seek(0);
}

$active_page = 'laporan_bulanan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bulanan - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">
<?php include 'includes/sidebar.php'; ?>
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-8 py-5 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-semibold text-slate-800"><i class="fas fa-file-csv text-emerald-600 mr-2"></i> Laporan Bulanan</h2>
            <?php include 'includes/header_profile.php'; ?>
        </header>

        <div class="p-8 flex-1">
            <div class="max-w-6xl mx-auto space-y-6">

                <div class="card-modern p-6">
                    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                        <form method="GET" class="flex flex-col sm:flex-row sm:items-end gap-3">
                            <div>
                                <label class="block text-slate-700 text-sm font-semibold mb-2">Pilih Bulan</label>
                                <input type="month" name="bulan" value="<?php echo htmlspecialchars($bulan); ?>" class="input-modern">
                            </div>
                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-4 rounded-xl transition-all">
                                Tampilkan
                            </button>
                        </form>

                        <a href="laporan_bulanan.php?bulan=<?php echo urlencode($bulan); ?>&export=csv"
                           class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-4 rounded-xl transition-all">
                            <i class="fas fa-download"></i>
                            Export CSV
                        </a>
                    </div>
                    <p class="text-sm text-slate-500 mt-3">
                        Periode: <span class="font-semibold text-slate-700"><?php echo date('d M Y', strtotime($tanggal_awal)); ?></span>
                        &ndash;
                        <span class="font-semibold text-slate-700"><?php echo date('d M Y', strtotime($tanggal_akhir)); ?></span>
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="card-stat">
                        <div class="p-4 rounded-2xl bg-indigo-100 text-indigo-600 mr-4">
                            <i class="fas fa-cubes text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 font-medium">Total Stok (Saat Ini)</p>
                            <p class="text-3xl font-bold text-slate-800"><?php echo number_format($grand_stok, 0, ',', '.'); ?></p>
                        </div>
                    </div>
                    <div class="card-stat">
                        <div class="p-4 rounded-2xl bg-emerald-100 text-emerald-600 mr-4">
                            <i class="fas fa-arrow-down text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 font-medium">Total Masuk (Bulan)</p>
                            <p class="text-3xl font-bold text-slate-800"><?php echo number_format($grand_masuk, 0, ',', '.'); ?></p>
                        </div>
                    </div>
                    <div class="card-stat">
                        <div class="p-4 rounded-2xl bg-rose-100 text-rose-600 mr-4">
                            <i class="fas fa-arrow-up text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 font-medium">Total Keluar (Bulan)</p>
                            <p class="text-3xl font-bold text-slate-800"><?php echo number_format($grand_keluar, 0, ',', '.'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="card-modern overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                        <h3 class="font-semibold text-slate-800">Detail Stok per Barang</h3>
                        <span class="text-sm text-slate-500">Jumlah item: <?php echo $hasil ? $hasil->num_rows : 0; ?></span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse table-modern">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3 font-medium">Kode</th>
                                    <th class="px-6 py-3 font-medium">Nama Barang</th>
                                    <th class="px-6 py-3 font-medium">Kategori</th>
                                    <th class="px-6 py-3 font-medium">Isi Kemasan</th>
                                    <th class="px-6 py-3 font-medium text-right">Harga</th>
                                    <th class="px-6 py-3 font-medium text-center">Stok Saat Ini</th>
                                    <th class="px-6 py-3 font-medium text-center">Masuk (Bulan)</th>
                                    <th class="px-6 py-3 font-medium text-center">Keluar (Bulan)</th>
                                </tr>
                            </thead>
                            <tbody class="text-sm">
                                <?php if ($hasil && $hasil->num_rows > 0): ?>
                                    <?php while ($row = $hasil->fetch_assoc()): ?>
                                        <tr>
                                            <td class="px-6 py-3 font-medium text-indigo-600"><?php echo htmlspecialchars($row['kode_barang']); ?></td>
                                            <td class="px-6 py-3"><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                                            <td class="px-6 py-3"><?php echo htmlspecialchars($row['kategori']); ?></td>
                                            <td class="px-6 py-3"><?php echo htmlspecialchars($row['isi_kemasan'] ?? '-'); ?></td>
                                            <td class="px-6 py-3 text-right">Rp <?php echo number_format((float)$row['harga'], 0, ',', '.'); ?></td>
                                            <td class="px-6 py-3 text-center font-semibold"><?php echo (int)$row['stok']; ?></td>
                                            <td class="px-6 py-3 text-center text-emerald-700 font-semibold"><?php echo (int)$row['total_masuk']; ?></td>
                                            <td class="px-6 py-3 text-center text-rose-700 font-semibold"><?php echo (int)$row['total_keluar']; ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="px-6 py-10 text-center text-slate-500">Belum ada data barang.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>

        <?php include 'includes/footer.php'; ?>
    </main>
</body>
</html>

