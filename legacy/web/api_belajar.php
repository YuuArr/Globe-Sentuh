<?php
header('Content-Type: application/json');
include 'koneksi.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. Mengambil data materi benua beserta pin GPIO
if ($action == 'get_materi') {
    $query = mysqli_query($conn, "SELECT * FROM tb_materi_benua");
    $data = [];
    
    while ($row = mysqli_fetch_assoc($query)) {
        $data[] = $row;
    }
    
    echo json_encode(["status" => "success", "data" => $data]);
}

// 2. Menyimpan log saat siswa menyentuh benua
elseif ($action == 'save_log') {
    $rfid_tag = mysqli_real_escape_string($conn, $_POST['rfid_tag']);
    $id_benua = mysqli_real_escape_string($conn, $_POST['id_benua']);
    
    $sql = "INSERT INTO tb_log_belajar (rfid_tag, id_benua) VALUES ('$rfid_tag', '$id_benua')";
    
    if (mysqli_query($conn, $sql)) {
        echo json_encode(["status" => "success", "pesan" => "Log belajar berhasil disimpan"]);
    } else {
        echo json_encode(["status" => "error", "pesan" => "Gagal menyimpan log: " . mysqli_error($conn)]);
    }
} else {
    echo json_encode(["status" => "error", "pesan" => "Aksi tidak ditemukan"]);
}
?>
