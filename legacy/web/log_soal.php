<?php
session_start();
include 'koneksi.php';

// Pastikan sudah login
if (!isset($_SESSION['login'])) { 
    header("Location: login.php"); 
    exit; 
}

// Logika untuk membersihkan semua riwayat soal
if (isset($_GET['bersihkan'])) {
    // Menggunakan DELETE agar memicu ON DELETE CASCADE pada tb_detail_soal
    mysqli_query($conn, "DELETE FROM tb_riwayat_soal"); 
    mysqli_query($conn, "ALTER TABLE tb_riwayat_soal AUTO_INCREMENT = 1");
    mysqli_query($conn, "ALTER TABLE tb_detail_soal AUTO_INCREMENT = 1");
    echo "<script>alert('Semua riwayat mode soal berhasil dibersihkan!'); window.location='log_soal.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Mode Soal - Smart Globe</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            z-index: 100;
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

        .header-container { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;}

        .card { 
            background: #fff; 
            padding: 25px; 
            border-radius: 10px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
            margin-bottom: 30px;
        }

        .card h3 { margin-top: 0; color: #34495e; border-bottom: 2px solid #f1f2f6; padding-bottom: 10px; margin-bottom: 20px;}
        .card h3 i { color: #3498db; margin-right: 8px; }

        /* --- STYLING TOMBOL --- */
        .btn-detail { background: #3498db; color: white; padding: 8px 12px; text-decoration: none; border-radius: 6px; font-size: 13px; font-weight: 600; transition: background 0.3s; display: inline-flex; align-items: center; gap: 5px;}
        .btn-detail:hover { background: #2980b9; }
        .btn-danger { background: #e74c3c; color: white; padding: 10px 16px; text-decoration: none; border-radius: 6px; font-size: 14px; font-weight: 600; transition: background 0.3s; display: inline-flex; align-items: center; gap: 8px;}
        .btn-danger:hover { background: #c0392b; }
        .btn-back { background: #95a5a6; color: white; padding: 10px 15px; text-decoration: none; border-radius: 6px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; margin-bottom: 20px; transition: background 0.3s;}
        .btn-back:hover { background: #7f8c8d; }

        /* --- STYLING TABLE & BADGES --- */
        table { width: 100%; border-collapse: collapse; } 
        th, td { padding: 14px 15px; text-align: left; border-bottom: 1px solid #eee; } 
        th { background: #f8f9fa; color: #2c3e50; font-weight: 600;} 
        tr:hover { background-color: #f9f9f9; }

        .badge-benar { background: #e8f8f5; color: #27ae60; padding: 5px 10px; border-radius: 6px; font-size: 13px; font-weight: bold; border: 1px solid #c8e6c9;}
        .badge-salah { background: #fdedec; color: #e74c3c; padding: 5px 10px; border-radius: 6px; font-size: 13px; font-weight: bold; border: 1px solid #ffcdd2;}

        /* Rapor Info Box */
        .rapor-info {
            background: #f8f9fa;
            border-left: 5px solid #3498db;
            padding: 15px 20px;
            border-radius: 4px;
            margin-bottom: 25px;
            line-height: 1.8;
        }

        .chart-container { 
            width: 100%; 
            height: 350px; 
            padding: 10px;
        }
    </style>
</head>
<body>
    
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-globe-americas"></i> Smart Globe</h2>
        </div>
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
            <a href="siswa.php"><i class="fas fa-user-graduate"></i> Data Siswa</a>
            <a href="kelas.php"><i class="fas fa-school"></i> Data Kelas</a>
            <?php if($_SESSION['role'] == 'admin'): ?>
            <a href="guru.php"><i class="fas fa-chalkboard-teacher"></i> Data Guru</a>
            <?php endif; ?>
            <a href="materi.php"><i class="fas fa-book-open"></i> Materi Benua</a>
            <a href="soal.php"><i class="fas fa-tasks"></i> Bank Soal</a>
            <a href="log_belajar.php"><i class="fas fa-history"></i> Log Belajar</a>
            <a href="log_soal.php" class="active"><i class="fas fa-trophy"></i> Log Mode Soal</a>
        </div>
        <div class="logout-container">
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Keluar Sistem</a>
        </div>
    </div>

    <div class="content">
        <?php 
        // ==========================================
        // TAMPILAN 1: DETAIL SESI KUIS SISWA
        // ==========================================
        if (isset($_GET['detail'])): 
            $id_riwayat = (int)$_GET['detail'];
            
            // Ambil info header (Nama Siswa & Skor)
            $q_header = mysqli_query($conn, "SELECT r.*, s.nama_siswa, s.kelas FROM tb_riwayat_soal r JOIN tb_siswa s ON r.rfid_tag = s.rfid_tag WHERE r.id_riwayat = $id_riwayat");
            $data_header = mysqli_fetch_assoc($q_header);
        ?>
            <a href="log_soal.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Evaluasi</a>
            
            <div class="card">
                <h3><i class="fas fa-file-alt"></i> Rapor Pengerjaan Kuis Adaptif</h3>
                
                <div class="rapor-info">
                    <strong>Siswa:</strong> <?= $data_header['nama_siswa'] ?> (Kelas <?= $data_header['kelas'] ?>)<br>
                    <strong>Waktu Selesai:</strong> <?= date('d M Y, H:i:s', strtotime($data_header['waktu_selesai'])) ?><br>
                    <strong>Total Skor Akhir:</strong> <span style="font-size: 20px; color: #3498db; font-weight:bold;"><?= $data_header['skor_total'] ?> / 100</span>
                </div>
                
                <table>
                    <tr>
                        <th width="5%">No</th>
                        <th width="45%">Pertanyaan yang Diberikan</th>
                        <th width="10%" style="text-align:center;">Level Soal</th>
                        <th width="15%" style="text-align:center;">Kesalahan</th>
                        <th width="15%" style="text-align:center;">Status Evaluasi</th>
                        <th width="10%" style="text-align:center;">Poin</th>
                    </tr>
                    <?php
                    // Ambil detail tiap soal yang dijawab pada sesi ini
                    $sql_detail = "SELECT d.*, s.teks_soal, s.tingkat_kesulitan 
                                   FROM tb_detail_soal d 
                                   JOIN tb_soal s ON d.id_soal = s.id_soal 
                                   WHERE d.id_riwayat = $id_riwayat 
                                   ORDER BY d.id_detail ASC";
                    $q_detail = mysqli_query($conn, $sql_detail);
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($q_detail)) {
                        $status_badge = ($row['status_akhir'] == 'benar') ? "<span class='badge-benar'><i class='fas fa-check'></i> Benar</span>" : "<span class='badge-salah'><i class='fas fa-times'></i> Gagal (3x)</span>";
                        
                        $kesalahan = $row['jumlah_salah'] . " Kali";
                        if ($row['jumlah_salah'] >= 3) { $kesalahan = "<span style='color:#e74c3c; font-weight:bold;'>3 Kali (Batas)</span>"; }
                        
                        // Mewarnai teks poin
                        $warna_poin = ($row['poin_didapat'] > 0) ? '#27ae60' : '#e74c3c';

                        echo "<tr>
                            <td>{$no}</td>
                            <td style='color:#555;'>{$row['teks_soal']}</td>
                            <td align='center'><strong>Lvl {$row['tingkat_kesulitan']}</strong></td>
                            <td align='center'>{$kesalahan}</td>
                            <td align='center'>{$status_badge}</td>
                            <td align='center'><strong style='color:{$warna_poin}; font-size:16px;'>+{$row['poin_didapat']}</strong></td>
                        </tr>";
                        $no++;
                    }
                    ?>
                </table>
            </div>

        <?php 
        // ==========================================
        // TAMPILAN 2: DAFTAR UMUM & GRAFIK
        // ==========================================
        else: 
            // Query untuk data Grafik (Mengambil 10 riwayat terbaru)
            $q_grafik = mysqli_query($conn, "SELECT r.skor_total, s.nama_siswa FROM tb_riwayat_soal r JOIN tb_siswa s ON r.rfid_tag = s.rfid_tag ORDER BY r.waktu_selesai DESC LIMIT 10");
            $label_nama = [];
            $data_skor = [];
            while($g = mysqli_fetch_assoc($q_grafik)){
                // array_unshift agar data terbaru ada di paling kanan grafik
                array_unshift($label_nama, $g['nama_siswa']);
                array_unshift($data_skor, $g['skor_total']);
            }
        ?>
            <div class="header-container">
                <div>
                    <h2 class="page-title">Pantauan Log Mode Soal</h2>
                    <p class="page-desc" style="margin-bottom:0;">Melihat grafik performa skor siswa dan detail riwayat pengerjaan kuis.</p>
                </div>
                <div>
                    <a href="log_soal.php?bersihkan=true" class="btn-danger" onclick="return confirm('Yakin menghapus semua log ujian/soal? Data tidak dapat dikembalikan.')"><i class="fas fa-trash-alt"></i> Bersihkan Semua Log</a>
                </div>
            </div>

            <div class="card">
                <h3><i class="fas fa-chart-bar"></i> Grafik 10 Sesi Mode Soal Terakhir</h3>
                <div class="chart-container">
                    <canvas id="skorChart"></canvas>
                </div>
            </div>

            <div class="card">
                <h3><i class="fas fa-list-ol"></i> Riwayat Skor Keseluruhan</h3>
                <table>
                    <tr>
                        <th width="5%">No</th>
                        <th width="20%"><i class="far fa-clock"></i> Waktu Selesai</th>
                        <th width="30%">Nama Siswa</th>
                        <th width="15%">Kelas</th>
                        <th width="15%">Skor Akhir</th>
                        <th width="15%">Aksi</th>
                    </tr>
                    <?php
                    $sql = "SELECT r.id_riwayat, r.waktu_selesai, r.skor_total, s.nama_siswa, s.kelas 
                            FROM tb_riwayat_soal r 
                            JOIN tb_siswa s ON r.rfid_tag = s.rfid_tag 
                            ORDER BY r.waktu_selesai DESC";
                    $query = mysqli_query($conn, $sql);
                    $no = 1;
                    
                    if(mysqli_num_rows($query) > 0) {
                        while ($row = mysqli_fetch_assoc($query)) {
                            $waktu = date('d M Y, H:i:s', strtotime($row['waktu_selesai']));
                            echo "<tr>
                                <td>{$no}</td>
                                <td>{$waktu}</td>
                                <td><strong style='color:#2c3e50;'>{$row['nama_siswa']}</strong></td>
                                <td>{$row['kelas']}</td>
                                <td><strong style='color:#27ae60; font-size:16px;'>{$row['skor_total']} Pts</strong></td>
                                <td>
                                    <a href='log_soal.php?detail={$row['id_riwayat']}' class='btn-detail'><i class='fas fa-search'></i> Detail</a>
                                </td>
                            </tr>";
                            $no++;
                        }
                    } else {
                        echo "<tr><td colspan='6' style='text-align:center; padding: 30px; color:#7f8c8d; font-style:italic;'>Belum ada data pengerjaan mode soal di dalam sistem.</td></tr>";
                    }
                    ?>
                </table>
            </div>

            <script>
                const ctx = document.getElementById('skorChart').getContext('2d');
                
                // Konfigurasi Gradasi Warna pada Grafik
                let gradient = ctx.createLinearGradient(0, 0, 0, 400);
                gradient.addColorStop(0, 'rgba(52, 152, 219, 0.8)');   
                gradient.addColorStop(1, 'rgba(52, 152, 219, 0.2)');

                const skorChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: <?= json_encode($label_nama) ?>,
                        datasets: [{
                            label: 'Total Skor Poin',
                            data: <?= json_encode($data_skor) ?>,
                            backgroundColor: gradient,
                            borderColor: '#2980b9',
                            borderWidth: 2,
                            borderRadius: 4,
                            hoverBackgroundColor: '#2980b9'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false } // Menyembunyikan legend box karena sudah jelas
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100, // Karena ada 10 soal x 10 poin
                                grid: {
                                    color: '#f1f2f6',
                                    drawBorder: false
                                }
                            },
                            x: {
                                grid: { display: false }
                            }
                        }
                    }
                });
            </script>
        <?php endif; ?>
    </div>
</body>
</html>
