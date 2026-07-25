<?php
session_start();
include 'koneksi.php';

// Cek apakah sudah login dan rolenya adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// 1. Hitung Total User
$query_user = $conn->query("SELECT COUNT(*) as total_user FROM users WHERE role = 'user'");
$data_user = $query_user->fetch_assoc();
$total_user = $data_user['total_user'];

// 2. Hitung Total Pemasukan & Pengeluaran Global
$query_transaksi = $conn->query("SELECT 
    SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE 0 END) as total_masuk,
    SUM(CASE WHEN jenis = 'keluar' THEN jumlah ELSE 0 END) as total_keluar
    FROM transaksi");
$data_transaksi = $query_transaksi->fetch_assoc();
$total_masuk = $data_transaksi['total_masuk'] ?? 0;
$total_keluar = $data_transaksi['total_keluar'] ?? 0;

// 3. Ambil Data untuk Grafik (Contoh: Total per Bulan atau 5 Transaksi Terakhir, di sini kita ambil ringkasan per jenis untuk Chart)
// Atau kita siapkan data untuk Chart.js (Pemasukan vs Pengeluaran)
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - Web Keuangan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Chart.js untuk Grafik Statistik -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100 font-sans">
    <div class="flex h-screen">
        <!-- Sidebar Admin -->
        <div class="w-64 bg-slate-800 text-white p-5 flex flex-col">
            <h2 class="text-xl font-bold mb-6">Admin Panel</h2>
            <ul class="flex-1">
                <li class="mb-3"><a href="admin_dashboard.php" class="text-blue-400 font-semibold">Dashboard</a></li>
                <li class="mb-3"><a href="kelola_user.php" class="hover:text-blue-400">Kelola User</a></li>
                <li class="mb-3"><a href="transaksi.php" class="hover:text-blue-400">Kelola Transaksi</a></li>
                <li class="mb-3"><a href="laporan.php" class="hover:text-blue-400">Laporan Keuangan</a></li>
            </ul>
            <ul>
                <li class="mb-3"><a href="logout.php" class="text-red-400 hover:text-red-300">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content Admin -->
        <div class="flex-1 p-8 overflow-y-auto">
            <div class="max-w-6xl mx-auto">
                <h1 class="text-2xl font-bold mb-2">Dashboard Admin</h1>
                <p class="text-gray-600 mb-6">Ringkasan statistik keseluruhan sistem keuangan dan aktivitas pengguna.</p>

                <!-- Cards Statistik -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <!-- Card Total User -->
                    <div class="bg-white p-6 rounded-lg shadow border-l-4 border-blue-500">
                        <p class="text-sm font-medium text-gray-500">Total Pengguna Aktif</p>
                        <h3 class="text-2xl font-bold text-gray-800 mt-1"><?= $total_user; ?> User</h3>
                    </div>
                    <!-- Card Total Pemasukan -->
                    <div class="bg-white p-6 rounded-lg shadow border-l-4 border-green-500">
                        <p class="text-sm font-medium text-gray-500">Total Pemasukan Global</p>
                        <h3 class="text-2xl font-bold text-green-600 mt-1">Rp <?= number_format($total_masuk, 0, ',', '.'); ?></h3>
                    </div>
                    <!-- Card Total Pengeluaran -->
                    <div class="bg-white p-6 rounded-lg shadow border-l-4 border-red-500">
                        <p class="text-sm font-medium text-gray-500">Total Pengeluaran Global</p>
                        <h3 class="text-2xl font-bold text-red-600 mt-1">Rp <?= number_format($total_keluar, 0, ',', '.'); ?></h3>
                    </div>
                </div>

                <!-- Bagian Grafik Statistik -->
                <div class="bg-white p-6 rounded-lg shadow max-w-xl">
                    <h3 class="text-lg font-bold mb-4 text-gray-800">Statistik Perbandingan Keuangan</h3>
                    <div class="relative h-64">
                        <canvas id="grafikKeuangan"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Script Chart.js -->
    <script>
        const ctx = document.getElementById('grafikKeuangan').getContext('2d');
        const grafikKeuangan = new Chart(ctx, {
            type: 'bar', // Bisa diganti 'doughnut', 'pie', atau 'line'
            data: {
                labels: ['Pemasukan', 'Pengeluaran'],
                datasets: [{
                    label: 'Jumlah dalam Rupiah',
                    data: [<?= $total_masuk; ?>, <?= $total_keluar; ?>],
                    backgroundColor: [
                        'rgba(34, 197, 94, 0.7)', // Hijau untuk pemasukan
                        'rgba(239, 68, 68, 0.7)'   // Merah untuk pengeluaran
                    ],
                    borderColor: [
                        'rgb(34, 197, 94)',
                        'rgb(239, 68, 68)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>