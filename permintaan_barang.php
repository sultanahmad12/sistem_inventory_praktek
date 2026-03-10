<?php
// filepath: c:\laragon\www\sistem_inventory\permintaan_barang.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'auth_check.php';
require_once 'koneksi.php';

// Debug: Cek koneksi database
if (!$conn) {
    die(json_encode(['success' => false, 'message' => 'Koneksi database gagal']));
}

// Debug: Cek session
if (!isset($_SESSION['id_user'])) {
    // Coba gunakan nama session variable lain yang mungkin digunakan
    if (isset($_SESSION['user_id'])) {
        $_SESSION['id_user'] = $_SESSION['user_id'];
    } elseif (isset($_SESSION['id'])) {
        $_SESSION['id_user'] = $_SESSION['id'];
    } else {
        // Jika masih tidak ada, debug
        error_log("Session vars: " . print_r($_SESSION, true));
    }
}

// Jika request AJAX untuk list
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    
    $status = $_GET['status'] ?? 'semua';
    $search = $_GET['search'] ?? '';
    
    try {
        // Query dengan prepared statement yang benar
        if ($status != 'semua' && !empty($search)) {
            $search = '%' . $search . '%';
            $stmt = $conn->prepare("
                SELECT 
                    pb.id,
                    pb.nomor_permintaan,
                    pb.tanggal_permintaan,
                    pb.status,
                    u.username,
                    COUNT(dpb.id) as total_item,
                    COALESCE(SUM(dpb.jumlah_diminta), 0) as total_jumlah
                FROM permintaan_barang pb
                JOIN users u ON pb.id_user = u.id
                LEFT JOIN detail_permintaan_barang dpb ON pb.id = dpb.id_permintaan
                WHERE pb.status = ? AND (pb.nomor_permintaan LIKE ? OR u.username LIKE ?)
                GROUP BY pb.id
                ORDER BY pb.tanggal_permintaan DESC
            ");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("sss", $status, $search, $search);
        } elseif ($status != 'semua') {
            $stmt = $conn->prepare("
                SELECT 
                    pb.id,
                    pb.nomor_permintaan,
                    pb.tanggal_permintaan,
                    pb.status,
                    u.username,
                    COUNT(dpb.id) as total_item,
                    COALESCE(SUM(dpb.jumlah_diminta), 0) as total_jumlah
                FROM permintaan_barang pb
                JOIN users u ON pb.id_user = u.id
                LEFT JOIN detail_permintaan_barang dpb ON pb.id = dpb.id_permintaan
                WHERE pb.status = ?
                GROUP BY pb.id
                ORDER BY pb.tanggal_permintaan DESC
            ");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("s", $status);
        } elseif (!empty($search)) {
            $search = '%' . $search . '%';
            $stmt = $conn->prepare("
                SELECT 
                    pb.id,
                    pb.nomor_permintaan,
                    pb.tanggal_permintaan,
                    pb.status,
                    u.username,
                    COUNT(dpb.id) as total_item,
                    COALESCE(SUM(dpb.jumlah_diminta), 0) as total_jumlah
                FROM permintaan_barang pb
                JOIN users u ON pb.id_user = u.id
                LEFT JOIN detail_permintaan_barang dpb ON pb.id = dpb.id_permintaan
                WHERE pb.nomor_permintaan LIKE ? OR u.username LIKE ?
                GROUP BY pb.id
                ORDER BY pb.tanggal_permintaan DESC
            ");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("ss", $search, $search);
        } else {
            $stmt = $conn->prepare("
                SELECT 
                    pb.id,
                    pb.nomor_permintaan,
                    pb.tanggal_permintaan,
                    pb.status,
                    u.username,
                    COUNT(dpb.id) as total_item,
                    COALESCE(SUM(dpb.jumlah_diminta), 0) as total_jumlah
                FROM permintaan_barang pb
                JOIN users u ON pb.id_user = u.id
                LEFT JOIN detail_permintaan_barang dpb ON pb.id = dpb.id_permintaan
                GROUP BY pb.id
                ORDER BY pb.tanggal_permintaan DESC
            ");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
        }
        
        $stmt->execute();
        $hasil = $stmt->get_result();
        
        $data = [];
        while ($row = $hasil->fetch_assoc()) {
            $data[] = $row;
        }
        
        echo json_encode(['success' => true, 'data' => $data]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Jika POST: tambah permintaan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'tambah') {
            try {
                // Cek session dengan lebih fleksibel
                $id_user = null;
                if (isset($_SESSION['id_user'])) {
                    $id_user = $_SESSION['id_user'];
                } elseif (isset($_SESSION['user_id'])) {
                    $id_user = $_SESSION['user_id'];
                } elseif (isset($_SESSION['id'])) {
                    $id_user = $_SESSION['id'];
                }

                if (!$id_user) {
                    throw new Exception("Session tidak valid. Silakan login kembali.");
                }

                // Generate nomor permintaan
                $tahun = date('Y');
                $bulan = date('m');
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM permintaan_barang WHERE YEAR(tanggal_permintaan) = ? AND MONTH(tanggal_permintaan) = ?");
                
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                
                $stmt->bind_param("ss", $tahun, $bulan);
                $stmt->execute();
                $result = $stmt->get_result()->fetch_assoc();
                $nomor = "PB-" . $tahun . $bulan . "-" . str_pad($result['count'] + 1, 4, '0', STR_PAD_LEFT);
                
                $catatan = $_POST['catatan'] ?? '';
                $status_default = 'Menunggu';
                
                $stmt = $conn->prepare("INSERT INTO permintaan_barang (nomor_permintaan, id_user, catatan, status) VALUES (?, ?, ?, ?)");
                
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                
                $stmt->bind_param("siss", $nomor, $id_user, $catatan, $status_default);
                
                if ($stmt->execute()) {
                    $id_permintaan = $conn->insert_id;
                    
                    // Tambah detail barang
                    $barang_list = $_POST['barang'] ?? [];
                    $jumlah_list = $_POST['jumlah'] ?? [];
                    
                    $success = true;
                    foreach ($barang_list as $index => $id_barang) {
                        if (!empty($id_barang)) {
                            $jumlah = (int)$jumlah_list[$index];
                            $stmt_detail = $conn->prepare("INSERT INTO detail_permintaan_barang (id_permintaan, id_barang, jumlah_diminta) VALUES (?, ?, ?)");
                            
                            if (!$stmt_detail) {
                                throw new Exception("Prepare failed: " . $conn->error);
                            }
                            
                            $stmt_detail->bind_param("iii", $id_permintaan, $id_barang, $jumlah);
                            if (!$stmt_detail->execute()) {
                                throw new Exception("Execute failed: " . $stmt_detail->error);
                            }
                        }
                    }
                    
                    echo json_encode(['success' => true, 'message' => 'Permintaan berhasil dibuat', 'nomor' => $nomor]);
                } else {
                    throw new Exception("Execute failed: " . $stmt->error);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
        }
    }
}

// Ambil data barang untuk dropdown
$barang_result = $conn->query("SELECT id, kode_barang, nama_barang FROM barang ORDER BY nama_barang ASC");

if (!$barang_result) {
    die("Error query barang: " . $conn->error);
}

$barang_list = [];
while ($row = $barang_result->fetch_assoc()) {
    $barang_list[] = $row;
}

$active = 'permintaan_barang';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Barang - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">
<?php include 'includes/sidebar.php'; ?>
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-8 py-5 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-semibold text-slate-800"><i class="fas fa-clipboard-list text-blue-600 mr-2"></i> Permintaan Barang</h2>
            <?php include 'includes/header_profile.php'; ?>
        </header>

        <div class="p-8 flex-1">
            <div class="max-w-7xl mx-auto space-y-6">

                <!-- Button Tambah Permintaan -->
                <div class="flex justify-end">
                    <button onclick="openModalTambah()" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-6 rounded-xl transition-all">
                        <i class="fas fa-plus"></i>
                        Buat Permintaan Baru
                    </button>
                </div>

                <!-- Filter & Search -->
                <div class="card-modern p-6">
                    <div class="flex flex-col md:flex-row gap-4">
                        <div class="flex-1">
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Cari Permintaan</label>
                            <input type="text" id="searchInput" placeholder="No. Permintaan / User..." class="input-modern w-full">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Filter Status</label>
                            <select id="statusFilter" class="input-modern">
                                <option value="semua">Semua Status</option>
                                <option value="Menunggu">Menunggu</option>
                                <option value="Disetujui">Disetujui</option>
                                <option value="Ditolak">Ditolak</option>
                                <option value="Selesai">Selesai</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Tabel Permintaan -->
                <div class="card-modern overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-semibold text-slate-800">Daftar Permintaan Anda</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse table-modern">
                            <thead>
                                <tr class="bg-slate-50">
                                    <th class="px-6 py-3 font-medium text-slate-700">No. Permintaan</th>
                                    <th class="px-6 py-3 font-medium text-slate-700">Tanggal</th>
                                    <th class="px-6 py-3 font-medium text-slate-700">Total Item</th>
                                    <th class="px-6 py-3 font-medium text-slate-700">Total Jumlah</th>
                                    <th class="px-6 py-3 font-medium text-slate-700">Status</th>
                                    <th class="px-6 py-3 font-medium text-center text-slate-700">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tableBody" class="text-sm">
                                <tr><td colspan="6" class="px-6 py-10 text-center text-slate-500">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>

        <?php include 'includes/footer.php'; ?>
    </main>

    <!-- Modal Tambah Permintaan -->
    <div id="modalTambah" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white border-b border-slate-100 px-8 py-5 flex justify-between items-center">
                <h3 class="text-xl font-semibold text-slate-800">Buat Permintaan Barang Baru</h3>
                <button onclick="closeModalTambah()" class="text-slate-500 hover:text-slate-700 text-2xl">&times;</button>
            </div>
            
            <form id="formTambah" class="p-8 space-y-6">
                <div>
                    <label class="block text-slate-700 text-sm font-semibold mb-2">Catatan (Opsional)</label>
                    <textarea name="catatan" class="input-modern w-full h-24" placeholder="Masukkan catatan untuk permintaan ini..."></textarea>
                </div>

                <div class="space-y-4">
                    <div class="flex justify-between items-center">
                        <h4 class="font-semibold text-slate-800">Detail Barang</h4>
                        <button type="button" onclick="addBarangRow()" class="text-blue-600 hover:text-blue-700 font-semibold text-sm">
                            <i class="fas fa-plus mr-1"></i> Tambah Barang
                        </button>
                    </div>
                    
                    <div id="barangContainer" class="space-y-3">
                        <!-- Barang rows akan ditambah di sini -->
                    </div>
                </div>

                <div class="flex gap-3 justify-end pt-6 border-t border-slate-100">
                    <button type="button" onclick="closeModalTambah()" class="px-6 py-2.5 text-slate-700 border border-slate-300 rounded-xl hover:bg-slate-50 font-semibold transition-all">Batal</button>
                    <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-semibold transition-all">Buat Permintaan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Detail Info -->
    <div id="modalDetail" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white border-b border-slate-100 px-8 py-5 flex justify-between items-center">
                <h3 class="text-xl font-semibold text-slate-800">Detail Permintaan</h3>
                <button onclick="closeModalDetail()" class="text-slate-500 hover:text-slate-700 text-2xl">&times;</button>
            </div>
            
            <div id="detailContent" class="p-8">
                <!-- Content akan dimuat via AJAX -->
            </div>
        </div>
    </div>

    <script>
        let currentDetailId = null;
        let barangListData = <?php echo json_encode($barang_list); ?>;

        // Load data saat halaman load
        document.addEventListener('DOMContentLoaded', () => {
            loadData();
            
            // Event listeners
            document.getElementById('searchInput').addEventListener('input', () => loadData());
            document.getElementById('statusFilter').addEventListener('change', () => loadData());
            document.getElementById('formTambah').addEventListener('submit', handleTambahPermintaan);
            
            // Tambah 1 row barang default
            addBarangRow();
        });

        function loadData() {
            const search = document.getElementById('searchInput').value;
            const status = document.getElementById('statusFilter').value;
            
            fetch(`permintaan_barang.php?ajax=1&search=${encodeURIComponent(search)}&status=${status}`)
                .then(response => response.json())
                .then(data => {
                    const tbody = document.getElementById('tableBody');
                    tbody.innerHTML = '';
                    
                    if (data.data && data.data.length > 0) {
                        data.data.forEach(row => {
                            const statusColor = {
                                'Menunggu': 'yellow',
                                'Disetujui': 'green',
                                'Ditolak': 'red',
                                'Selesai': 'blue'
                            }[row.status] || 'gray';
                            
                            tbody.innerHTML += `
                                <tr class="border-t border-slate-100 hover:bg-slate-50/50 transition">
                                    <td class="px-6 py-3 font-medium text-indigo-600">${row.nomor_permintaan}</td>
                                    <td class="px-6 py-3 text-slate-600">${new Date(row.tanggal_permintaan).toLocaleDateString('id-ID')}</td>
                                    <td class="px-6 py-3">${row.total_item || 0}</td>
                                    <td class="px-6 py-3">${row.total_jumlah || 0}</td>
                                    <td class="px-6 py-3">
                                        <span class="px-3 py-1 rounded-full text-white text-xs font-semibold bg-${statusColor}-500">
                                            ${row.status}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3 text-center">
                                        <button onclick="openModalDetail(${row.id})" class="text-blue-600 hover:text-blue-700 font-semibold text-sm inline-flex items-center gap-1">
                                            <i class="fas fa-info-circle"></i> Info
                                        </button>
                                    </td>
                                </tr>
                            `;
                        });
                    } else {
                        tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-10 text-center text-slate-500">Tidak ada data permintaan.</td></tr>';
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function openModalTambah() {
            document.getElementById('modalTambah').classList.remove('hidden');
        }

        function closeModalTambah() {
            document.getElementById('modalTambah').classList.add('hidden');
            document.getElementById('formTambah').reset();
            document.getElementById('barangContainer').innerHTML = '';
            addBarangRow();
        }

        function addBarangRow() {
            const container = document.getElementById('barangContainer');
            
            let barangOptions = '<option value="">-- Pilih Barang --</option>';
            barangListData.forEach(barang => {
                barangOptions += `<option value="${barang.id}">${barang.kode_barang} - ${barang.nama_barang}</option>`;
            });
            
            const row = document.createElement('div');
            row.className = 'flex gap-3 items-end';
            row.innerHTML = `
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Barang</label>
                    <select name="barang" class="input-modern w-full" required>
                        ${barangOptions}
                    </select>
                </div>
                <div class="w-24">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Jumlah</label>
                    <input type="number" name="jumlah" class="input-modern w-full" min="1" value="1" required>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-700 font-semibold">
                    <i class="fas fa-trash"></i>
                </button>
            `;
            container.appendChild(row);
        }

        function handleTambahPermintaan(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('action', 'tambah');
            formData.append('catatan', document.querySelector('textarea[name="catatan"]').value);
            
            const barangInputs = document.querySelectorAll('select[name="barang"]');
            const jumlahInputs = document.querySelectorAll('input[name="jumlah"]');
            
            let hasBarang = false;
            barangInputs.forEach((input, index) => {
                if (input.value) {
                    hasBarang = true;
                    formData.append(`barang[${index}]`, input.value);
                    formData.append(`jumlah[${index}]`, jumlahInputs[index].value);
                }
            });
            
            if (!hasBarang) {
                alert('Silakan pilih minimal 1 barang');
                return;
            }
            
            fetch('permintaan_barang.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Permintaan berhasil dibuat: ' + data.nomor);
                        closeModalTambah();
                        loadData();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat membuat permintaan');
                });
        }

        function openModalDetail(id) {
            currentDetailId = id;
            fetch(`get_detail_permintaan.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    const content = document.getElementById('detailContent');
                    const statusColor = {
                        'Menunggu': 'yellow',
                        'Disetujui': 'green',
                        'Ditolak': 'red',
                        'Selesai': 'blue'
                    }[data.permintaan.status] || 'gray';
                    
                    let detailHtml = `
                        <div class="space-y-6">
                            <!-- Info Permintaan -->
                            <div class="bg-slate-50 rounded-lg p-4 border border-slate-200">
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-slate-600 font-semibold">No. Permintaan</p>
                                        <p class="font-bold text-indigo-600 text-lg">${data.permintaan.nomor_permintaan}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-slate-600 font-semibold">Tanggal</p>
                                        <p class="font-bold text-lg">${new Date(data.permintaan.tanggal_permintaan).toLocaleDateString('id-ID')}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Status -->
                            <div class="bg-blue-50 border-l-4 border-blue-600 p-4 rounded">
                                <p class="text-sm text-slate-600 font-semibold mb-2">Status Saat Ini</p>
                                <span class="px-3 py-1 rounded-full text-white text-xs font-semibold bg-${statusColor}-500">
                                    ${data.permintaan.status}
                                </span>
                                ${data.permintaan.catatan_admin ? `
                                    <div class="mt-3 pt-3 border-t border-blue-200">
                                        <p class="text-xs font-semibold text-slate-600 mb-1">Catatan Admin</p>
                                        <p class="text-sm text-slate-800">${data.permintaan.catatan_admin}</p>
                                    </div>
                                ` : ''}
                            </div>

                            <!-- Catatan User -->
                            ${data.permintaan.catatan ? `
                                <div class="bg-amber-50 border-l-4 border-amber-600 p-4 rounded">
                                    <p class="text-sm text-slate-600 font-semibold mb-1">Catatan Anda</p>
                                    <p class="text-slate-800">${data.permintaan.catatan}</p>
                                </div>
                            ` : ''}

                            <!-- Detail Barang -->
                            <div>
                                <h4 class="font-semibold text-slate-800 mb-3 flex items-center gap-2">
                                    <i class="fas fa-box text-blue-600"></i>
                                    Detail Barang yang Diminta
                                </h4>
                                <div class="space-y-2 max-h-64 overflow-y-auto">
                                    ${data.details && data.details.length > 0 ? data.details.map(detail => `
                                        <div class="flex justify-between items-start p-3 bg-slate-50 rounded-lg border border-slate-200">
                                            <div>
                                                <p class="font-semibold text-slate-800">${detail.nama_barang}</p>
                                                <p class="text-xs text-slate-600">${detail.kode_barang}</p>
                                            </div>
                                            <div class="text-right">
                                                <p class="font-bold text-lg text-indigo-600">${detail.jumlah_diminta}</p>
                                                <p class="text-xs text-slate-600">item</p>
                                            </div>
                                        </div>
                                    `).join('') : '<p class="text-slate-600">Tidak ada detail barang</p>'}
                                </div>
                            </div>

                            <!-- Catatan Info -->
                            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                <p class="text-sm text-slate-700">
                                    <i class="fas fa-info-circle text-green-600 mr-2"></i>
                                    Untuk mengubah status permintaan, silakan hubungi admin atau akses menu <strong>Kelola Permintaan</strong>
                                </p>
                            </div>
                        </div>
                    `;
                    content.innerHTML = detailHtml;
                });
            
            document.getElementById('modalDetail').classList.remove('hidden');
        }

        function closeModalDetail() {
            document.getElementById('modalDetail').classList.add('hidden');
        }
    </script>
</body>
</html>