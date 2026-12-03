<?php
// Card registration handshake between the web admin and the device:
// web sets status "menunggu" -> device reads a card -> device posts it ("selesai").
header('Content-Type: application/json');
include 'koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$action = $_GET['action'] ?? '';

// 1. Teacher clicked "Baca RFID" in the web admin
if ($action == 'mulai_scan') {
    mysqli_query($conn, "UPDATE tb_scan_rfid SET rfid_tag = '', status = 'menunggu' WHERE id = 1");
    echo json_encode(["status" => "success"]);
}

// 2. Polled by the web page and by the device
elseif ($action == 'cek_status') {
    $result = mysqli_query($conn, "SELECT rfid_tag, status FROM tb_scan_rfid WHERE id = 1");
    echo json_encode(mysqli_fetch_assoc($result));
}

// 3. Device posts the UID of the card it just read
elseif ($action == 'simpan_kartu') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (isset($data['rfid_tag'])) {
        $rfid_tag = (string)$data['rfid_tag'];
        $stmt = mysqli_prepare($conn, "UPDATE tb_scan_rfid SET rfid_tag = ?, status = 'selesai' WHERE id = 1");
        mysqli_stmt_bind_param($stmt, "s", $rfid_tag);
        mysqli_stmt_execute($stmt);
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error"]);
    }
} else {
    echo json_encode(["status" => "error", "pesan" => "Aksi tidak ditemukan"]);
}
