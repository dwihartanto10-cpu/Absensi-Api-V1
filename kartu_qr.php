<?php
require 'config/database.php';

$id_kelas = $_GET['kelas'] ?? '';
$kelas_list = $pdo->query("SELECT * FROM kelas ORDER BY nama_kelas")->fetchAll();

$sql = "SELECT u.*, k.nama_kelas FROM users u 
        LEFT JOIN kelas k ON u.id_kelas = k.id_kelas 
        WHERE u.role IN ('guru', 'siswa')";
$params = [];

if (!empty($id_kelas)) {
    $sql .= " AND u.id_kelas = ?";
    $params[] = $id_kelas;
}
$sql .= " ORDER BY k.nama_kelas, u.nama_lengkap";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Kartu QR Code Massal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; padding: 0; }
            .kartu-item { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-slate-100 p-6">
    <div class="max-w-6xl mx-auto mb-6 bg-white p-5 rounded-xl shadow-sm no-print">
        <div class="flex flex-wrap justify-between items-center gap-4 mb-4">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Generator Kartu QR Code Massal</h1>
                <p class="text-xs text-slate-500">Total ditampilkan: <?= count($users) ?> kartu</p>
            </div>
            <div class="flex gap-2">
                <a href="import_users.php" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                    + Impor Data Excel (CSV)
                </a>
                <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                    Cetak / Simpan PDF
                </button>
                <a href="index.php" class="bg-slate-600 hover:bg-slate-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                    Dashboard
                </a>
            </div>
        </div>

        <form method="GET" class="flex gap-3 items-center">
            <select name="kelas" class="border rounded-lg px-3 py-2 text-sm">
                <option value="">-- Tampilkan Semua Kelas & Guru --</option>
                <?php foreach ($kelas_list as $k): ?>
                    <option value="<?= $k['id_kelas'] ?>" <?= $id_kelas == $k['id_kelas'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($k['nama_kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="bg-slate-800 text-white px-4 py-2 rounded-lg text-sm">Filter Kelas</button>
        </form>
    </div>

    <div class="max-w-6xl mx-auto grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
        <?php foreach ($users as $u): ?>
        <div class="kartu-item bg-white border-2 border-slate-300 rounded-xl p-4 flex flex-col items-center text-center">
            <div class="w-full bg-blue-700 text-white text-[10px] font-bold uppercase py-1 rounded mb-2">
                KARTU ABSENSI DIGITAL
            </div>
            <span class="text-[11px] font-semibold text-blue-600 uppercase">
                <?= htmlspecialchars($u['nama_kelas'] ?? '-') ?>
            </span>
            <h2 class="font-bold text-sm text-slate-800 line-clamp-1 mt-0.5">
                <?= htmlspecialchars($u['nama_lengkap']) ?>
            </h2>
            <p class="text-xs text-slate-500 mb-3"><?= htmlspecialchars($u['kode_unik']) ?></p>
            
            <div id="qr-<?= $u['id_user'] ?>" class="p-1.5 bg-white border rounded"></div>
            
            <script>
                new QRCode(document.getElementById("qr-<?= $u['id_user'] ?>"), {
                    text: "<?= $u['kode_unik'] ?>",
                    width: 120,
                    height: 120,
                    correctLevel: QRCode.CorrectLevel.M
                });
            </script>
        </div>
        <?php endforeach; ?>
    </div>
</body>
</html>