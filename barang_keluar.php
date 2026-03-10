<?php
require_once 'auth_check.php';
require_once 'koneksi.php';

// Ambil data transaksi barang keluar dari tabel transaksi
$query_keluar = "
    SELECT t.id, t.tanggal, t.jumlah, 
           b.kode_barang, b.nama_barang
    FROM transaksi t
    JOIN barang b ON t.id_barang = b.id
    WHERE t.jenis_transaksi = 'Keluar'
    ORDER BY t.tanggal DESC
";
$hasil_keluar = $conn->query($query_keluar);
$active_page = 'barang_keluar';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Keluar - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">
<?php include 'includes/sidebar.php'; ?>
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-8 py-5 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-semibold text-slate-800"><i class="fas fa-arrow-up text-rose-500 mr-2"></i> Barang Keluar</h2>
            <?php include 'includes/header_profile.php'; ?>
        </header>
        <div class="p-8 flex-1">
    <div class="max-w-6xl mx-auto">

        <div class="card-modern overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <h3 class="font-semibold text-slate-800">Riwayat Barang Keluar</h3>
                <a href="data_barang.php" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">
                    + Input Barang Keluar
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse table-modern">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 font-medium">Tanggal</th>
                            <th class="px-6 py-3 font-medium">Kode</th>
                            <th class="px-6 py-3 font-medium">Nama Barang</th>
                            <th class="px-6 py-3 font-medium text-center">Jumlah Keluar</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php
                        if ($hasil_keluar && $hasil_keluar->num_rows > 0) {
                            while($row = $hasil_keluar->fetch_assoc()) {
                                $tanggal = date('d M Y H:i', strtotime($row['tanggal']));
                                echo "<tr>";
                                echo "<td class='px-6 py-3 text-gray-700'>" . $tanggal . "</td>";
                                echo "<td class='px-6 py-3 font-medium text-indigo-600'>" . $row['kode_barang'] . "</td>";
                                echo "<td class='px-6 py-3'>" . $row['nama_barang'] . "</td>";
                                echo "<td class='px-6 py-3 text-center text-red-600 font-semibold'>-" . $row['jumlah'] . " Unit</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' class='px-6 py-8 text-center text-slate-500'>
                                    Belum ada transaksi barang keluar. Silakan catat dari menu Data Barang.
                                  </td></tr>";
                        }
                        ?>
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

