<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$pesan = '';
$tipe_pesan = '';

// Proses Update Profil / Password
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = trim($_POST['nama']);
    
    if (isset($_POST['update_profil'])) {
        $stmt = $conn->prepare("UPDATE users SET nama = ? WHERE id = ?");
        $stmt->bind_param("si", $nama, $user_id);
        if ($stmt->execute()) {
            $_SESSION['nama'] = $nama; // Update session nama jika ada
            $pesan = "Profil berhasil diperbarui!";
            $tipe_pesan = "success";
        } else {
            $pesan = "Gagal memperbarui profil.";
            $tipe_pesan = "error";
        }
    }

    if (isset($_POST['update_password'])) {
        $password_lama = $_POST['password_lama'];
        $password_baru = $_POST['password_baru'];
        
        // Ambil password lama dari database
        $q = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $q->bind_param("i", $user_id);
        $q->execute();
        $res = $q->get_result()->fetch_assoc();

        if (password_verify($password_lama, $res['password'])) {
            $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $password_hash, $user_id);
            if ($stmt->execute()) {
                $pesan = "Password berhasil diubah!";
                $tipe_pesan = "success";
            } else {
                $pesan = "Gagal mengubah password.";
                $tipe_pesan = "error";
            }
        } else {
            $pesan = "Password lama yang Anda masukkan salah!";
            $tipe_pesan = "error";
        }
    }
}

// Ambil data terbaru user
$user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengaturan Profil</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 <?= $role == 'admin' ? 'bg-slate-800' : 'bg-emerald-800'; ?> text-white p-5 flex flex-col">
            <h2 class="text-xl font-bold mb-6"><?= $role == 'admin' ? 'Admin Panel' : 'User Panel'; ?></h2>
            <ul class="flex-1">
                <li class="mb-3"><a href="<?= $role == 'admin' ? 'admin_dashboard.php' : 'user_dashboard.php'; ?>" class="hover:underline">Dashboard</a></li>
                <li class="mb-3"><a href="transaksi.php" class="hover:underline">Pencatatan Transaksi</a></li>
                <li class="mb-3"><a href="laporan.php" class="hover:underline">Laporan Keuangan</a></li>
                <li class="mb-3"><a href="profil.php" class="font-semibold underline">Profil & Pengaturan</a></li>
            </ul>
            <ul>
                <li class="mb-3"><a href="logout.php" class="text-red-300 hover:text-red-200">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8 overflow-y-auto">
            <div class="max-w-xl mx-auto bg-white p-6 rounded-lg shadow">
                <h1 class="text-xl font-bold mb-4">Pengaturan Profil & Keamanan</h1>

                <?php if($pesan): ?>
                    <div class="p-3 mb-4 rounded text-sm <?= $tipe_pesan == 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                        <?= $pesan; ?>
                    </div>
                <?php endif; ?>

                <!-- Form Ganti Nama -->
                <form method="POST" class="mb-8 border-b pb-6">
                    <h3 class="font-semibold text-lg mb-3">Informasi Akun</h3>
                    <div class="mb-4">
                        <label class="block text-xs font-medium mb-1">Username (Tidak dapat diubah)</label>
                        <input type="text" value="<?= $user_data['username']; ?>" disabled class="w-full border p-2 rounded bg-gray-100 text-sm text-gray-500">
                    </div>
                    <div class="mb-4">
                        <label class="block text-xs font-medium mb-1">Nama Lengkap</label>
                        <input type="text" name="nama" value="<?= $user_data['nama']; ?>" required class="w-full border p-2 rounded text-sm">
                    </div>
                    <button type="submit" name="update_profil" class="bg-blue-600 text-white px-4 py-2 rounded text-sm font-semibold hover:bg-blue-700">Simpan Perubahan</button>
                </form>

                <!-- Form Ganti Password -->
                <form method="POST">
                    <h3 class="font-semibold text-lg mb-3">Ubah Password</h3>
                    <div class="mb-4">
                        <label class="block text-xs font-medium mb-1">Password Lama</label>
                        <input type="password" name="password_lama" required class="w-full border p-2 rounded text-sm">
                    </div>
                    <div class="mb-4">
                        <label class="block text-xs font-medium mb-1">Password Baru</label>
                        <input type="password" name="password_baru" required class="w-full border p-2 rounded text-sm">
                    </div>
                    <button type="submit" name="update_password" class="bg-emerald-600 text-white px-4 py-2 rounded text-sm font-semibold hover:bg-emerald-700">Ganti Password</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>