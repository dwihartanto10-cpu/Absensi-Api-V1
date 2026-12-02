<?php
require 'config/database.php';

$jenis     = $_GET['jenis'] ?? 'harian';
$tanggal   = $_GET['tanggal'] ?? date('Y-m-d');
$minggu    = $_GET['minggu'] ?? date('o-\WW'); // Format YYYY-Www (contoh: 2026-W49)
$bulan     = $_GET['bulan'] ?? date('Y-m');     // Format YYYY-MM (contoh: 2026-11)
$id_kelas  = $_GET['kelas'] ?? '';

$kelas_list = $pdo->query("SELECT * FROM kelas ORDER BY nama_kelas")->fetchAll();

// Tentukan rentang tanggal berdasarkan jenis laporan
if ($jenis === 'mingguan') {
    $dto = new DateTime();
    $parts = explode('-W', $minggu);
    $dto->setISODate((int)$parts[0], (int)$parts[1]);
    $tgl_awal  = $dto->format('Y-m-d'); // Senin
    $dto->modify('+6 days');
    $tgl_akhir = $dto->format('Y-m-d'); // Minggu
    $judul_periode = "Mingguan ($tgl_awal s/d $tgl_akhir)";
    $nama_file = "Laporan_Mingguan_$minggu.xls";
} elseif ($jenis === 'bulanan') {
    $tgl_awal  = $bulan . '-01';
    $tgl_akhir = date('Y-m-t', strtotime($tgl_awal));
    $judul_periode = "Bulanan (" . date('F Y', strtotime($tgl_awal)) . ")";
    $nama_file = "Laporan_Bulanan_$bulan.xls";
} else {
    $tgl_awal  = $tanggal;
    $tgl_akhir = $tanggal;
    $judul_periode = "Harian (" . date('d-m-Y', strtotime($tanggal)) . ")";
    $nama_file = "Laporan_Harian_$tanggal.xls";
}

// Ekspor ke Excel
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=$nama_file");
}

// Query Data
if ($jenis === 'harian') {
    $sql = "SELECT u.kode_unik, u.nama_lengkap, u.role, k.nama_kelas, a.jam_masuk, a.jam_pulang, a.status 
            FROM users u 
            LEFT JOIN kelas k ON u.id_kelas = k.id_kelas
            LEFT JOIN absensi a ON u.id_user = a.id_user AND a.tanggal = :tgl_awal
            WHERE u.role IN ('guru', 'siswa')";
    $params = ['tgl_awal' => $tgl_awal];
} else {
    // Rekapitulasi jumlah status untuk laporan Mingguan & Bulanan
    $sql = "SELECT u.kode_unik, u.nama_lengkap, u.role, k.nama_kelas,
                   SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS total_hadir,
                   SUM(CASE WHEN a.status = 'Terlambat' THEN 1 ELSE 0 END) AS total_terlambat,
                   SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) AS total_izin,
                   SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS total_sakit
            FROM users u 
            LEFT JOIN kelas k ON u.id_kelas = k.id_kelas
            LEFT JOIN absensi a ON u.id_user = a.id_user AND a.tanggal BETWEEN :tgl_awal AND :tgl_akhir
            WHERE u.role IN ('guru', 'siswa')";
    $params = ['tgl_awal' => $tgl_awal, 'tgl_akhir' => $tgl_akhir];
}

if (!empty($id_kelas)) {
    $sql .= " AND u.id_kelas = :id_kelas";
    $params['id_kelas'] = $id_kelas;
}

if ($jenis !== 'harian') {
    $sql .= " GROUP BY u.id_user";
}
$sql .= " ORDER BY k.nama_kelas, u.nama_lengkap";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data_absen = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Absensi <?= htmlspecialchars($judul_periode) ?></title>
    <?php if (!isset($_GET['export'])): ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php endif; ?>
</head>
<body class="bg-slate-100 p-6">
    <?php if (!isset($_GET['export'])): ?>
    <div class="max-w-6xl mx-auto mb-6 bg-white p-5 rounded-xl shadow-sm">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Laporan Rekapitulasi Kehadiran</h1>
                <p class="text-xs text-slate-500">Periode: <?= htmlspecialchars($judul_periode) ?></p>
            </div>
            <a href="index.php" class="text-sm text-blue-600 hover:underline">Kembali ke Dashboard</a>
        </div>

        <form method="GET" class="flex flex-wrap gap-4 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Laporan</label>
                <select name="jenis" id="pilih-jenis" onchange="ubahInputPeriode()" class="border rounded-lg px-3 py-2 text-sm bg-white">
                    <option value="harian" <?= $jenis === 'harian' ? 'selected' : '' ?>>Harian</option>
                    <option value="mingguan" <?= $jenis === 'mingguan' ? 'selected' : '' ?>>Mingguan</option>
                    <option value="bulanan" <?= $jenis === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                </select>
            </div>

            <div id="input-harian" class="<?= $jenis === 'harian' ? '' : 'hidden' ?>">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Tanggal</label>
                <input type="date" name="tanggal" value="<?= htmlspecialchars($tanggal) ?>" class="border rounded-lg px-3 py-2 text-sm">
            </div>

            <div id="input-mingguan" class="<?= $jenis === 'mingguan' ? '' : 'hidden' ?>">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Minggu</label>
                <input type="week" name="minggu" value="<?= htmlspecialchars($minggu) ?>" class="border rounded-lg px-3 py-2 text-sm">
            </div>

            <div id="input-bulanan" class="<?= $jenis === 'bulanan' ? '' : 'hidden' ?>">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Bulan</label>
                <input type="month" name="bulan" value="<?= htmlspecialchars($bulan) ?>" class="border rounded-lg px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Kelas / Unit</label>
                <select name="kelas" class="border rounded-lg px-3 py-2 text-sm bg-white">
                    <option value="">Semua Kelas & Guru</option>
                    <?php foreach ($kelas_list as $k): ?>
                        <option value="<?= $k['id_kelas'] ?>" <?= $id_kelas == $k['id_kelas'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama_kelas']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Tampilkan</button>
            <a href="?jenis=<?= $jenis ?>&tanggal=<?= $tanggal ?>&minggu=<?= $minggu ?>&bulan=<?= $bulan ?>&kelas=<?= $id_kelas ?>&export=excel" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Ekspor Excel</a>
        </form>
    </div>
    <?php endif; ?>

    <div class="max-w-6xl mx-auto bg-white rounded-xl shadow-sm overflow-x-auto">
        <?php if (isset($_GET['export'])): ?>
            <h3>Laporan Kehadiran <?= htmlspecialchars($judul_periode) ?></h3>
        <?php endif; ?>

        <table border="1" class="w-full text-left border-collapse">
            <thead class="bg-slate-800 text-white text-sm">
                <tr>
                    <th class="p-3">NISN / NIP</th>
                    <th class="p-3">Nama Lengkap</th>
                    <th class="p-3">Kelas / Unit</th>
                    <?php if ($jenis === 'harian'): ?>
                        <th class="p-3">Jam Masuk</th>
                        <th class="p-3">Jam Pulang</th>
                        <th class="p-3">Status</th>
                    <?php else: ?>
                        <th class="p-3 text-center">Hadir</th>
                        <th class="p-3 text-center">Terlambat</th>
                        <th class="p-3 text-center">Izin</th>
                        <th class="p-3 text-center">Sakit</th>
                        <th class="p-3 text-center">Total Kehadiran</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 text-sm">
                <?php foreach ($data_absen as $row): ?>
                <tr>
                    <td class="p-3"><?= htmlspecialchars($row['kode_unik']) ?></td>
                    <td class="p-3 font-medium"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                    <td class="p-3"><?= htmlspecialchars($row['nama_kelas'] ?? '-') ?></td>
                    <?php if ($jenis === 'harian'): ?>
                        <td class="p-3"><?= $row['jam_masuk'] ?? '-' ?></td>
                        <td class="p-3"><?= $row['jam_pulang'] ?? '-' ?></td>
                        <td class="p-3 font-semibold"><?= $row['status'] ?? 'Belum Absen / Alpa' ?></td>
                    <?php else: ?>
                        <td class="p-3 text-center font-semibold text-emerald-700"><?= (int)$row['total_hadir'] ?></td>
                        <td class="p-3 text-center font-semibold text-amber-600"><?= (int)$row['total_terlambat'] ?></td>
                        <td class="p-3 text-center text-sky-700"><?= (int)$row['total_izin'] ?></td>
                        <td class="p-3 text-center text-sky-700"><?= (int)$row['total_sakit'] ?></td>
                        <td class="p-3 text-center font-bold bg-slate-50"><?= (int)$row['total_hadir'] + (int)$row['total_terlambat'] ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (!isset($_GET['export'])): ?>
    <script>
        function ubahInputPeriode() {
            const jenis = document.getElementById('pilih-jenis').value;
            document.getElementById('input-harian').classList.toggle('hidden', jenis !== 'harian');
            document.getElementById('input-mingguan').classList.toggle('hidden', jenis !== 'mingguan');
            document.getElementById('input-bulanan').classList.toggle('hidden', jenis !== 'bulanan');
        }
    </script>
    <?php endif; ?>
</body>
</html>