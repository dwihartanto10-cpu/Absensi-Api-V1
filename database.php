<?php
date_default_timezone_set('Asia/Jakarta');

$host = 'localhost';
$dbname = 'o45yzdyiso_absensi';
$username = 'o45yzdyiso_absensi'; // 
$password = '@Dwiaji2110';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
?>