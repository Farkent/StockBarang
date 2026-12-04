<?php
/**
 * Koneksi database + auto-setup (tabel & admin awal).
 *
 * Di Railway, variabel MYSQLHOST / MYSQLPORT / MYSQLUSER / MYSQLPASSWORD /
 * MYSQLDATABASE diisi lewat Reference Variable dari service MySQL.
 * Kalau variabel itu tidak ada (mis. jalan di XAMPP), otomatis pakai
 * setting lokal: localhost / root / (kosong) / stockbarang.
 */
mysqli_report(MYSQLI_REPORT_OFF); // biar error ditangani manual di bawah

$db_host = getenv('MYSQLHOST')     ?: 'mysql.railway.internal';
$db_port = (int)(getenv('MYSQLPORT') ?: 3306);
$db_user = getenv('MYSQLUSER')     ?: 'root';
$db_pass = getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : '';
$db_name = getenv('MYSQLDATABASE') ?: 'railway';

// Coba konek beberapa kali (MySQL di Railway kadang belum siap saat app start)
$conn = false;
for ($i = 0; $i < 10 && !$conn; $i++) {
    $conn = @mysqli_connect($db_host, $db_user, $db_pass, $db_name, $db_port);
    if (!$conn) { sleep(1); }
}
if (!$conn) {
    http_response_code(500);
    error_log('Koneksi database gagal: ' . mysqli_connect_error());
    die('Koneksi database gagal. Cek variabel MYSQLHOST, MYSQLPORT, MYSQLUSER, MYSQLPASSWORD, MYSQLDATABASE.');
}
mysqli_set_charset($conn, 'utf8mb4');

// Setelah konek, biarkan error query dilaporkan sebagai exception (default PHP 8.1+)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Buat tabel kalau belum ada (aman dijalankan berulang)
$cekTabel = mysqli_query($conn, "SHOW TABLES LIKE 'stock'");
if (mysqli_num_rows($cekTabel) === 0) {
    $schema = file_exists(__DIR__ . '/database.sql') ? file_get_contents(__DIR__ . '/database.sql') : '';
    if ($schema !== '') {
        foreach (array_filter(array_map('trim', explode(';', $schema))) as $sql) {
            mysqli_query($conn, $sql);
        }
    }
}

// Buat akun admin awal bila tabel login masih kosong
// (isi ADMIN_EMAIL dan ADMIN_PASSWORD di Variables Railway)
$cekAdmin = mysqli_query($conn, "SELECT iduser FROM login LIMIT 1");
if (mysqli_num_rows($cekAdmin) === 0) {
    $adminEmail = getenv('ADMIN_EMAIL');
    $adminPass  = getenv('ADMIN_PASSWORD');
    if ($adminEmail && $adminPass) {
        $e = mysqli_real_escape_string($conn, strtolower(trim($adminEmail)));
        $p = mysqli_real_escape_string($conn, $adminPass);
        mysqli_query($conn, "INSERT INTO login (email, password) VALUES ('$e', '$p')");
    }
}

// Bersihkan variabel bantu supaya tidak bentrok dengan variabel di halaman lain
unset($db_host, $db_port, $db_user, $db_pass, $db_name, $i, $cekTabel, $schema, $sql,
      $cekAdmin, $adminEmail, $adminPass, $e, $p);
