<?php
require_once 'auth_check.php';
require_once 'koneksi.php';

// Ambil data barang yang dianggap sebagai "barang masuk"
$query_masuk = "SELECT * FROM barang ORDER BY id DESC";
$hasil_masuk = $conn->query($query_masuk);
$active_page = 'barang_masuk';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Masuk - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">
<?php include 'includes/sidebar.php'; ?>
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-8 py-5 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-semibold text-slate-800"><i class="fas fa-arrow-down text-emerald-500 mr-2"></i> Barang Masuk</h2>
            <?php include 'includes/header_profile.php'; ?>
        </header>
        <div class="p-8 flex-1">
    <div class="max-w-6xl mx-auto">

        <div class="card-modern overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <h3 class="font-semibold text-slate-800">Daftar Barang Masuk</h3>
                <a href="data_barang.php" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">
                    + Input Barang Baru
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse table-modern">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 font-medium">Kode</th>
                            <th class="px-6 py-3 font-medium">Nama Barang</th>
                            <th class="px-6 py-3 font-medium">Kategori</th>
                            <th class="px-6 py-3 font-medium">Isi Kemasan</th>
                            <th class="px-6 py-3 font-medium text-center">Stok Masuk</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php
                        if ($hasil_masuk && $hasil_masuk->num_rows > 0) {
                            while($row = $hasil_masuk->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td class='px-6 py-3 font-medium text-indigo-600'>" . $row['kode_barang'] . "</td>";
                                echo "<td class='px-6 py-3'>" . $row['nama_barang'] . "</td>";
                                echo "<td class='px-6 py-3'>" . $row['kategori'] . "</td>";
                                echo "<td class='px-6 py-3'>" . htmlspecialchars($row['isi_kemasan'] ?? '-') . "</td>";

                                $warna_stok = ($row['stok'] < 5) ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700';
                                echo "<td class='px-6 py-3 text-center'><span class='$warna_stok px-3 py-1 rounded-full font-bold'>"
                                        . $row['stok'] . " Unit</span></td>";

                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='px-6 py-8 text-center text-slate-500'>
                                    Belum ada data barang masuk. Silakan input dari menu Data Barang.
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

