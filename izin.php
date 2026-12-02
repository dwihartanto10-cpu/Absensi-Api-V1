<?php
require 'config/database.php';

$pesan = '';

// Proses Simpan Data Izin / Sakit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user    = $_POST['id_user'] ?? '';
    $tanggal    = $_POST['tanggal'] ?? date('Y-m-d');
    $status     = $_POST['status'] ?? 'Izin';
    $keterangan = trim($_POST['keterangan'] ?? '');
    $waktu_now  = date('Y-m-d H:i:s');

    if (!empty($id_user)) {
        // Cek apakah user sudah memiliki catatan absensi di tanggal tersebut
        $cek = $pdo->prepare("SELECT id_absen FROM absensi WHERE id_user = ? AND tanggal = ?");
        $cek->execute([$id_user, $tanggal]);
        $existing = $cek->fetch();

        if ($existing) {
            $stmt = $pdo->prepare("UPDATE absensi SET status = ?, keterangan = ?, waktu_scan_terakhir = ? WHERE id_absen = ?");
            $stmt->execute([$status, $keterangan, $waktu_now, $existing['id_absen']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO absensi (id_user, tanggal, status, keterangan, waktu_scan_terakhir) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id_user, $tanggal, $status, $keterangan, $waktu_now]);
        }
        $pesan = "Status $status berhasil dicatat!";
    }
}

// Ambil daftar siswa dan guru untuk pilihan dropdown
$users = $pdo->query("SELECT u.id_user, u.kode_unik, u.nama_lengkap, k.nama_kelas 
                      FROM users u 
                      LEFT JOIN kelas k ON u.id_kelas = k.id_kelas 
                      WHERE u.role IN ('guru', 'siswa') 
                      ORDER BY k.nama_kelas, u.nama_lengkap")->fetchAll();

// Ambil daftar riwayat Izin/Sakit hari ini
$hari_ini = date('Y-m-d');
$riwayat = $pdo->prepare("SELECT a.*, u.nama_lengkap, u.kode_unik, k.nama_kelas 
                          FROM absensi a 
                          JOIN users u ON a.id_user = u.id_user 
                          LEFT JOIN kelas k ON u.id_kelas = k.id_kelas 
                          WHERE a.tanggal = ? AND a.status IN ('Izin', 'Sakit') 
                          ORDER BY a.id_absen DESC");
$riwayat->execute([$hari_ini]);
$daftar_izin = $riwayat->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Izin & Sakit</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 font-sans">
    <nav class="bg-blue-700 text-white p-4 shadow">
        <div class="max-w-6xl mx-auto flex justify-between items-center">
            <h1 class="font-bold text-xl">Sistem Absensi QR Sekolah</h1>
            <div class="space-x-4 text-sm">
                <a href="index.php" class="hover:underline">Dashboard</a>
                <a href="scanner.php" class="hover:underline">Scanner Gerbang</a>
                <a href="izin.php" class="underline font-semibold">Izin / Sakit</a>
                <a href="kartu_qr.php" class="hover:underline">Cetak Kartu QR</a>
                <a href="laporan.php" class="hover:underline">Laporan</a>
            </div>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto p-6 grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Form Pengajuan / Input Izin & Sakit -->
        <div class="bg-white p-6 rounded-xl shadow-sm">
            <h2 class="text-lg font-bold text-slate-800 mb-4">Catat Izin / Sakit</h2>
            
            <?php if ($pesan): ?>
                <div class="bg-emerald-100 text-emerald-800 p-3 rounded-lg mb-4 text-sm font-medium"><?= $pesan ?></div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Siswa / Guru</label>
                    <select name="id_user" required class="w-full border rounded-lg px-3 py-2 text-sm bg-white">
                        <option value="">-- Pilih Nama --</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id_user'] ?>">
                                <?= htmlspecialchars($u['nama_lengkap']) ?> (<?= htmlspecialchars($u['nama_kelas'] ?? '-') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal</label>
                    <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Status Ketidakhadiran</label>
                    <select name="status" class="w-full border rounded-lg px-3 py-2 text-sm bg-white">
                        <option value="Izin">Izin</option>
                        <option value="Sakit">Sakit</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Keterangan / Alasan</label>
                    <textarea name="keterangan" rows="3" placeholder="Contoh: Surat dokter terlampir / Acara keluarga" required class="w-full border rounded-lg px-3 py-2 text-sm"></textarea>
                </div>

                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-lg text-sm font-medium">
                    Simpan Status
                </button>
            </form>
        </div>

        <!-- Tabel Daftar Izin & Sakit Hari Ini -->
        <div class="md:col-span-2 bg-white p-6 rounded-xl shadow-sm">
            <h2 class="text-lg font-bold text-slate-800 mb-4">Daftar Izin & Sakit Hari Ini (<?= date('d M Y') ?>)</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-800 text-white">
                        <tr>
                            <th class="p-3">Nama</th>
                            <th class="p-3">Kelas / Unit</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php if (empty($daftar_izin)): ?>
                            <tr>
                                <td colspan="4" class="p-4 text-center text-slate-400">Belum ada data izin atau sakit hari ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar_izin as $row): ?>
                            <tr>
                                <td class="p-3 font-medium"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                <td class="p-3"><?= htmlspecialchars($row['nama_kelas'] ?? '-') ?></td>
                                <td class="p-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= $row['status'] === 'Sakit' ? 'bg-amber-100 text-amber-700' : 'bg-sky-100 text-sky-700' ?>">
                                        <?= $row['status'] ?>
                                    </span>
                                </td>
                                <td class="p-3 text-slate-600"><?= htmlspecialchars($row['keterangan']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>