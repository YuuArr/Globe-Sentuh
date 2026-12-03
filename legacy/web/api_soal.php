<?php
header('Content-Type: application/json');
include 'koneksi.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. Mengambil soal berdasarkan tingkat kesulitan
if ($action == 'get_soal') {
    // Raspberry Pi dapat merequest soal berdasarkan level saat ini
    $level = isset($_GET['level']) ? (int)$_GET['level'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    
    $sql = "SELECT s.*, b.pin_led, b.nama_benua 
            FROM tb_soal s 
            JOIN tb_materi_benua b ON s.id_benua = b.id_benua 
            WHERE s.tingkat_kesulitan = $level 
            ORDER BY RAND() LIMIT $limit";
            
    $query = mysqli_query($conn, $sql);
    $data = [];
    
    while ($row = mysqli_fetch_assoc($query)) {
        $data[] = $row;
    }
    
    echo json_encode(["status" => "success", "data" => $data]);
}

// 2. Menyimpan riwayat kuis dan detail tiap soal
elseif ($action == 'save_riwayat') {
    // Karena data berbentuk array kompleks dari Raspberry Pi, kita tangkap JSON mentah
    $json_input = file_get_contents('php://input');
    $data = json_decode($json_input, true);
    
    if (!$data) {
        die(json_encode(["status" => "error", "pesan" => "Data JSON tidak valid"]));
    }
    
    $rfid_tag = mysqli_real_escape_string($conn, $data['rfid_tag']);
    $skor_total = (int)$data['skor_total'];
    $detail_soal = $data['detail_soal']; // Array berisi data tiap soal
    
    // Mulai transaksi untuk memastikan data konsisten
    mysqli_begin_transaction($conn);
    
    try {
        // Insert ke tb_riwayat_soal
        $sql_riwayat = "INSERT INTO tb_riwayat_soal (rfid_tag, skor_total) VALUES ('$rfid_tag', $skor_total)";
        mysqli_query($conn, $sql_riwayat);
        
        // Dapatkan ID riwayat yang baru saja di-generate
        $id_riwayat = mysqli_insert_id($conn);
        
        // Loop dan insert ke tb_detail_soal
        foreach ($detail_soal as $detail) {
            $id_soal = (int)$detail['id_soal'];
            $jumlah_salah = (int)$detail['jumlah_salah'];
            $status_akhir = mysqli_real_escape_string($conn, $detail['status_akhir']);
            $poin_didapat = (int)$detail['poin_didapat'];
            
            $sql_detail = "INSERT INTO tb_detail_soal (id_riwayat, id_soal, jumlah_salah, status_akhir, poin_didapat) 
                           VALUES ($id_riwayat, $id_soal, $jumlah_salah, '$status_akhir', $poin_didapat)";
            mysqli_query($conn, $sql_detail);
        }
        
        // Commit jika semua berhasil
        mysqli_commit($conn);
        echo json_encode(["status" => "success", "pesan" => "Riwayat soal berhasil disimpan"]);
        
    } catch (Exception $e) {
        // Rollback jika ada yang gagal
        mysqli_rollback($conn);
        echo json_encode(["status" => "error", "pesan" => "Gagal menyimpan riwayat: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "pesan" => "Aksi tidak ditemukan"]);
}
?>
