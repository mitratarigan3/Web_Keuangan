<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Ambil input pencarian dan filter tanggal jika ada
$cari = $_GET['cari'] ?? '';
$dari_tanggal = $_GET['dari_tanggal'] ?? '';
$sampai_tanggal = $_GET['sampai_tanggal'] ?? '';

// Menyusun Query Dinamis dengan Pencarian Kata Kunci & Filter Periode Tanggal
if ($role == 'admin') {
    $sql = "SELECT transaksi.*, users.nama FROM transaksi JOIN users ON transaksi.user_id = users.id WHERE 1=1";
    
    if (!empty($cari)) {
        $sql .= " AND (transaksi.keterangan LIKE '%$cari%' OR users.nama LIKE '%$cari%')";
    }
    if (!empty($dari_tanggal) && !empty($sampai_tanggal)) {
        $sql .= " AND transaksi.tanggal BETWEEN '$dari_tanggal' AND '$sampai_tanggal'";
    }
    $sql .= " ORDER BY transaksi.tanggal DESC";
    $result = $conn->query($sql);
} else {
    $sql = "SELECT * FROM transaksi WHERE user_id = $user_id";
    
    if (!empty($cari)) {
        $sql .= " AND keterangan LIKE '%$cari%'";
    }
    if (!empty($dari_tanggal) && !empty($sampai_tanggal)) {
        $sql .= " AND tanggal BETWEEN '$dari_tanggal' AND '$sampai_tanggal'";
    }
    $sql .= " ORDER BY tanggal DESC";
    $result = $conn->query($sql);
}

$rows_data = [];
while ($row = $result->fetch_assoc()) {
    $rows_data[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Library jsPDF & AutoTable untuk PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
    <!-- Library SheetJS untuk Export Excel (.xlsx) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
</head>
<body class="bg-gray-100 font-sans">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 <?= $role == 'admin' ? 'bg-slate-800' : 'bg-emerald-800'; ?> text-white p-5 flex flex-col">
            <h2 class="text-xl font-bold mb-6"><?= $role == 'admin' ? 'Admin Panel' : 'User Panel'; ?></h2>
            <ul class="flex-1">
                <?php if($role == 'admin'): ?>
                    <li class="mb-3"><a href="admin_dashboard.php" class="hover:text-blue-400">Dashboard</a></li>
                    <li class="mb-3"><a href="kelola_user.php" class="hover:text-blue-400">Kelola User</a></li>
                    <li class="mb-3"><a href="transaksi.php" class="hover:text-blue-400">Kelola Transaksi</a></li>
                    <li class="mb-3"><a href="laporan.php" class="text-blue-400 font-semibold">Laporan Keuangan</a></li>
                    <li class="mb-3"><a href="profil.php" class="hover:text-blue-400">Profil & Pengaturan</a></li>
                <?php else: ?>
                    <li class="mb-3"><a href="user_dashboard.php" class="hover:text-emerald-300">Dashboard</a></li>
                    <li class="mb-3"><a href="transaksi.php" class="hover:text-emerald-300">Pencatatan Transaksi</a></li>
                    <li class="mb-3"><a href="laporan.php" class="text-emerald-300 font-semibold">Laporan Keuangan</a></li>
                    <li class="mb-3"><a href="profil.php" class="hover:text-emerald-300">Profil & Pengaturan</a></li>
                <?php endif; ?>
            </ul>
            <ul>
                <li class="mb-3"><a href="logout.php" class="text-red-300 hover:text-red-200">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8 overflow-y-auto">
            <div class="max-w-4xl mx-auto bg-white p-6 rounded-lg shadow">
                <h1 class="text-xl font-bold mb-6">Laporan Keuangan & Pencarian</h1>

                <!-- Form Filter & Pencarian -->
                <form method="GET" class="flex flex-wrap gap-3 items-end mb-6 bg-slate-50 p-4 rounded border">
                    <div class="w-full md:w-auto flex-1">
                        <label class="block text-xs font-medium mb-1">Cari Keterangan / User</label>
                        <input type="text" name="cari" value="<?= htmlspecialchars($cari); ?>" placeholder="Ketik kata kunci..." class="w-full border p-2 rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Dari Tanggal</label>
                        <input type="date" id="dari_tanggal" name="dari_tanggal" value="<?= $dari_tanggal; ?>" class="border p-2 rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Sampai Tanggal</label>
                        <input type="date" id="sampai_tanggal" name="sampai_tanggal" value="<?= $sampai_tanggal; ?>" class="border p-2 rounded text-sm">
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="bg-slate-700 text-white px-4 py-2 rounded text-sm hover:bg-slate-800 font-semibold">Filter</button>
                        <a href="laporan.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded text-sm hover:bg-gray-400 flex items-center">Reset</a>
                    </div>
                    
                    <div class="w-full flex justify-end gap-2 mt-2 pt-2 border-t">
                        <button type="button" onclick="downloadExcel()" class="bg-green-600 text-white px-4 py-2 rounded text-sm hover:bg-green-700 font-semibold">Export Excel</button>
                        <button type="button" onclick="downloadPDF()" class="bg-emerald-600 text-white px-4 py-2 rounded text-sm hover:bg-emerald-700 font-semibold">Download PDF</button>
                    </div>
                </form>

                <!-- Judul Tabel Laporan -->
                <div class="mb-3">
                    <h3 class="font-bold text-lg">
                        Riwayat Transaksi 
                        <?= !empty($cari) ? "dengan kata kunci \"<strong>" . htmlspecialchars($cari) . "</strong>\"" : ""; ?>
                        <?= (!empty($dari_tanggal) && !empty($sampai_tanggal)) ? "Periode ($dari_tanggal s/d $sampai_tanggal)" : (empty($cari) ? "(Keseluruhan)" : ""); ?>
                    </h3>
                </div>

                <!-- Tabel Laporan -->
                <table id="tabel-laporan" class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b bg-gray-100 text-sm">
                            <th class="p-2">Tanggal</th>
                            <?php if($role == 'admin'): ?><th class="p-2">User</th><?php endif; ?>
                            <th class="p-2">Keterangan</th>
                            <th class="p-2">Jenis</th>
                            <th class="p-2">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php if(count($rows_data) > 0): ?>
                            <?php foreach($rows_data as $row): ?>
                            <tr class="border-b">
                                <td class="p-2"><?= $row['tanggal']; ?></td>
                                <?php if($role == 'admin'): ?><td class="p-2"><?= htmlspecialchars($row['nama']); ?></td><?php endif; ?>
                                <td class="p-2"><?= htmlspecialchars($row['keterangan']); ?></td>
                                <td class="p-2">
                                    <?php if(strtolower($row['jenis']) == 'masuk'): ?>
                                        <span class="text-green-600 font-medium">Pemasukan</span>
                                    <?php else: ?>
                                        <span class="text-red-600 font-medium">Pengeluaran</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-2">Rp <?= number_format($row['jumlah'], 0, ',', '.'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="p-4 text-center text-gray-500">Tidak ada data transaksi yang ditemukan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Script JavaScript untuk Export PDF & Excel -->
    <script>
        function getNamaFileDanJudul() {
            const dari = document.getElementById('dari_tanggal').value;
            const sampai = document.getElementById('sampai_tanggal').value;

            let namaFileBase = "Laporan_Keuangan";
            let judulPeriode = "Laporan Keuangan Keseluruhan";
            const namaBulan = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];

            if (dari && sampai) {
                let d1 = new Date(dari);
                let d2 = new Date(sampai);

                let bulan1 = namaBulan[d1.getMonth()];
                let bulan2 = namaBulan[d2.getMonth()];
                let tahun1 = d1.getFullYear();
                let tahun2 = d2.getFullYear();

                if (dari === sampai || (d1.getMonth() === d2.getMonth() && d1.getFullYear() === d2.getFullYear())) {
                    namaFileBase = `Laporan_Keuangan_${bulan1}_${tahun1}`;
                    judulPeriode = `Laporan Keuangan Bulan ${bulan1} ${tahun1}`;
                } else {
                    namaFileBase = `Laporan_Keuangan_${bulan1}_${tahun1}_s_d_${bulan2}_${tahun2}`;
                    judulPeriode = `Laporan Keuangan Periode ${bulan1} ${tahun1} s/d ${bulan2} ${tahun2}`;
                }
            }
            return { namaFileBase, judulPeriode };
        }

        function downloadPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            const info = getNamaFileDanJudul();

            doc.setFontSize(16);
            doc.text(info.judulPeriode, 14, 20);
            doc.setFontSize(10);
            doc.text("Dicetak pada: " + new Date().toLocaleDateString('id-ID'), 14, 26);

            doc.autoTable({
                html: '#tabel-laporan',
                startY: 32,
                theme: 'grid',
                headStyles: { fillColor: [41, 128, 185] },
                styles: { fontSize: 9 }
            });

            doc.save(info.namaFileBase + ".pdf");
        }

        function downloadExcel() {
            const info = getNamaFileDanJudul();
            const table = document.getElementById("tabel-laporan");
            const wb = XLSX.utils.table_to_book(table, { sheet: "Laporan Keuangan" });
            XLSX.writeFile(wb, info.namaFileBase + ".xlsx");
        }
    </script>
</body>
</html>