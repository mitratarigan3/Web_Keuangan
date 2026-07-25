<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';
$user_id = $_SESSION['user_id'];

// 1. Ambil Ringkasan Saldo, Total Masuk, dan Total Keluar untuk User ini
$query_ringkasan = $conn->query("SELECT 
    SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE 0 END) as total_masuk,
    SUM(CASE WHEN jenis = 'keluar' THEN jumlah ELSE 0 END) as total_keluar
    FROM transaksi WHERE user_id = $user_id");
$data_ringkasan = $query_ringkasan->fetch_assoc();
$total_masuk = $data_ringkasan['total_masuk'] ?? 0;
$total_keluar = $data_ringkasan['total_keluar'] ?? 0;
$saldo_akhir = $total_masuk - $total_keluar;

// 2. Ambil 5 transaksi terakhir khusus user ini
$query_transaksi = $conn->query("SELECT * FROM transaksi WHERE user_id = $user_id ORDER BY tanggal DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard User</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Chart.js untuk Grafik -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100 font-sans">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-emerald-800 text-white p-5 flex flex-col">
            <h2 class="text-xl font-bold mb-6">User Panel</h2>
            <ul class="flex-1">
                <li class="mb-3"><a href="user_dashboard.php" class="text-emerald-300 font-semibold">Dashboard</a></li>
                <li class="mb-3"><a href="transaksi.php" class="hover:text-emerald-300">Pencatatan Transaksi</a></li>
                <li class="mb-3"><a href="laporan.php" class="hover:text-emerald-300">Laporan Keuangan</a></li>
            </ul>
            <ul>
                <li class="mb-3"><a href="logout.php" class="text-red-300 hover:text-red-200">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8 overflow-y-auto">
            <div class="max-w-6xl mx-auto">
                <h1 class="text-2xl font-bold mb-2">Dashboard Keuangan Anda</h1>
                <p class="text-gray-600 mb-6">Kelola dan pantau catatan keuangan pribadi Anda dengan mudah.</p>

                <!-- Cards Ringkasan -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <!-- Card Saldo -->
                    <div class="bg-white p-6 rounded-lg shadow border-l-4 border-emerald-500">
                        <p class="text-sm font-medium text-gray-500">Sisa Saldo Anda</p>
                        <h3 class="text-2xl font-bold text-gray-800 mt-1">Rp <?= number_format($saldo_akhir, 0, ',', '.'); ?></h3>
                    </div>
                    <!-- Card Pemasukan -->
                    <div class="bg-white p-6 rounded-lg shadow border-l-4 border-green-500">
                        <p class="text-sm font-medium text-gray-500">Total Pemasukan</p>
                        <h3 class="text-2xl font-bold text-green-600 mt-1">Rp <?= number_format($total_masuk, 0, ',', '.'); ?></h3>
                    </div>
                    <!-- Card Pengeluaran -->
                    <div class="bg-white p-6 rounded-lg shadow border-l-4 border-red-500">
                        <p class="text-sm font-medium text-gray-500">Total Pengeluaran</p>
                        <h3 class="text-2xl font-bold text-red-600 mt-1">Rp <?= number_format($total_keluar, 0, ',', '.'); ?></h3>
                    </div>
                </div>

                <!-- Bagian Grafik & Transaksi Terakhir -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Grafik Statistik (1 Kolom) -->
                    <div class="bg-white rounded-lg shadow p-6 lg:col-span-1">
                        <h3 class="text-lg font-semibold mb-4 text-gray-800">Grafik Keuangan</h3>
                        <div class="relative h-64">
                            <canvas id="grafikUser"></canvas>
                        </div>
                    </div>

                    <!-- Tabel Transaksi Terbaru (2 Kolom) -->
                    <div class="bg-white rounded-lg shadow p-6 lg:col-span-2">
                        <h3 class="text-lg font-semibold mb-4 text-gray-800">Transaksi Terakhir</h3>
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b text-sm text-gray-600">
                                    <th class="py-2">Tanggal</th>
                                    <th class="py-2">Keterangan</th>
                                    <th class="py-2">Jenis</th>
                                    <th class="py-2">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="text-sm">
                                <?php if($query_transaksi->num_rows > 0): ?>
                                    <?php while($row = $query_transaksi->fetch_assoc()): ?>
                                    <tr class="border-b">
                                        <td class="py-2"><?= $row['tanggal']; ?></td>
                                        <td class="py-2"><?= $row['keterangan']; ?></td>
                                        <td class="py-2">
                                            <span class="px-2 py-1 rounded text-xs <?= strtolower($row['jenis']) == 'masuk' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                                <?= ucfirst($row['jenis']); ?>
                                            </span>
                                        </td>
                                        <td class="py-2">Rp <?= number_format($row['jumlah'], 0, ',', '.'); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="py-4 text-center text-gray-500">Belum ada data transaksi.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Script Chart.js untuk User -->
    <script>
        const ctx = document.getElementById('grafikUser').getContext('2d');
        const grafikUser = new Chart(ctx, {
            type: 'doughnut', // Menggunakan doughnut chart agar terlihat rapi dan elegan untuk personal
            data: {
                labels: ['Pemasukan', 'Pengeluaran'],
                datasets: [{
                    data: [<?= $total_masuk; ?>, <?= $total_keluar; ?>],
                    backgroundColor: [
                        'rgba(34, 197, 94, 0.8)', 
                        'rgba(239, 68, 68, 0.8)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
    </script>
</body>
</html>