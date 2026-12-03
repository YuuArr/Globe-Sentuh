<?php
header('Content-Type: application/json');
include 'koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$action = $_GET['action'] ?? '';

// 1. Continent material and GPIO pins for the device
if ($action == 'get_materi') {
    $result = mysqli_query($conn, "SELECT * FROM tb_materi_benua");
    echo json_encode(["status" => "success", "data" => mysqli_fetch_all($result, MYSQLI_ASSOC)]);
}

// 2. Log a continent touch in learning mode
elseif ($action == 'save_log') {
    $rfid_tag = $_POST['rfid_tag'] ?? '';
    $id_benua = (int)($_POST['id_benua'] ?? 0);
    try {
        $stmt = mysqli_prepare($conn, "INSERT INTO tb_log_belajar (rfid_tag, id_benua) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "si", $rfid_tag, $id_benua);
        mysqli_stmt_execute($stmt);
        echo json_encode(["status" => "success", "pesan" => "Log belajar berhasil disimpan"]);
    } catch (mysqli_sql_exception $e) {
        echo json_encode(["status" => "error", "pesan" => "Gagal menyimpan log"]);
    }
} else {
    echo json_encode(["status" => "error", "pesan" => "Aksi tidak ditemukan"]);
}
