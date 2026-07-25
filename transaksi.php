<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$edit_mode = false;
$edit_id = '';
$edit_tanggal = '';
$edit_jenis = '';
$edit_jumlah = '';
$edit_keterangan = '';

// Proses Hapus Transaksi
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    if ($role == 'admin') {
        $stmt = $conn->prepare("DELETE FROM transaksi WHERE id = ?");
        $stmt->bind_param("i", $id_hapus);
    } else {
        $stmt = $conn->prepare("DELETE FROM transaksi WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id_hapus, $user_id);
    }
    $stmt->execute();
    header("Location: transaksi.php");
    exit;
}

// Proses Tambah atau Update Transaksi
if (isset($_POST['tambah']) || isset($_POST['update'])) {
    $tanggal = $_POST['tanggal'];
    $jenis = $_POST['jenis']; 
    $jumlah = $_POST['jumlah'];
    $keterangan = $_POST['keterangan'];

    if (isset($_POST['update'])) {
        $id = $_POST['id'];
        if ($role == 'admin') {
            $stmt = $conn->prepare("UPDATE transaksi SET tanggal = ?, jenis = ?, jumlah = ?, keterangan = ? WHERE id = ?");
            $stmt->bind_param("ssdsi", $tanggal, $jenis, $jumlah, $keterangan, $id);
        } else {
            $stmt = $conn->prepare("UPDATE transaksi SET tanggal = ?, jenis = ?, jumlah = ?, keterangan = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ssdsii", $tanggal, $jenis, $jumlah, $keterangan, $id, $user_id);
        }
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("INSERT INTO transaksi (user_id, tanggal, jenis, jumlah, keterangan) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issds", $user_id, $tanggal, $jenis, $jumlah, $keterangan);
        $stmt->execute();
    }
    header("Location: transaksi.php");
    exit;
}

// Jika tombol Edit diklik
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    if ($role == 'admin') {
        $stmt = $conn->prepare("SELECT * FROM transaksi WHERE id = ?");
        $stmt->bind_param("i", $edit_id);
    } else {
        $stmt = $conn->prepare("SELECT * FROM transaksi WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $edit_id, $user_id);
    }
    $stmt->execute();
    $result_edit = $stmt->get_result();
    if ($result_edit->num_rows > 0) {
        $row_edit = $result_edit->fetch_assoc();
        $edit_mode = true;
        $edit_tanggal = $row_edit['tanggal'];
        $edit_jenis = $row_edit['jenis'];
        $edit_jumlah = $row_edit['jumlah'];
        $edit_keterangan = $row_edit['keterangan'];
    }
}

// Hitung total saldo keseluruhan
if ($role == 'admin') {
    $result = $conn->query("SELECT transaksi.*, users.nama FROM transaksi JOIN users ON transaksi.user_id = users.id ORDER BY tanggal DESC");
} else {
    $result = $conn->query("SELECT * FROM transaksi WHERE user_id = $user_id ORDER BY tanggal DESC");
}

$total_pemasukan = 0;
$total_pengeluaran = 0;
$rows_data = [];

while ($row = $result->fetch_assoc()) {
    $rows_data[] = $row;
    $j = trim($row['jenis']);
    if ($j == 'masuk') {
        $total_pemasukan += $row['jumlah'];
    } elseif ($j == 'keluar') {
        $total_pengeluaran += $row['jumlah'];
    }
}
$sisa_saldo = $total_pemasukan - $total_pengeluaran;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pencatatan Transaksi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-slate-800 text-white p-5">
            <h2 class="text-xl font-bold mb-6"><?= $role == 'admin' ? 'Admin Panel' : 'User Panel'; ?></h2>
            <ul>
                <?php if($role == 'admin'): ?>
                    <li class="mb-3"><a href="admin_dashboard.php" class="hover:text-blue-400">Dashboard</a></li>
                    <li class="mb-3"><a href="kelola_user.php" class="hover:text-blue-400">Kelola User</a></li>
                    <li class="mb-3"><a href="transaksi.php" class="text-blue-400 font-semibold">Kelola Transaksi</a></li>
                    <li class="mb-3"><a href="laporan.php" class="hover:text-blue-400">Laporan Keuangan</a></li>
                <?php else: ?>
                    <li class="mb-3"><a href="user_dashboard.php" class="hover:text-emerald-300">Dashboard</a></li>
                    <li class="mb-3"><a href="transaksi.php" class="text-emerald-300 font-semibold">Pencatatan Transaksi</a></li>
                    <li class="mb-3"><a href="laporan.php" class="hover:text-emerald-300">Laporan Keuangan</a></li>
                <?php endif; ?>
                <li class="mb-3"><a href="logout.php" class="text-red-400 hover:text-red-300">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8 overflow-y-auto">
            <div class="max-w-4xl mx-auto bg-white p-6 rounded-lg shadow">
                <h1 class="text-xl font-bold mb-6"><?= $edit_mode ? 'Edit Transaksi' : 'Pencatatan Transaksi'; ?></h1>

                <!-- Kartu Ringkasan -->
                <div class="grid grid-cols-3 gap-4 mb-8">
                    <div class="bg-green-50 border border-green-200 p-4 rounded-lg shadow-sm">
                        <p class="text-sm text-green-600 font-medium">Total Pemasukan</p>
                        <p class="text-lg font-bold text-green-700">Rp <?= number_format($total_pemasukan, 0, ',', '.'); ?></p>
                    </div>
                    <div class="bg-red-50 border border-red-200 p-4 rounded-lg shadow-sm">
                        <p class="text-sm text-red-600 font-medium">Total Pengeluaran</p>
                        <p class="text-lg font-bold text-red-700">Rp <?= number_format($total_pengeluaran, 0, ',', '.'); ?></p>
                    </div>
                    <div class="bg-blue-50 border border-blue-200 p-4 rounded-lg shadow-sm">
                        <p class="text-sm text-blue-600 font-medium">Sisa Saldo</p>
                        <p class="text-lg font-bold text-blue-700">Rp <?= number_format($sisa_saldo, 0, ',', '.'); ?></p>
                    </div>
                </div>

                <!-- Form Tambah / Edit Transaksi -->
                <form method="POST" class="grid grid-cols-2 gap-4 mb-8 bg-gray-50 p-4 rounded border">
                    <?php if($edit_mode): ?>
                        <input type="hidden" name="id" value="<?= $edit_id; ?>">
                    <?php endif; ?>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Tanggal</label>
                        <input type="date" name="tanggal" value="<?= $edit_tanggal; ?>" required class="w-full border p-2 rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Jenis Transaksi</label>
                        <select name="jenis" class="w-full border p-2 rounded" required>
                            <option value="masuk" <?= ($edit_jenis == 'masuk') ? 'selected' : ''; ?>>Pemasukan</option>
                            <option value="keluar" <?= ($edit_jenis == 'keluar') ? 'selected' : ''; ?>>Pengeluaran</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Jumlah (Rp)</label>
                        <input type="number" name="jumlah" value="<?= $edit_jumlah; ?>" required class="w-full border p-2 rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Keterangan</label>
                        <input type="text" name="keterangan" value="<?= $edit_keterangan; ?>" required class="w-full border p-2 rounded">
                    </div>
                    <div class="col-span-2 flex gap-2">
                        <?php if($edit_mode): ?>
                            <button type="submit" name="update" class="bg-amber-500 text-white px-4 py-2 rounded hover:bg-amber-600 font-semibold">Update Transaksi</button>
                            <a href="transaksi.php" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600 text-center">Batal</a>
                        <?php else: ?>
                            <button type="submit" name="tambah" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 font-semibold">Simpan Transaksi</button>
                        <?php endif; ?>
                    </div>
                </form>

                <!-- Tabel Riwayat Transaksi Singkat -->
                <h3 class="font-bold mb-3">Daftar Transaksi Terbaru</h3>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b bg-gray-100">
                            <th class="p-2">Tanggal</th>
                            <?php if($role == 'admin'): ?><th class="p-2">User</th><?php endif; ?>
                            <th class="p-2">Keterangan</th>
                            <th class="p-2">Jenis</th>
                            <th class="p-2">Jumlah</th>
                            <th class="p-2 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 0; foreach($rows_data as $row): if(++$no > 5) break; // Tampilkan 5 transaksi terakhir saja agar rapi ?>
                        <tr class="border-b">
                            <td class="p-2"><?= $row['tanggal']; ?></td>
                            <?php if($role == 'admin'): ?><td class="p-2"><?= $row['nama']; ?></td><?php endif; ?>
                            <td class="p-2"><?= $row['keterangan']; ?></td>
                            <td class="p-2">
                                <?php if($row['jenis'] == 'masuk'): ?>
                                    <span class="px-2 py-1 rounded text-xs bg-green-100 text-green-700">Pemasukan</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 rounded text-xs bg-red-100 text-red-700">Pengeluaran</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-2">Rp <?= number_format($row['jumlah'], 0, ',', '.'); ?></td>
                            <td class="p-2 text-center flex justify-center gap-1">
                                <a href="transaksi.php?edit=<?= $row['id']; ?>" class="bg-amber-500 text-white px-3 py-1 rounded text-xs hover:bg-amber-600 font-semibold">Edit</a>
                                <a href="transaksi.php?hapus=<?= $row['id']; ?>" onclick="return confirm('Yakin ingin menghapus data ini?');" class="bg-red-500 text-white px-3 py-1 rounded text-xs hover:bg-red-600 font-semibold">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>