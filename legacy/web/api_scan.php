<?php
header('Content-Type: application/json');
include 'koneksi.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. Dipanggil saat tombol "Baca RFID" ditekan di web
if ($action == 'mulai_scan') {
    // Reset rfid_tag dan ubah status menjadi menunggu
    mysqli_query($conn, "UPDATE tb_scan_rfid SET rfid_tag = '', status = 'menunggu' WHERE id = 1");
    
    // Eksekusi Python di background. 
    // PENTING: Sesuaikan path "/var/www/html/baca_sekali.py" dengan lokasi asli file Anda.
    exec("python3 /var/www/html/globe3/baca_sekali.py > /dev/null 2>&1 &");
    
    echo json_encode(["status" => "success"]);
}

// 2. Dipanggil berulang (polling) oleh JavaScript web
elseif ($action == 'cek_status') {
    $query = mysqli_query($conn, "SELECT rfid_tag, status FROM tb_scan_rfid WHERE id = 1");
    $data = mysqli_fetch_assoc($query);
    echo json_encode($data);
}

// 3. Dipanggil oleh Python setelah berhasil membaca kartu fisik
elseif ($action == 'simpan_kartu') {
    $json_input = file_get_contents('php://input');
    $data = json_decode($json_input, true);
    
    if (isset($data['rfid_tag'])) {
        $rfid_tag = mysqli_real_escape_string($conn, $data['rfid_tag']);
        // Ubah status menjadi selesai dan masukkan ID tag
        mysqli_query($conn, "UPDATE tb_scan_rfid SET rfid_tag = '$rfid_tag', status = 'selesai' WHERE id = 1");
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error"]);
    }
}
?>
