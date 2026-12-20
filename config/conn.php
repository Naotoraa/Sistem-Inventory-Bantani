<?php
// Mengambil pengaturan koneksi dari variabel lingkungan agar bisa dipakai di Podman.
$servername = getenv('DB_HOST') ?: 'localhost';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD');
$password = $password === false ? '' : $password;
$dbname = getenv('DB_NAME') ?: 'inventory';
$portEnv = getenv('DB_PORT');
$dbport = ($portEnv !== false && $portEnv !== '') ? (int) $portEnv : 3306;

// Nilai localhost dan root kosong hanya menjadi cadangan untuk XAMPP lokal.
$conn = new mysqli($servername, $username, $password, $dbname, $dbport);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$conn->set_charset('utf8mb4');
