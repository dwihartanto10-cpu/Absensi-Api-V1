<?php
require 'config/database.php';
$hari_ini = date('Y-m-d');

// Hitung Statistik Hari Ini
$stmt = $pdo->prepare("SELECT status, COUNT(*) as total FROM absensi WHERE tanggal = ? GROUP BY status");
$stmt->execute([$hari_ini]);
$stats = ['Hadir' => 0, 'Terlambat' => 0, 'Izin' => 0, 'Sakit' => 0];
while ($row = $stmt->fetch()) {
    $stats[$row['status']] = $row['total'];
}

$total_user = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('guru', 'siswa')")->fetchColumn();
$sudah_absen = $stats['Hadir'] + $stats['Terlambat'] + $stats['Izin'] + $stats['Sakit'];
$belum_absen = max(0, $total_user - $sudah_absen);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Absensi QR Code</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 font-sans">
    <nav class="bg-blue-700 text-white p-4 shadow">
        <div class="max-w-6xl mx-auto flex justify-between items-center">
            <h1 class="font-bold text-xl">Sistem Absensi QR Sekolah</h1>
            <div class="space-x-4 text-sm">
                <a href="index.php" class="underline font-semibold">Dashboard</a>
                <a href="scanner.php" class="hover:underline">Scanner Gerbang</a>
                <a href="izin.php" class="hover:underline">Izin / Sakit</a>
                <a href="kartu_qr.php" class="hover:underline">Cetak Kartu QR</a>
                <a href="laporan.php" class="hover:underline">Laporan</a>
                <a href="pengaturan.php" class="hover:underline">Pengaturan Jam</a>
            </div>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto p-6">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-slate-800">Ringkasan Kehadiran Hari Ini</h2>
            <p class="text-slate-500">Tanggal: <?= date('d F Y') ?></p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-emerald-500">
                <p class="text-sm text-slate-500">Hadir Tepat Waktu</p>
                <p class="text-3xl font-bold text-slate-800"><?= $stats['Hadir'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-amber-500">
                <p class="text-sm text-slate-500">Terlambat</p>
                <p class="text-3xl font-bold text-slate-800"><?= $stats['Terlambat'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-sky-500">
                <p class="text-sm text-slate-500">Izin / Sakit</p>
                <p class="text-3xl font-bold text-slate-800"><?= $stats['Izin'] + $stats['Sakit'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-rose-500">
                <p class="text-sm text-slate-500">Belum Absen / Alpa</p>
                <p class="text-3xl font-bold text-slate-800"><?= $belum_absen ?></p>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm">
            <h3 class="font-bold text-lg text-slate-800 mb-4">Akses Cepat Petugas</h3>
            <div class="flex flex-wrap gap-4">
                <a href="scanner.php" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg font-medium">
                    Buka Kamera Scanner Absensi
                </a>
                <a href="kartu_qr.php" class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-3 rounded-lg font-medium">
                    Generate Kartu QR Siswa & Guru
                </a>
            </div>
        </div>
    </main>
</body>
</html>