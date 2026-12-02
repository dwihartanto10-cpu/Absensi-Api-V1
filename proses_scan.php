<?php
header('Content-Type: application/json');
require '../config/database.php';

$input = json_decode(file_get_contents('php://input'), true);
$kode_unik = trim($input['kode_unik'] ?? '');

if (empty($kode_unik)) {
    echo json_encode(['status' => 'error', 'message' => 'QR Code tidak valid.']);
    exit;
}

// 1. Cari data pengguna berdasarkan NISN / NIP
$stmt = $pdo->prepare("SELECT * FROM users WHERE kode_unik = ?");
$stmt->execute([$kode_unik]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'Data Siswa/Guru tidak terdaftar!']);
    exit;
}

// 2. Ambil pengaturan jam sekolah
$jam_config = $pdo->query("SELECT * FROM pengaturan_jam WHERE id = 1")->fetch();
$batas_masuk = $jam_config['jam_masuk_batas'];     // 07:00:00
$mulai_pulang = $jam_config['jam_pulang_mulai'];   // 14:00:00

$tanggal_sekarang = date('Y-m-d');
$jam_sekarang = date('H:i:s');
$waktu_sekarang = date('Y-m-d H:i:s');

// 3. Cek apakah sudah ada record absensi hari ini
$cek = $pdo->prepare("SELECT * FROM absensi WHERE id_user = ? AND tanggal = ?");
$cek->execute([$user['id_user'], $tanggal_sekarang]);
$absen = $cek->fetch();

if (!$absen) {
    // ABSEN MASUK
    $status_hadir = ($jam_sekarang <= $batas_masuk) ? 'Hadir' : 'Terlambat';
    
    $insert = $pdo->prepare("INSERT INTO absensi (id_user, tanggal, jam_masuk, status, waktu_scan_terakhir) VALUES (?, ?, ?, ?, ?)");
    $insert->execute([$user['id_user'], $tanggal_sekarang, $jam_sekarang, $status_hadir, $waktu_sekarang]);

    echo json_encode([
        'status' => 'success',
        'nama' => $user['nama_lengkap'],
        'kode_unik' => $user['kode_unik'],
        'foto' => $user['foto'],
        'keterangan_status' => 'MASUK - ' . $status_hadir,
        'message' => "Tercatat masuk pukul $jam_sekarang ($status_hadir)"
    ]);
} else {
    // PENCEGAHAN SCAN GANDA (Minimal jeda 5 menit / 300 detik)
    $selisih_detik = strtotime($waktu_sekarang) - strtotime($absen['waktu_scan_terakhir']);
    if ($selisih_detik < 300) {
        echo json_encode([
            'status' => 'error',
            'nama' => $user['nama_lengkap'],
            'kode_unik' => $user['kode_unik'],
            'foto' => $user['foto'],
            'message' => 'Anda baru saja melakukan scan. Tunggu 5 menit.'
        ]);
        exit;
    }

    // ABSEN PULANG
    if ($jam_sekarang < $mulai_pulang) {
        echo json_encode([
            'status' => 'error',
            'nama' => $user['nama_lengkap'],
            'kode_unik' => $user['kode_unik'],
            'foto' => $user['foto'],
            'message' => "Belum waktunya pulang (Mulai pukul $mulai_pulang)."
        ]);
        exit;
    }

    if (!empty($absen['jam_pulang'])) {
        echo json_encode([
            'status' => 'error',
            'nama' => $user['nama_lengkap'],
            'kode_unik' => $user['kode_unik'],
            'foto' => $user['foto'],
            'message' => "Anda sudah tercatat pulang pada pukul {$absen['jam_pulang']}."
        ]);
        exit;
    }

    $update = $pdo->prepare("UPDATE absensi SET jam_pulang = ?, waktu_scan_terakhir = ? WHERE id_absen = ?");
    $update->execute([$jam_sekarang, $waktu_sekarang, $absen['id_absen']]);

    echo json_encode([
        'status' => 'success',
        'nama' => $user['nama_lengkap'],
        'kode_unik' => $user['kode_unik'],
        'foto' => $user['foto'],
        'keterangan_status' => 'ABSEN PULANG',
        'message' => "Hati-hati di jalan! Tercatat pulang pukul $jam_sekarang."
    ]);
}
?>