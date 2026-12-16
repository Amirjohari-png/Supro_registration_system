<?php
// Tetapan sambungan database. Ubah nilai di bawah ikut persekitaran anda.
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'supro';   // nama database dalam supro.sql

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset('utf8mb4');
