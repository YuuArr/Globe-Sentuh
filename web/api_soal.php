<?php
header('Content-Type: application/json');
include 'koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$action = $_GET['action'] ?? '';

// 1. Questions for one difficulty level (random order)
if ($action == 'get_soal') {
    $level = (int)($_GET['level'] ?? 1);
    $limit = max(1, min(500, (int)($_GET['limit'] ?? 10)));
    $stmt = mysqli_prepare($conn,
        "SELECT s.*, b.pin_led, b.nama_benua
         FROM tb_soal s JOIN tb_materi_benua b ON s.id_benua = b.id_benua
         WHERE s.tingkat_kesulitan = ? ORDER BY RAND() LIMIT ?");
    mysqli_stmt_bind_param($stmt, "ii", $level, $limit);
    mysqli_stmt_execute($stmt);
    $data = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    echo json_encode(["status" => "success", "data" => $data]);
}

// 2. Save a finished quiz and the result of every question (one transaction)
elseif ($action == 'save_riwayat') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || !isset($data['rfid_tag'], $data['skor_total'])) {
        die(json_encode(["status" => "error", "pesan" => "Data JSON tidak valid"]));
    }
    $rfid_tag = (string)$data['rfid_tag'];
    $skor_total = (int)$data['skor_total'];
    $detail_soal = $data['detail_soal'] ?? [];

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, "INSERT INTO tb_riwayat_soal (rfid_tag, skor_total) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "si", $rfid_tag, $skor_total);
        mysqli_stmt_execute($stmt);
        $id_riwayat = mysqli_insert_id($conn);

        $stmt = mysqli_prepare($conn,
            "INSERT INTO tb_detail_soal (id_riwayat, id_soal, jumlah_salah, status_akhir, poin_didapat)
             VALUES (?, ?, ?, ?, ?)");
        foreach ($detail_soal as $d) {
            $id_soal = (int)$d['id_soal'];
            $jumlah_salah = (int)$d['jumlah_salah'];
            $status_akhir = $d['status_akhir'] === 'benar' ? 'benar' : 'salah_3_kali';
            $poin = (int)$d['poin_didapat'];
            mysqli_stmt_bind_param($stmt, "iiisi", $id_riwayat, $id_soal, $jumlah_salah, $status_akhir, $poin);
            mysqli_stmt_execute($stmt);
        }
        mysqli_commit($conn);
        echo json_encode(["status" => "success", "pesan" => "Riwayat soal berhasil disimpan"]);
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($conn);
        echo json_encode(["status" => "error", "pesan" => "Gagal menyimpan riwayat"]);
    }
} else {
    echo json_encode(["status" => "error", "pesan" => "Aksi tidak ditemukan"]);
}
