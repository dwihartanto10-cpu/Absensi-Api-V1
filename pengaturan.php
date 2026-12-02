<?php
require 'config/database.php';

$pesan = '';

// Proses Simpan Perubahan Jam Operasional
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jam_masuk  = $_POST['jam_masuk_batas'] ?? '07:00:00';
    $jam_pulang = $_POST['jam_pulang_mulai'] ?? '14:00:00';

    // Tambahkan detik (:00) jika format input browser hanya HH:MM
    if (strlen($jam_masuk) === 5) $jam_masuk .= ':00';
    if (strlen($jam_pulang) === 5) $jam_pulang .= ':00';

    $stmt = $pdo->prepare("UPDATE pengaturan_jam SET jam_masuk_batas = ?, jam_pulang_mulai = ? WHERE id = 1");
    $stmt->execute([$jam_masuk, $jam_pulang]);

    $pesan = "Pengaturan jam berhasil diperbarui! Batas masuk sekarang pukul $jam_masuk dan mulai pulang pukul $jam_pulang.";
}

// Ambil pengaturan jam saat ini
$config = $pdo->query("SELECT * FROM pengaturan_jam WHERE id = 1")->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Jam Absensi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 font-sans">
    <nav class="bg-blue-700 text-white p-4 shadow">
        <div class="max-w-6xl mx-auto flex justify-between items-center">
            <h1 class="font-bold text-xl">Sistem Absensi QR Sekolah</h1>
            <div class="space-x-4 text-sm">
                <a href="index.php" class="hover:underline">Dashboard</a>
                <a href="scanner.php" class="hover:underline">Scanner Gerbang</a>
                <a href="izin.php" class="hover:underline">Izin / Sakit</a>
                <a href="kartu_qr.php" class="hover:underline">Cetak Kartu QR</a>
                <a href="laporan.php" class="hover:underline">Laporan</a>
                <a href="pengaturan.php" class="underline font-semibold">Pengaturan Jam</a>
            </div>
        </div>
    </nav>

    <main class="max-w-lg mx-auto p-6 mt-6">
        <div class="bg-white p-6 rounded-xl shadow-sm">
            <h2 class="text-xl font-bold text-slate-800 mb-1">Pengaturan Jam Masuk & Pulang</h2>
            <p class="text-xs text-slate-500 mb-5">Perubahan jam akan langsung berlaku pada mesin scanner saat itu juga.</p>

            <?php if ($pesan): ?>
                <div class="bg-emerald-100 text-emerald-800 p-3 rounded-lg mb-4 text-sm font-medium"><?= htmlspecialchars($pesan) ?></div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Batas Jam Masuk (Tepat Waktu)</label>
                    <input type="time" step="1" name="jam_masuk_batas" value="<?= htmlspecialchars($config['jam_masuk_batas'] ?? '07:00:00') ?>" required class="w-full border rounded-lg px-3 py-2 text-sm">
                    <p class="text-xs text-slate-400 mt-1">Scan setelah jam ini akan otomatis tercatat sebagai <b>Terlambat</b>.</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Jam Mulai Absen Pulang</label>
                    <input type="time" step="1" name="jam_pulang_mulai" value="<?= htmlspecialchars($config['jam_pulang_mulai'] ?? '14:00:00') ?>" required class="w-full border rounded-lg px-3 py-2 text-sm">
                    <p class="text-xs text-slate-400 mt-1">Siswa/guru baru bisa melakukan scan pulang mulai dari jam ini.</p>
                </div>

                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-lg text-sm font-medium">
                    Simpan Pengaturan Jam
                </button>
            </form>
        </div>
    </main>
</body>
</html>