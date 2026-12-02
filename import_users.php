<?php
require 'config/database.php';

// Proses Unduh Templat CSV
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="template_impor_absensi.csv"');
    
    $output = fopen('php://output', 'w');
    // Header Kolom
    fputcsv($output, ['NISN_NIP', 'Nama_Lengkap', 'Role', 'Kelas_Unit']);
    // Contoh Data
    fputcsv($output, ['0051234568', 'Siti Aminah', 'siswa', 'X RPL 1']);
    fputcsv($output, ['198602022011012002', 'Dewi Lestari, S.Pd', 'guru', 'Guru & Staf']);
    fclose($output);
    exit;
}

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_csv'])) {
    $file = $_FILES['file_csv']['tmp_name'];
    if (($handle = fopen($file, "r")) !== FALSE) {
        $row = 0;
        $berhasil = 0;
        $default_pass = password_hash('123456', PASSWORD_DEFAULT);

        // Deteksi otomatis pemisah koma (,) atau titik koma (;) bawaan Excel Indonesia
        $firstLine = fgets($handle);
        $delimiter = (strpos($firstLine, ';') !== false) ? ';' : ',';
        rewind($handle);

        while (($data = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
            $row++;
            if ($row == 1) continue; // Lewati baris header Excel

            $kode_unik    = trim($data[0] ?? '');
            $nama_lengkap = trim($data[1] ?? '');
            $role         = strtolower(trim($data[2] ?? 'siswa'));
            $nama_kelas   = trim($data[3] ?? 'Umum');

            if (empty($kode_unik) || empty($nama_lengkap)) continue;

            // Cek atau buat kelas otomatis jika belum ada
            $stmtKelas = $pdo->prepare("SELECT id_kelas FROM kelas WHERE nama_kelas = ?");
            $stmtKelas->execute([$nama_kelas]);
            $kelas = $stmtKelas->fetch();

            if (!$kelas) {
                $insKelas = $pdo->prepare("INSERT INTO kelas (nama_kelas) VALUES (?)");
                $insKelas->execute([$nama_kelas]);
                $id_kelas = $pdo->lastInsertId();
            } else {
                $id_kelas = $kelas['id_kelas'];
            }

            // Simpan atau perbarui data pengguna
            $sql = "INSERT INTO users (kode_unik, nama_lengkap, password, role, id_kelas) 
                    VALUES (?, ?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE nama_lengkap = VALUES(nama_lengkap), id_kelas = VALUES(id_kelas)";
            $stmtUser = $pdo->prepare($sql);
            $stmtUser->execute([$kode_unik, $nama_lengkap, $default_pass, $role, $id_kelas]);
            $berhasil++;
        }
        fclose($handle);
        $pesan = "Berhasil mengimpor $berhasil data pengguna beserta QR Code-nya!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Impor Data Massal</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 p-6">
    <div class="max-w-xl mx-auto bg-white p-6 rounded-xl shadow-sm">
        <div class="flex justify-between items-center mb-4">
            <h1 class="text-xl font-bold text-slate-800">Impor Massal Siswa & Guru</h1>
            <a href="kartu_qr.php" class="text-sm text-blue-600 hover:underline">Lihat Kartu QR</a>
        </div>

        <?php if ($pesan): ?>
            <div class="bg-emerald-100 text-emerald-800 p-3 rounded-lg mb-4 text-sm font-medium"><?= $pesan ?></div>
        <?php endif; ?>

        <div class="bg-slate-50 border border-slate-200 p-4 rounded-lg mb-4 text-xs text-slate-600 space-y-2">
            <div class="flex justify-between items-center">
                <span class="font-bold text-slate-800">Format Kolom File CSV:</span>
                <a href="?download_template=1" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded font-medium inline-flex items-center gap-1">
                    Unduh Format CSV
                </a>
            </div>
            <p>Kolom A: <b>NISN / NIP</b> | Kolom B: <b>Nama Lengkap</b> | Kolom C: <b>Role</b> (siswa/guru) | Kolom D: <b>Kelas / Unit</b></p>
            <p class="text-[11px] text-slate-400">*Mendukung format CSV pemisah koma (,) maupun titik koma (;) dari Excel.</p>
        </div>

        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="file" name="file_csv" accept=".csv" required class="block w-full text-sm border p-2 rounded-lg">
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-lg font-medium">
                Unggah & Generate QR Massal
            </button>
        </form>
    </div>
</body>
</html>