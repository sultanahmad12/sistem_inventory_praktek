<?php
// filepath: c:\laragon\www\sistem_inventory\kelola_permintaan.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'auth_check.php';
require_once 'koneksi.php';

// Cek apakah user adalah admin
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

if (!$is_admin) {
    // Jika bukan admin, arahkan ke halaman user
    header('Location: permintaan_barang.php');
    exit;
}

// Update status permintaan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'update_status') {
        try {
            $id = (int)$_POST['id'];
            $status = $_POST['status'] ?? '';
            $catatan_admin = $_POST['catatan_admin'] ?? '';
            
            // Validasi status
            $valid_status = ['Disetujui', 'Ditolak', 'Selesai'];
            if (!in_array($status, $valid_status)) {
                throw new Exception('Status tidak valid');
            }
            
            $stmt = $conn->prepare("UPDATE permintaan_barang SET status = ?, catatan_admin = ? WHERE id = ?");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            $stmt->bind_param("ssi", $status, $catatan_admin, $id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Status berhasil diupdate']);
            } else {
                throw new Exception("Execute failed: " . $stmt->error);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}

// Load data permintaan
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    
    $status = $_GET['status'] ?? 'semua';
    $search = $_GET['search'] ?? '';
    
    try {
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

$active = 'kelola_permintaan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Permintaan Barang - InvenTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-50 flex h-screen overflow-hidden">
<?php include 'includes/sidebar.php'; ?>
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-8 py-5 flex justify-between items-center sticky top-0 z-10">
            <h2 class="text-xl font-semibold text-slate-800"><i class="fas fa-tasks text-blue-600 mr-2"></i> Kelola Permintaan Barang</h2>
            <?php include 'includes/header_profile.php'; ?>
        </header>

        <div class="p-8 flex-1">
            <div class="max-w-7xl mx-auto space-y-6">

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

                <!-- Statistik -->
                <div class="grid grid-cols-4 gap-4">
                    <div class="card-modern p-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-slate-600 text-sm">Menunggu</p>
                                <p class="text-2xl font-bold text-yellow-600" id="countMenunggu">0</p>
                            </div>
                            <i class="fas fa-hourglass-half text-4xl text-yellow-200"></i>
                        </div>
                    </div>
                    <div class="card-modern p-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-slate-600 text-sm">Disetujui</p>
                                <p class="text-2xl font-bold text-green-600" id="countDisetujui">0</p>
                            </div>
                            <i class="fas fa-check-circle text-4xl text-green-200"></i>
                        </div>
                    </div>
                    <div class="card-modern p-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-slate-600 text-sm">Ditolak</p>
                                <p class="text-2xl font-bold text-red-600" id="countDitolak">0</p>
                            </div>
                            <i class="fas fa-times-circle text-4xl text-red-200"></i>
                        </div>
                    </div>
                    <div class="card-modern p-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-slate-600 text-sm">Selesai</p>
                                <p class="text-2xl font-bold text-blue-600" id="countSelesai">0</p>
                            </div>
                            <i class="fas fa-check-double text-4xl text-blue-200"></i>
                        </div>
                    </div>
                </div>

                <!-- Tabel Permintaan -->
                <div class="card-modern overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-semibold text-slate-800">Daftar Permintaan</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse table-modern">
                            <thead>
                                <tr class="bg-slate-50">
                                    <th class="px-6 py-3 font-medium text-slate-700">No. Permintaan</th>
                                    <th class="px-6 py-3 font-medium text-slate-700">User</th>
                                    <th class="px-6 py-3 font-medium text-slate-700">Tanggal</th>
                                    <th class="px-6 py-3 font-medium text-slate-700">Item</th>
                                    <th class="px-6 py-3 font-medium text-slate-700">Jumlah</th>
                                    <th class="px-6 py-3 font-medium text-slate-700">Status</th>
                                    <th class="px-6 py-3 font-medium text-center text-slate-700">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tableBody" class="text-sm">
                                <tr><td colspan="7" class="px-6 py-10 text-center text-slate-500">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>

        <?php include 'includes/footer.php'; ?>
    </main>

    <!-- Modal Detail & Approval -->
    <div id="modalApproval" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white border-b border-slate-100 px-8 py-5 flex justify-between items-center">
                <h3 class="text-xl font-semibold text-slate-800">Approval Permintaan Barang</h3>
                <button onclick="closeModalApproval()" class="text-slate-500 hover:text-slate-700 text-2xl">&times;</button>
            </div>
            
            <div id="approvalContent" class="p-8">
                <!-- Content akan dimuat via AJAX -->
            </div>
        </div>
    </div>

    <script>
        let currentDetailId = null;
        let allData = [];

        // Load data saat halaman load
        document.addEventListener('DOMContentLoaded', () => {
            loadData();
            
            // Event listeners
            document.getElementById('searchInput').addEventListener('input', () => loadData());
            document.getElementById('statusFilter').addEventListener('change', () => loadData());
        });

        function loadData() {
            const search = document.getElementById('searchInput').value;
            const status = document.getElementById('statusFilter').value;
            
            fetch(`kelola_permintaan.php?ajax=1&search=${encodeURIComponent(search)}&status=${status}`)
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        console.error('Error:', data.message);
                        return;
                    }

                    allData = data.data;
                    const tbody = document.getElementById('tableBody');
                    tbody.innerHTML = '';
                    
                    // Hitung statistik
                    let countMenunggu = 0, countDisetujui = 0, countDitolak = 0, countSelesai = 0;
                    
                    if (allData && allData.length > 0) {
                        allData.forEach(row => {
                            // Hitung status
                            if (row.status === 'Menunggu') countMenunggu++;
                            else if (row.status === 'Disetujui') countDisetujui++;
                            else if (row.status === 'Ditolak') countDitolak++;
                            else if (row.status === 'Selesai') countSelesai++;
                            
                            const statusColor = {
                                'Menunggu': 'yellow',
                                'Disetujui': 'green',
                                'Ditolak': 'red',
                                'Selesai': 'blue'
                            }[row.status] || 'gray';
                            
                            tbody.innerHTML += `
                                <tr class="border-t border-slate-100 hover:bg-slate-50/50 transition">
                                    <td class="px-6 py-3 font-medium text-indigo-600">${row.nomor_permintaan}</td>
                                    <td class="px-6 py-3">${row.username}</td>
                                    <td class="px-6 py-3 text-slate-600">${new Date(row.tanggal_permintaan).toLocaleDateString('id-ID')}</td>
                                    <td class="px-6 py-3">${row.total_item || 0}</td>
                                    <td class="px-6 py-3">${row.total_jumlah || 0}</td>
                                    <td class="px-6 py-3">
                                        <span class="px-3 py-1 rounded-full text-white text-xs font-semibold bg-${statusColor}-500">
                                            ${row.status}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3 text-center">
                                        <button onclick="openModalApproval(${row.id})" class="text-blue-600 hover:text-blue-700 font-semibold text-sm inline-flex items-center gap-1">
                                            <i class="fas fa-edit"></i> Proses
                                        </button>
                                    </td>
                                </tr>
                            `;
                        });
                        
                        // Update statistik
                        document.getElementById('countMenunggu').textContent = countMenunggu;
                        document.getElementById('countDisetujui').textContent = countDisetujui;
                        document.getElementById('countDitolak').textContent = countDitolak;
                        document.getElementById('countSelesai').textContent = countSelesai;
                    } else {
                        tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-10 text-center text-slate-500">Tidak ada data permintaan.</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Fetch Error:', error);
                    alert('Error loading data');
                });
        }

        function openModalApproval(id) {
            currentDetailId = id;
            fetch(`get_detail_permintaan.php?id=${id}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Response error: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    if (!data.permintaan) {
                        alert('Error: Gagal load detail permintaan');
                        return;
                    }

                    const content = document.getElementById('approvalContent');
                    const statusColor = {
                        'Menunggu': 'yellow',
                        'Disetujui': 'green',
                        'Ditolak': 'red',
                        'Selesai': 'blue'
                    }[data.permintaan.status] || 'gray';
                    
                    let approvalHtml = `
                        <div class="space-y-6">
                            <!-- Info Permintaan -->
                            <div class="bg-slate-50 rounded-lg p-4 border border-slate-200">
                                <div class="grid grid-cols-3 gap-4">
                                    <div>
                                        <p class="text-sm text-slate-600 font-semibold">No. Permintaan</p>
                                        <p class="text-lg font-bold text-indigo-600">${data.permintaan.nomor_permintaan}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-slate-600 font-semibold">Tanggal</p>
                                        <p class="text-lg font-bold">${new Date(data.permintaan.tanggal_permintaan).toLocaleDateString('id-ID')}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-slate-600 font-semibold">User</p>
                                        <p class="text-lg font-bold">${data.permintaan.username}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Status Sekarang -->
                            <div class="bg-blue-50 border-l-4 border-blue-600 p-4 rounded">
                                <p class="text-sm text-slate-600 font-semibold mb-2">Status Saat Ini</p>
                                <span class="px-3 py-1 rounded-full text-white text-xs font-semibold bg-${statusColor}-500">
                                    ${data.permintaan.status}
                                </span>
                            </div>

                            <!-- Catatan User -->
                            ${data.permintaan.catatan ? `
                                <div class="bg-amber-50 border-l-4 border-amber-600 p-4 rounded">
                                    <p class="text-sm text-slate-600 font-semibold mb-1">Catatan dari User</p>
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

                            <!-- Catatan Admin -->
                            <div>
                                <label class="block text-slate-700 text-sm font-semibold mb-2">Catatan Admin (Opsional)</label>
                                <textarea id="catatanAdmin" class="input-modern w-full h-20" placeholder="Berikan catatan jika ada..." maxlength="500"></textarea>
                                <p class="text-xs text-slate-500 mt-1">Max 500 karakter</p>
                            </div>

                            <!-- Action Buttons -->
                            <div class="grid grid-cols-3 gap-3 pt-4 border-t border-slate-100">
                                <button onclick="updateApprovalStatus('Ditolak')" class="flex items-center justify-center gap-2 px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-xl transition-all">
                                    <i class="fas fa-times-circle"></i>
                                    Tolak
                                </button>
                                <button onclick="closeModalApproval()" class="flex items-center justify-center gap-2 px-4 py-2.5 bg-slate-300 hover:bg-slate-400 text-slate-800 font-semibold rounded-xl transition-all">
                                    <i class="fas fa-times"></i>
                                    Batal
                                </button>
                                <button onclick="updateApprovalStatus('Disetujui')" class="flex items-center justify-center gap-2 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-xl transition-all">
                                    <i class="fas fa-check-circle"></i>
                                    Setujui
                                </button>
                            </div>
                        </div>
                    `;
                    content.innerHTML = approvalHtml;
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading detail: ' + error.message);
                });
            
            document.getElementById('modalApproval').classList.remove('hidden');
        }

        function closeModalApproval() {
            document.getElementById('modalApproval').classList.add('hidden');
        }

        function updateApprovalStatus(status) {
            const catatanAdmin = document.getElementById('catatanAdmin').value;
            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('id', currentDetailId);
            formData.append('status', status);
            formData.append('catatan_admin', catatanAdmin);
            
            fetch('kelola_permintaan.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const text = status === 'Disetujui' ? 'Disetujui' : 'Ditolak';
                        alert(`Permintaan berhasil ${text.toLowerCase()}`);
                        closeModalApproval();
                        loadData();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat update status');
                });
        }
    </script>
</body>
</html>