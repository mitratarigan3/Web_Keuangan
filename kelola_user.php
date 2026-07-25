<?php
session_start();
include 'koneksi.php';

// Cek apakah yang akses adalah admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Proses Tambah User Baru
if (isset($_POST['tambah_user'])) {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    $stmt = $conn->prepare("INSERT INTO users (nama, email, username, password, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $nama, $email, $username, $password, $role);
    $stmt->execute();
    header("Location: kelola_user.php");
    exit;
}

// Proses Hapus User
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $conn->query("DELETE FROM users WHERE id = $id");
    header("Location: kelola_user.php");
    exit;
}

// Ambil semua data user
$result = $conn->query("SELECT * FROM users ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Pengguna</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-slate-800 text-white p-5">
            <h2 class="text-xl font-bold mb-6">Admin Panel</h2>
            <ul>
                <li class="mb-3"><a href="admin_dashboard.php" class="hover:text-blue-400">Dashboard</a></li>
                <li class="mb-3"><a href="kelola_user.php" class="text-blue-400 font-semibold">Kelola User</a></li>
                <li class="mb-3"><a href="transaksi.php" class="hover:text-blue-400">Kelola Transaksi</a></li>
                <li class="mb-3"><a href="logout.php" class="text-red-400 hover:text-red-300">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8 overflow-y-auto">
            <h1 class="text-2xl font-bold mb-6">Kelola Pengguna</h1>

            <!-- Form Tambah User -->
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <h3 class="text-lg font-semibold mb-4">Tambah User Baru</h3>
                <form method="POST" class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Nama Lengkap</label>
                        <input type="text" name="nama" required class="w-full border p-2 rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Email</label>
                        <input type="email" name="email" required class="w-full border p-2 rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Username (untuk Login)</label>
                        <input type="text" name="username" required class="w-full border p-2 rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Password</label>
                        <input type="password" name="password" required class="w-full border p-2 rounded">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium mb-1">Role / Hak Akses</label>
                        <select name="role" class="w-full border p-2 rounded">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <button type="submit" name="tambah_user" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Simpan User</button>
                    </div>
                </form>
            </div>

            <!-- Tabel Daftar User -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-4">Daftar Pengguna Sistem</h3>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b bg-gray-50">
                            <th class="p-2">No</th>
                            <th class="p-2">Nama</th>
                            <th class="p-2">Email</th>
                            <th class="p-2">Username</th>
                            <th class="p-2">Role</th>
                            <th class="p-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        while($row = $result->fetch_assoc()): 
                        ?>
                        <tr class="border-b">
                            <td class="p-2"><?= $no++; ?></td>
                            <td class="p-2"><?= $row['nama']; ?></td>
                            <td class="p-2"><?= $row['email']; ?></td>
                            <td class="p-2"><?= $row['username']; ?></td>
                            <td class="p-2">
                                <span class="px-2 py-1 rounded text-xs <?= $row['role'] == 'admin' ? 'bg-purple-100 text-purple-700' : 'bg-green-100 text-green-700'; ?>">
                                    <?= ucfirst($row['role']); ?>
                                </span>
                            </td>
                            <td class="p-2">
                                <a href="kelola_user.php?hapus=<?= $row['id']; ?>" onclick="return confirm('Yakin ingin menghapus user ini?')" class="text-red-600 hover:underline text-sm">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>