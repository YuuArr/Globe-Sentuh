<?php
// Database connection. Settings come from environment variables
// (see docker-compose.yml / .env.example).
$host = getenv('DB_HOST') ?: 'db';
$user = getenv('DB_USER') ?: 'globe';
$pass = getenv('DB_PASS') ?: 'globe';
$db   = getenv('DB_NAME') ?: 'globef';

// The admin pages were written for PHP 7 and check return values instead of
// catching exceptions, so keep the PHP 7 default (no exceptions) here.
// The JSON API files switch exceptions on for their own queries.
mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    http_response_code(500);
    die(json_encode(["status" => "error", "pesan" => "Koneksi database gagal"]));
}
mysqli_set_charset($conn, 'utf8mb4');
