<?php
// Data untuk slideshow (jika koneksi ada)
$sidebar_stok = 0;
$sidebar_masuk = 0;
$sidebar_keluar = 0;
if (isset($conn)) {
    $r = @$conn->query("SELECT COALESCE(SUM(stok), 0) AS t FROM barang");
    if ($r && $row = $r->fetch_assoc()) $sidebar_stok = (int)$row['t'];
    $r = @$conn->query("SELECT COALESCE(SUM(jumlah), 0) AS t FROM transaksi WHERE jenis_transaksi = 'Masuk' AND MONTH(tanggal) = MONTH(CURRENT_DATE()) AND YEAR(tanggal) = YEAR(CURRENT_DATE())");
    if ($r && $row = $r->fetch_assoc()) $sidebar_masuk = (int)$row['t'];
    $r = @$conn->query("SELECT COALESCE(SUM(jumlah), 0) AS t FROM transaksi WHERE jenis_transaksi = 'Keluar' AND MONTH(tanggal) = MONTH(CURRENT_DATE()) AND YEAR(tanggal) = YEAR(CURRENT_DATE())");
    if ($r && $row = $r->fetch_assoc()) $sidebar_keluar = (int)$row['t'];
}
$active = $active_page ?? 'index';
?>
<aside class="w-64 sidebar-navy flex flex-col shadow-2xl flex-shrink-0">
    <div class="p-6 flex items-center justify-center border-b border-white/10">
        <div class="w-12 h-12 rounded-xl bg-white/15 flex items-center justify-center mr-3">
            <i class="fas fa-boxes text-xl text-sky-300"></i>
        </div>
        <h1 class="text-xl font-bold tracking-tight text-white">InvenTech</h1>
    </div>

    <div class="sidebar-slideshow mx-4 mt-4 rounded-xl overflow-hidden border border-white/10">
        <div class="slideshow-container">
            <div class="slide active">
                <div class="p-4 bg-white/5">
                    <i class="fas fa-cube text-2xl text-sky-400 mb-2"></i>
                    <p class="text-white/90 text-sm font-medium">Total Stok</p>
                    <p class="text-sky-300 text-lg font-bold"><?php echo number_format($sidebar_stok, 0, ',', '.'); ?></p>
                </div>
            </div>
            <div class="slide">
                <div class="p-4 bg-white/5">
                    <i class="fas fa-arrow-down text-2xl text-emerald-400 mb-2"></i>
                    <p class="text-white/90 text-sm font-medium">Barang Masuk</p>
                    <p class="text-emerald-300 text-lg font-bold"><?php echo number_format($sidebar_masuk, 0, ',', '.'); ?></p>
                </div>
            </div>
            <div class="slide">
                <div class="p-4 bg-white/5">
                    <i class="fas fa-arrow-up text-2xl text-rose-400 mb-2"></i>
                    <p class="text-white/90 text-sm font-medium">Barang Keluar</p>
                    <p class="text-rose-300 text-lg font-bold"><?php echo number_format($sidebar_keluar, 0, ',', '.'); ?></p>
                </div>
            </div>
            <div class="slide">
                <div class="p-4 bg-white/5">
                    <i class="fas fa-chart-line text-2xl text-amber-400 mb-2"></i>
                    <p class="text-white/90 text-sm font-medium">Sistem Inventory</p>
                    <p class="text-amber-300 text-sm">Kelola stok dengan mudah</p>
                </div>
            </div>
        </div>
        <div class="slideshow-dots flex justify-center gap-1.5 py-2">
            <span class="dot active" data-slide="0"></span>
            <span class="dot" data-slide="1"></span>
            <span class="dot" data-slide="2"></span>
            <span class="dot" data-slide="3"></span>
        </div>
    </div>

    <nav class="flex-1 px-4 py-6 space-y-1">
        <a href="index.php" class="nav-link nav-link-navy <?php echo $active === 'index' ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt w-6 text-sky-300"></i>
            <span>Dashboard</span>
        </a>
        <a href="data_barang.php" class="nav-link nav-link-navy <?php echo $active === 'data_barang' ? 'active' : ''; ?>">
            <i class="fas fa-box w-6 text-sky-300"></i>
            <span>Data Barang</span>
        </a>
        <a href="barang_masuk.php" class="nav-link nav-link-navy <?php echo $active === 'barang_masuk' ? 'active' : ''; ?>">
            <i class="fas fa-arrow-down w-6 text-emerald-400"></i>
            <span>Barang Masuk</span>
        </a>
        <a href="barang_keluar.php" class="nav-link nav-link-navy <?php echo $active === 'barang_keluar' ? 'active' : ''; ?>">
            <i class="fas fa-arrow-up w-6 text-rose-400"></i>
            <span>Barang Keluar</span>
        </a>
        <a href="penyesuaian_harga.php" class="nav-link nav-link-navy <?php echo $active === 'penyesuaian_harga' ? 'active' : ''; ?>">
            <i class="fas fa-tags w-6 text-amber-400"></i>
            <span>Penyesuaian Harga</span>
        </a>
        <a href="permintaan_barang.php" class="nav-link nav-link-navy <?php echo $active === 'permintaan_barang' ? 'active' : ''; ?>">
            <i class="fas fa-clipboard-list w-6 text-indigo-400"></i>
            <span>Permintaan Barang</span>
        </a>
        <a href="kelola_permintaan.php" class="nav-link nav-link-navy <?php echo $active === 'kelola_permintaan' ? 'active' : ''; ?>">
            <i class="fas fa-tasks w-6 text-purple-400"></i>
            <span>Kelola Permintaan</span>
        </a>
        <a href="laporan_bulanan.php" class="nav-link nav-link-navy <?php echo $active === 'laporan_bulanan' ? 'active' : ''; ?>">
            <i class="fas fa-file-alt w-6 text-sky-300"></i>
            <span>Laporan Bulanan</span>
        </a>
        <a href="profile.php" class="nav-link nav-link-navy <?php echo $active === 'profile' ? 'active' : ''; ?>">
            <i class="fas fa-user w-6 text-sky-300"></i>
            <span>Data User</span>
        </a>
        <a href="logout.php" class="nav-link nav-link-navy mt-auto text-rose-200 hover:bg-rose-500/20 hover:text-rose-100">
            <i class="fas fa-sign-out-alt w-6"></i>
            <span>Keluar</span>
        </a>
    </nav>
</aside>

<script>
(function(){
    let si = 0;
    const slides = document.querySelectorAll('.sidebar-slideshow .slide');
    const dots = document.querySelectorAll('.sidebar-slideshow .dot');
    if (slides.length < 2) return;
    function go(n) {
        si = (n + slides.length) % slides.length;
        slides.forEach((s,i) => s.classList.toggle('active', i===si));
        dots.forEach((d,i) => d.classList.toggle('active', i===si));
    }
    setInterval(() => go(si+1), 3000);
    dots.forEach((d,i) => d.addEventListener('click', () => go(i)));
})();
</script>
