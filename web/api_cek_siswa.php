<?php
header('Content-Type: application/json');
include 'koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$rfid = $_GET['rfid'] ?? '';

if ($rfid === '') {
    echo json_encode(["status" => "error", "pesan" => "Parameter RFID kosong"]);
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT nama_siswa FROM tb_siswa WHERE rfid_tag = ?");
mysqli_stmt_bind_param($stmt, "s", $rfid);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($row) {
    echo json_encode(["status" => "terdaftar", "nama_siswa" => $row['nama_siswa']]);
} else {
    echo json_encode(["status" => "tidak_terdaftar"]);
}
