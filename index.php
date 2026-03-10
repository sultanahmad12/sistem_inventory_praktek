<?php
require_once 'auth_check.php';
require_once 'koneksi.php';

// Total stok dari semua barang
$total_stok = 0;
$r_total_stok = @$conn->query("SELECT COALESCE(SUM(stok), 0) AS total FROM barang");
if ($r_total_stok && $row = $r_total_stok->fetch_assoc()) {
    $total_stok = (int) ($row['total'] ?? 0);
}

// Barang masuk & keluar bulan ini (dari tabel transaksi) - aman jika tabel belum ada
$barang_masuk_bulan = 0;
$barang_keluar_bulan = 0;
$r_masuk = @$conn->query("SELECT COALESCE(SUM(jumlah), 0) AS total FROM transaksi WHERE jenis_transaksi = 'Masuk' AND MONTH(tanggal) = MONTH(CURRENT_DATE()) AND YEAR(tanggal) = YEAR(CURRENT_DATE())");
if ($r_masuk && $row = $r_masuk->fetch_assoc()) {
    $barang_masuk_bulan = (int) ($row['total'] ?? 0);
}
$r_keluar = @$conn->query("SELECT COALESCE(SUM(jumlah), 0) AS total FROM transaksi WHERE jenis_transaksi = 'Keluar' AND MONTH(tanggal) = MONTH(CURRENT_DATE()) AND YEAR(tanggal) = YEAR(CURRENT_DATE())");
if ($r_keluar && $row = $r_keluar->fetch_assoc()) {
    $barang_keluar_bulan = (int) ($row['total'] ?? 0);
}

// Ambil 10 aktivitas terakhir (barang masuk & keluar) dari tabel transaksi
$hasil_aktivitas = null;
$query_aktivitas = "SELECT t.tanggal AS tanggal, b.nama_barang, t.jenis_transaksi AS jenis, t.jumlah AS jumlah FROM transaksi t JOIN barang b ON t.id_barang = b.id WHERE t.jenis_transaksi IN ('Masuk', 'Keluar') ORDER BY t.tanggal DESC LIMIT 10";
$hasil_aktivitas = @$conn->query($query_aktivitas);

// Data bulanan untuk diagram garis (12 bulan terakhir)
$chart_labels = [];
$chart_masuk = [];
$chart_keluar = [];
for ($i = 11; $i >= 0; $i--) {
    $d = date('Y-m', strtotime("-$i months"));
    $chart_labels[] = date('M Y', strtotime($d . '-01'));
}
$query_chart = @$conn->query("
    SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
           SUM(CASE WHEN jenis_transaksi = 'Masuk' THEN jumlah ELSE 0 END) AS masuk,
           SUM(CASE WHEN jenis_transaksi = 'Keluar' THEN jumlah ELSE 0 END) AS keluar
    FROM transaksi
    WHERE jenis_transaksi IN ('Masuk', 'Keluar')
      AND tanggal >= DATE_SUB(CURRENT_DATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
    ORDER BY bulan
");
$chart_data = [];
if ($query_chart && $query_chart->num_rows > 0) {
    while ($r = $query_chart->fetch_assoc()) {
        $chart_data[$r['bulan']] = ['masuk' => (int)$r['masuk'], 'keluar' => (int)$r['keluar']];
    }
}
foreach ($chart_labels as $i => $l) {
    $key = date('Y-m', strtotime("-" . (11 - $i) . " months"));
    $chart_masuk[] = $chart_data[$key]['masuk'] ?? 0;
    $chart_keluar[] = $chart_data[$key]['keluar'] ?? 0;
}

$active_page = 'index';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Inventory Cerdas</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">
<?php include 'includes/sidebar.php'; ?>
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-8 py-5 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-semibold text-slate-800">Overview Inventory</h2>
            <?php include 'includes/header_profile.php'; ?>
        </header>

        <div class="p-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="card-stat">
                    <div class="p-4 rounded-2xl bg-indigo-100 text-indigo-600 mr-4">
                        <i class="fas fa-cube text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500 font-medium">Total Stok Barang</p>
                        <p class="text-3xl font-bold text-slate-800"><?php echo number_format($total_stok, 0, ',', '.'); ?></p>
                    </div>
                </div>
                
                <div class="card-stat">
                    <div class="p-4 rounded-2xl bg-emerald-100 text-emerald-600 mr-4">
                        <i class="fas fa-arrow-circle-down text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500 font-medium">Barang Masuk (Bulan Ini)</p>
                        <p class="text-3xl font-bold text-slate-800"><?php echo number_format($barang_masuk_bulan, 0, ',', '.'); ?></p>
                    </div>
                </div>

                <div class="card-stat">
                    <div class="p-4 rounded-2xl bg-rose-100 text-rose-600 mr-4">
                        <i class="fas fa-arrow-circle-up text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500 font-medium">Barang Keluar (Bulan Ini)</p>
                        <p class="text-3xl font-bold text-slate-800"><?php echo number_format($barang_keluar_bulan, 0, ',', '.'); ?></p>
                    </div>
                </div>
            </div>

            <div class="card-modern overflow-hidden mb-8">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                    <h3 class="font-semibold text-slate-800"><i class="fas fa-chart-line text-indigo-500 mr-2"></i>Perkembangan Barang Masuk & Keluar per Bulan</h3>
                </div>
                <div class="p-6">
                    <div class="h-72">
                        <canvas id="chartGaris"></canvas>
                    </div>
                </div>
            </div>

            <div class="card-modern overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                    <h3 class="font-semibold text-slate-800">Aktivitas Terakhir</h3>
                    <a href="data_barang.php" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">Lihat Semua</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse table-modern">
                        <thead>
                            <tr>
                                <th class="px-6 py-4 font-medium">Tanggal</th>
                                <th class="px-6 py-4 font-medium">Nama Barang</th>
                                <th class="px-6 py-4 font-medium">Jenis</th>
                                <th class="px-6 py-4 font-medium">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="text-slate-600 text-sm">
                            <?php
                            if ($hasil_aktivitas && $hasil_aktivitas->num_rows > 0) {
                                while ($row = $hasil_aktivitas->fetch_assoc()) {
                                    $tanggal = date('d M Y H:i', strtotime($row['tanggal']));
                                    $jenis = $row['jenis'];
                                    $jumlah = (int) $row['jumlah'];

                                    $badgeClass = $jenis === 'Masuk'
                                        ? 'bg-emerald-100 text-emerald-700'
                                        : 'bg-rose-100 text-rose-700';

                                    $jumlahText = ($jenis === 'Masuk' ? '+' : '-') . $jumlah . ' Unit';

                                    echo "<tr>";
                                    echo "<td class='px-6 py-4'>" . $tanggal . "</td>";
                                    echo "<td class='px-6 py-4 font-medium'>" . $row['nama_barang'] . "</td>";
                                    echo "<td class='px-6 py-4'><span class='$badgeClass px-3 py-1 rounded-full text-xs font-semibold'>" . $jenis . "</span></td>";
                                    echo "<td class='px-6 py-4'>" . $jumlahText . "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' class='px-6 py-8 text-center text-slate-500'>Belum ada aktivitas barang masuk/keluar.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php include 'includes/footer.php'; ?>
    </main>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('chartGaris');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [
                {
                    label: 'Barang Masuk',
                    data: <?php echo json_encode($chart_masuk); ?>,
                    borderColor: 'rgb(16, 185, 129)',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.3,
                    fill: true
                },
                {
                    label: 'Barang Keluar',
                    data: <?php echo json_encode($chart_keluar); ?>,
                    borderColor: 'rgb(244, 63, 94)',
                    backgroundColor: 'rgba(244, 63, 94, 0.1)',
                    tension: 0.3,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 }
                }
            }
        }
    });
});
</script>
</body>
</html>