<?php
session_start();
include 'koneksi.php';
// if (!isset($_SESSION['login'])) { header("Location: login.php"); exit; }

// Logika Tambah Data Siswa
if (isset($_POST['tambah'])) {
    $rfid = mysqli_real_escape_string($conn, $_POST['rfid']);
    $nis = mysqli_real_escape_string($conn, $_POST['nis']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);

    $query = mysqli_query($conn, "INSERT INTO tb_siswa (rfid_tag, nis, nama_siswa, kelas) VALUES ('$rfid', '$nis', '$nama', '$kelas')");
    
    if($query) {
        // Kembalikan status scan ke idle
        mysqli_query($conn, "UPDATE tb_scan_rfid SET status = 'idle' WHERE id = 1");
        header("Location: siswa.php");
        exit;
    } else {
        echo "<script>alert('Gagal menambahkan siswa! Pastikan RFID belum terdaftar.');</script>";
    }
}

// Logika Hapus Data
if (isset($_GET['hapus'])) {
    $rfid = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM tb_siswa WHERE rfid_tag = '$rfid'");
    header("Location: siswa.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa - Smart Globe</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style> 
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; 
            display: flex; 
            background-color: #f5f7fa;
            color: #333;
        }

        /* --- STYLING SIDEBAR --- */
        .sidebar { 
            width: 250px; 
            background: #2c3e50; 
            color: #ecf0f1; 
            height: 100vh; 
            position: fixed;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        }

        .sidebar-header { padding: 20px; text-align: center; background: #1a252f; border-bottom: 1px solid #34495e; }
        .sidebar-header h2 { margin: 0; font-size: 20px; color: #fff; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .sidebar-header h2 i { color: #3498db; }

        .nav-links { list-style: none; padding: 0; margin: 0; flex-grow: 1; }
        .nav-links a { 
            color: #bdc3c7; 
            text-decoration: none; 
            display: flex; 
            align-items: center;
            padding: 15px 20px; 
            border-left: 4px solid transparent;
            transition: all 0.3s ease;
            font-size: 15px;
        }
        .nav-links a i { width: 25px; font-size: 16px; margin-right: 10px; text-align: center; }
        .nav-links a:hover { background: #34495e; color: #fff; border-left: 4px solid #3498db; }
        .nav-links a.active { background: #34495e; color: #fff; border-left: 4px solid #3498db; font-weight: 600; }
        .nav-links a.active i { color: #3498db; }

        .logout-container { padding: 20px; border-top: 1px solid #34495e; }
        .logout-btn { display: flex; justify-content: center; align-items: center; gap: 10px; background: #e74c3c; color: white; text-decoration: none; padding: 10px; border-radius: 6px; transition: background 0.3s ease; }
        .logout-btn:hover { background: #c0392b; }

        /* --- STYLING CONTENT AREA --- */
        .content { 
            padding: 30px; 
            margin-left: 250px; 
            width: calc(100% - 250px);
            box-sizing: border-box;
        }

        h2.page-title { margin-top: 0; color: #2c3e50; font-size: 24px;}
        p.page-desc { color: #7f8c8d; margin-bottom: 25px; line-height: 1.6;}

        .card { 
            background: #fff; 
            padding: 25px; 
            border-radius: 10px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
            margin-bottom: 30px;
        }

        .card h3 { margin-top: 0; color: #34495e; border-bottom: 2px solid #f1f2f6; padding-bottom: 10px; margin-bottom: 20px;}
        .card h3 i { color: #3498db; margin-right: 8px; }

        /* --- STYLING FORM (DIPERBARUI MENJADI GRID) --- */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr; /* Membagi form menjadi 2 kolom sama besar */
            gap: 20px;
        }

        .input-group { margin-bottom: 5px; }
        .input-group label { display: block; margin-bottom: 6px; font-weight: 600; color: #34495e; font-size: 14px;}
        .input-group input { 
            width: 100%; 
            padding: 12px 15px; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            font-size: 14px; 
            box-sizing: border-box;
            transition: border-color 0.3s ease;
            font-family: inherit;
        }
        .input-group input:focus { border-color: #3498db; outline: none; }

        .rfid-row { display: flex; align-items: center; gap: 10px; }
        .rfid-row input { flex: 1; background-color: #f8f9fa; cursor: not-allowed; color: #555; font-weight: bold;}
        
        .btn-scan { 
            background: #f39c12; 
            color: white; 
            padding: 12px 15px; 
            border: none; 
            cursor: pointer; 
            border-radius: 6px; 
            font-weight: 600; 
            white-space: nowrap; 
            transition: background 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-scan:hover { background: #e67e22; }
        .btn-scan:disabled { background: #bdc3c7; cursor: not-allowed; }
        
        #status-scan { font-style: italic; font-size: 13px; font-weight: 600; margin-top: 5px; display:block;}

        .btn-submit { 
            background: #2ecc71; 
            color: white; 
            padding: 12px 20px; 
            border: none; 
            cursor: pointer; 
            border-radius: 6px; 
            font-size: 15px; 
            font-weight: 600; 
            margin-top: 20px; 
            width: 100%; /* Tombol memenuhi seluruh lebar bawah grid */
            transition: background 0.3s;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
        }
        .btn-submit:hover { background: #27ae60; }

        /* --- STYLING TABLE --- */
        table { width: 100%; border-collapse: collapse; } 
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee;} 
        th { background: #f8f9fa; color: #2c3e50; font-weight: 600;} 
        tr:hover { background-color: #fcfcfc; }
        
        /* --- STYLING TOMBOL AKSI --- */
        .action-buttons { display: flex; gap: 10px; }
        
        .btn-detail { 
            background: #3498db; 
            color: white; 
            padding: 6px 12px; 
            text-decoration: none; 
            border-radius: 4px; 
            font-size: 13px; 
            font-weight: bold; 
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-detail:hover { background: #2980b9; }

        .btn-hapus { 
            background: #e74c3c; 
            color: white; 
            padding: 6px 12px; 
            text-decoration: none; 
            border-radius: 4px; 
            font-size: 13px; 
            font-weight: bold; 
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-hapus:hover { background: #c0392b; }

        .btn-back { background: #95a5a6; color: white; padding: 10px 15px; text-decoration: none; border-radius: 6px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; margin-bottom: 20px; transition: background 0.3s;}
        .btn-back:hover { background: #7f8c8d; }

        /* Badges untuk Rapor */
        .badge { padding: 5px 10px; border-radius: 6px; font-size: 13px; font-weight: bold; color: white;}
        .bg-red { background: #e74c3c; }
        .bg-green { background: #2ecc71; }
        .bg-orange { background: #f39c12; }
    </style>
</head>
<body>
    
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-globe-americas"></i> Smart Globe</h2>
        </div>
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
            <a href="siswa.php" class="active"><i class="fas fa-user-graduate"></i> Data Siswa</a>
            <a href="kelas.php"><i class="fas fa-school"></i> Data Kelas</a>
            <?php if($_SESSION['role'] == 'admin'): ?>
            <a href="guru.php"><i class="fas fa-chalkboard-teacher"></i> Data Guru</a>
            <?php endif; ?>
            <a href="materi.php"><i class="fas fa-book-open"></i> Materi Benua</a>
            <a href="soal.php"><i class="fas fa-tasks"></i> Bank Soal</a>
            <a href="log_belajar.php"><i class="fas fa-history"></i> Log Belajar</a>
            <a href="log_soal.php"><i class="fas fa-trophy"></i> Log Mode Soal</a>
        </div>
        <div class="logout-container">
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Keluar Sistem</a>
        </div>
    </div>

    <div class="content">
        <?php 
        // ==============================================================
        // MODE 1: TAMPILAN DETAIL RAPOR SISWA
        // ==============================================================
        if(isset($_GET['detail'])): 
            $rfid_detail = mysqli_real_escape_string($conn, $_GET['detail']);
            
            // Ambil Profil Siswa
            $q_profil = mysqli_query($conn, "SELECT * FROM tb_siswa WHERE rfid_tag = '$rfid_detail'");
            $profil = mysqli_fetch_assoc($q_profil);
        ?>
            <a href="siswa.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Data Siswa</a>
            
            <h2 class="page-title">Rapor Analitik Siswa</h2>
            <p class="page-desc"><strong>Nama:</strong> <?= $profil['nama_siswa'] ?> | <strong>NIS:</strong> <?= $profil['nis'] ?> | <strong>Kelas:</strong> <?= $profil['kelas'] ?></p>

            <div class="card">
                <h3><i class="fas fa-chart-pie"></i> Analitik Kelemahan Materi (Mode Kuis)</h3>
                <p style="font-size: 14px; color: #7f8c8d;">Daftar di bawah ini diurutkan berdasarkan soal yang paling sering dijawab salah, sehingga Anda tahu bagian mana yang perlu diajarkan ulang kepada siswa.</p>
                <table>
                    <tr>
                        <th width="50%">Soal yang Pernah Dikerjakan</th>
                        <th width="15%" style="text-align: center;">Total Percobaan</th>
                        <th width="15%" style="text-align: center;">Total Benar</th>
                        <th width="20%" style="text-align: center;">Total Salah / Gagal</th>
                    </tr>
                    <?php
                    // Query untuk menghitung jumlah benar dan salah per soal
                    $sql_soal = "SELECT s.teks_soal, s.tingkat_kesulitan,
                                        COUNT(*) as total_dikerjakan, 
                                        SUM(IF(d.status_akhir = 'benar', 1, 0)) as total_benar,
                                        SUM(IF(d.status_akhir != 'benar', 1, 0)) as total_salah
                                 FROM tb_detail_soal d 
                                 JOIN tb_riwayat_soal r ON d.id_riwayat = r.id_riwayat 
                                 JOIN tb_soal s ON d.id_soal = s.id_soal 
                                 WHERE r.rfid_tag = '$rfid_detail' 
                                 GROUP BY d.id_soal 
                                 ORDER BY total_salah DESC";
                    $q_soal = mysqli_query($conn, $sql_soal);
                    
                    if(mysqli_num_rows($q_soal) > 0) {
                        while($s = mysqli_fetch_assoc($q_soal)) {
                            $warna_salah = ($s['total_salah'] > 0) ? "color: #e74c3c; font-weight: bold;" : "color: #555;";
                            echo "<tr>
                                <td style='color: #34495e;'>{$s['teks_soal']} <br><small style='color:#95a5a6;'>Lvl {$s['tingkat_kesulitan']}</small></td>
                                <td style='text-align: center; font-weight: bold;'>{$s['total_dikerjakan']}x</td>
                                <td style='text-align: center; color: #27ae60; font-weight: bold;'>{$s['total_benar']}x</td>
                                <td style='text-align: center; {$warna_salah}'>{$s['total_salah']}x</td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' style='text-align:center; font-style:italic; color:#7f8c8d;'>Siswa ini belum pernah menyelesaikan mode ujian.</td></tr>";
                    }
                    ?>
                </table>
            </div>

            <div class="card">
                <h3><i class="fas fa-book-reader"></i> Analitik Ketertarikan (Mode Belajar)</h3>
                <p style="font-size: 14px; color: #7f8c8d;">Menunjukkan benua mana saja yang pernah dipelajari siswa beserta intensitasnya.</p>
                <table>
                    <tr>
                        <th width="50%">Materi Benua yang Disentuh</th>
                        <th width="50%">Intensitas Belajar (Berapa Kali Dipelajari)</th>
                    </tr>
                    <?php
                    $sql_belajar = "SELECT b.nama_benua, COUNT(*) as total_akses 
                                    FROM tb_log_belajar l 
                                    JOIN tb_materi_benua b ON l.id_benua = b.id_benua 
                                    WHERE l.rfid_tag = '$rfid_detail' 
                                    GROUP BY l.id_benua 
                                    ORDER BY total_akses DESC";
                    $q_belajar = mysqli_query($conn, $sql_belajar);

                    if(mysqli_num_rows($q_belajar) > 0) {
                        while($b = mysqli_fetch_assoc($q_belajar)) {
                            echo "<tr>
                                <td><strong style='color:#2c3e50;'>{$b['nama_benua']}</strong></td>
                                <td><span class='badge bg-orange'>{$b['total_akses']} Kali</span></td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='2' style='text-align:center; font-style:italic; color:#7f8c8d;'>Siswa ini belum pernah menggunakan mode belajar.</td></tr>";
                    }
                    ?>
                </table>
            </div>

        <?php 
        // ==============================================================
        // MODE 2: TAMPILAN DAFTAR SISWA UTAMA (DEFAULT)
        // ==============================================================
        else: 
        ?>
            <h2 class="page-title">Data Siswa</h2>
            <p class="page-desc">Daftarkan siswa menggunakan kartu RFID baru agar dapat mengakses media pembelajaran globe.</p>
            
            <div class="card">
                <form method="POST">
                    <h3><i class="fas fa-user-plus"></i> Tambah Siswa Baru</h3>
                    
                    <div class="form-grid">
                        <div class="input-group">
                            <label>Nomor Induk Siswa (NIS)</label>
                            <input type="text" name="nis" placeholder="Masukkan NIS..." required autocomplete="off">
                        </div>
                        
                        <div class="input-group">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama" placeholder="Masukkan Nama Siswa..." required autocomplete="off">
                        </div>
                        
                        <div class="input-group">
                        <label>Kelas</label>
                            <select name="kelas" required style="width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; font-family: inherit;">
                                <option value="">-- Pilih Kelas --</option>
                                <?php
                                // Mengambil daftar nama kelas dari database secara dinamis
                                $q_kelas = mysqli_query($conn, "SELECT nama_kelas FROM tb_kelas ORDER BY nama_kelas ASC");
                                while($k = mysqli_fetch_assoc($q_kelas)){
                                    echo "<option value='{$k['nama_kelas']}'>Kelas {$k['nama_kelas']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="input-group">
                            <label>ID Kartu RFID</label>
                            <div class="rfid-row">
                                <input type="text" name="rfid" id="rfid_input" placeholder="Klik 'Baca RFID'..." readonly required>
                                <button type="button" class="btn-scan" id="btn-baca-rfid"><i class="fas fa-wifi"></i> Baca</button>
                            </div>
                            <span id="status-scan"></span>
                        </div>
                    </div>
                    
                    <button type="submit" name="tambah" class="btn-submit"><i class="fas fa-save"></i> Simpan Data Siswa</button>
                </form>
            </div>

            <div class="card">
                <h3><i class="fas fa-users"></i> Daftar Siswa Terdaftar</h3>
                <table>
                    <tr>
                        <th width="20%">RFID Tag</th>
                        <th width="15%">NIS</th>
                        <th width="30%">Nama Siswa</th>
                        <th width="10%">Kelas</th>
                        <th width="25%">Aksi</th>
                    </tr>
                    <?php
                    $query = mysqli_query($conn, "SELECT * FROM tb_siswa ORDER BY waktu_daftar DESC");
                    
                    if($query && mysqli_num_rows($query) > 0) {
                        while ($row = mysqli_fetch_assoc($query)) {
                            echo "<tr>
                                <td><code style='color:#2980b9; font-weight:bold;'>{$row['rfid_tag']}</code></td>
                                <td>{$row['nis']}</td>
                                <td>{$row['nama_siswa']}</td>
                                <td>{$row['kelas']}</td>
                                <td>
                                    <div class='action-buttons'>
                                        <a href='siswa.php?detail={$row['rfid_tag']}' class='btn-detail'><i class='fas fa-chart-bar'></i> Statistik</a>
                                        <a href='siswa.php?hapus={$row['rfid_tag']}' onclick='return confirm(\"Menghapus siswa ini juga akan menghapus seluruh riwayat belajarnya. Lanjutkan?\")' class='btn-hapus'><i class='fas fa-trash-alt'></i> Hapus</a>
                                    </div>
                                </td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5' style='text-align:center; color:#7f8c8d; font-style:italic;'>Belum ada data siswa terdaftar.</td></tr>";
                    }
                    ?>
                </table>
            </div>
            
            <script>
                const btnScan = document.getElementById('btn-baca-rfid');
                const inputRfid = document.getElementById('rfid_input');
                const statusScan = document.getElementById('status-scan');
                let intervalCek;
                let waktuTunggu = 0;

                btnScan.addEventListener('click', function() {
                    fetch('api_scan.php?action=mulai_scan')
                    .then(response => response.json())
                    .then(data => {
                        if(data.status === 'success') {
                            btnScan.disabled = true;
                            btnScan.innerHTML = "<i class='fas fa-spinner fa-spin'></i> Tunggu";
                            statusScan.innerHTML = "Silakan tap kartu pada Globe...";
                            statusScan.style.color = "#2980b9";
                            inputRfid.value = "";
                            waktuTunggu = 0;
                            intervalCek = setInterval(cekStatusRfid, 1000);
                        }
                    });
                });

                function cekStatusRfid() {
                    waktuTunggu++;
                    if(waktuTunggu > 30) {
                        clearInterval(intervalCek);
                        statusScan.innerHTML = "<i class='fas fa-times-circle'></i> Waktu habis. Ulangi.";
                        statusScan.style.color = "#e74c3c";
                        btnScan.disabled = false;
                        btnScan.innerHTML = "<i class='fas fa-wifi'></i> Baca";
                        
                        fetch('api_scan.php?action=simpan_kartu', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({rfid_tag: ''})
                        });
                        return;
                    }

                    fetch('api_scan.php?action=cek_status')
                    .then(response => response.json())
                    .then(data => {
                        if(data.status === 'selesai' && data.rfid_tag !== '') {
                            clearInterval(intervalCek); 
                            inputRfid.value = data.rfid_tag; 
                            statusScan.innerHTML = "<i class='fas fa-check-circle'></i> Kartu terbaca!";
                            statusScan.style.color = "#27ae60";
                            btnScan.disabled = false;
                            btnScan.innerHTML = "<i class='fas fa-sync-alt'></i> Ulang";
                        }
                    });
                }
            </script>
        <?php endif; ?>
    </div>
</body>
</html>
