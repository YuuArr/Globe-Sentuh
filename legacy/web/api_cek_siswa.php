<?php
header('Content-Type: application/json');
include 'koneksi.php';

$rfid = isset($_GET['rfid']) ? mysqli_real_escape_string($conn, $_GET['rfid']) : '';

if ($rfid != '') {
    // Cari apakah RFID tersebut ada di tabel siswa
    $query = mysqli_query($conn, "SELECT nama_siswa FROM tb_siswa WHERE rfid_tag = '$rfid'");
    
    if (mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        // Jika terdaftar, kirim status sukses beserta nama siswanya
        echo json_encode(["status" => "terdaftar", "nama_siswa" => $data['nama_siswa']]);
    } else {
        // Jika tidak ada di database
        echo json_encode(["status" => "tidak_terdaftar"]);
    }
} else {
    echo json_encode(["status" => "error", "pesan" => "Parameter RFID kosong"]);
}
?>
