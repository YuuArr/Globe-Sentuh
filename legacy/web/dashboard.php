<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

// Mengambil jumlah data ringkas untuk ditampilkan di widget dashboard
$jml_siswa = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tb_siswa"));
$jml_guru = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tb_guru"));
$jml_soal = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tb_soal"));
$jml_log_belajar = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tb_log_belajar"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Smart Globe</title>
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

        .welcome-banner {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.2);
            margin-bottom: 30px;
        }
        .welcome-banner h2 { margin: 0 0 10px 0; font-size: 26px; }
        .welcome-banner p { margin: 0; font-size: 16px; opacity: 0.9; }

        /* Widget Kartu Statistik */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            transition: transform 0.2s ease;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .stat-icon { font-size: 28px; margin-right: 15px; width: 60px; height: 60px; display: flex; justify-content: center; align-items: center; border-radius: 50%; }
        
        .icon-blue { color: #3498db; background: #eaf2f8; }
        .icon-green { color: #2ecc71; background: #e9f7ef; }
        .icon-orange { color: #f39c12; background: #fef5e7; }
        .icon-purple { color: #9b59b6; background: #f5eef8; }

        .stat-info h3 { margin: 0; font-size: 14px; color: #7f8c8d; text-transform: uppercase; }
        .stat-info .number { margin: 5px 0 0 0; font-size: 24px; font-weight: bold; color: #2c3e50; }

        /* --- STYLING DASHBOARD SECTION BAWAH --- */
        .dashboard-bottom-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .card-box {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .card-box h3 {
            margin-top: 0;
            color: #34495e;
            border-bottom: 2px solid #f1f2f6;
            padding-bottom: 10px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Tabel Mini */
        .mini-table { width: 100%; border-collapse: collapse; }
        .mini-table th, .mini-table td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        .mini-table th { color: #7f8c8d; font-weight: 600; padding-top: 0; }
        
        .badge-rank { background: #f39c12; color: white; padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .badge-rank-1 { background: #f1c40f; } /* Emas */
        .badge-rank-2 { background: #bdc3c7; } /* Perak */
        .badge-rank-3 { background: #cd7f32; } /* Perunggu */

        .log-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding-bottom: 12px;
            margin-bottom: 12px;
            border-bottom: 1px dashed #eee;
        }
        .log-item:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0;}
        
        .log-icon {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 14px;
        }
        .icon-kuis { background: #eaf2f8; color: #3498db; }
        .icon-belajar { background: #e9f7ef; color: #2ecc71; }
        
        .log-text { flex: 1; }
        .log-text h4 { margin: 0 0 3px 0; font-size: 14px; color: #2c3e50; }
        .log-text p { margin: 0; font-size: 12px; color: #7f8c8d; }
        
        @media (max-width: 1000px) {
            .dashboard-bottom-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-globe-americas"></i> Smart Globe</h2>
        </div>
        <div class="nav-links">
            <a href="dashboard.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a>
            <a href="siswa.php"><i class="fas fa-user-graduate"></i> Data Siswa</a>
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
        
        <div class="welcome-banner">
            <h2>Selamat Datang, <?= $_SESSION['nama_guru']; ?>! <i class="fas fa-hand-paper" style="color:#f1c40f; margin-left: 10px;"></i></h2>
            <p>Pantau perkembangan siswa secara <i>real-time</i>. Sistem Smart Globe siap beroperasi.</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon icon-blue"><i class="fas fa-user-graduate"></i></div>
                <div class="stat-info">
                    <h3>Total Siswa</h3>
                    <div class="number"><?= $jml_siswa; ?></div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon icon-green"><i class="fas fa-chalkboard-teacher"></i></div>
                <div class="stat-info">
                    <h3>Total Guru</h3>
                    <div class="number"><?= $jml_guru; ?></div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon icon-orange"><i class="fas fa-tasks"></i></div>
                <div class="stat-info">
                    <h3>Bank Soal</h3>
                    <div class="number"><?= $jml_soal; ?></div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon icon-purple"><i class="fas fa-chart-bar"></i></div>
                <div class="stat-info">
                    <h3>Total Interaksi</h3>
                    <div class="number"><?= $jml_log_belajar; ?></div>
                </div>
            </div>
        </div>

        <div class="dashboard-bottom-grid">
            
            <div class="card-box">
                <h3><i class="fas fa-medal" style="color: #f1c40f;"></i> Top 5 Siswa (Mode Kuis)</h3>
                <table class="mini-table">
                    <tr>
                        <th>Peringkat</th>
                        <th>Nama Siswa</th>
                        <th>Skor Tertinggi</th>
                    </tr>
                    <?php
                    // Ambil 5 skor tertinggi yang pernah diraih
                    $sql_rank = "SELECT s.nama_siswa, MAX(r.skor_total) as max_skor 
                                 FROM tb_riwayat_soal r 
                                 JOIN tb_siswa s ON r.rfid_tag = s.rfid_tag 
                                 GROUP BY r.rfid_tag 
                                 ORDER BY max_skor DESC LIMIT 5";
                    $q_rank = mysqli_query($conn, $sql_rank);
                    $rank = 1;

                    if(mysqli_num_rows($q_rank) > 0) {
                        while($r = mysqli_fetch_assoc($q_rank)) {
                            // Mewarnai 3 peringkat teratas
                            $badge_class = "badge-rank";
                            if($rank == 1) $badge_class .= " badge-rank-1";
                            elseif($rank == 2) $badge_class .= " badge-rank-2";
                            elseif($rank == 3) $badge_class .= " badge-rank-3";

                            echo "<tr>
                                <td><span class='{$badge_class}'>#{$rank}</span></td>
                                <td><strong>{$r['nama_siswa']}</strong></td>
                                <td style='color:#27ae60; font-weight:bold;'>{$r['max_skor']} Pts</td>
                            </tr>";
                            $rank++;
                        }
                    } else {
                        echo "<tr><td colspan='3' style='text-align:center; font-style:italic; color:#7f8c8d;'>Belum ada data kuis.</td></tr>";
                    }
                    ?>
                </table>
            </div>

            <div class="card-box">
                <h3><i class="fas fa-history" style="color: #3498db;"></i> Aktivitas Mesin Terakhir</h3>
                <div>
                    <?php
                    // Menggabungkan 5 aktivitas terakhir dari tb_log_belajar dan tb_riwayat_soal menggunakan UNION ALL
                    $sql_activity = "
                        (SELECT 'belajar' as tipe, l.waktu_akses as waktu, s.nama_siswa, b.nama_benua as detail 
                         FROM tb_log_belajar l 
                         JOIN tb_siswa s ON l.rfid_tag = s.rfid_tag 
                         JOIN tb_materi_benua b ON l.id_benua = b.id_benua 
                         ORDER BY l.waktu_akses DESC LIMIT 3)
                        UNION ALL
                        (SELECT 'kuis' as tipe, r.waktu_selesai as waktu, s.nama_siswa, CAST(r.skor_total AS CHAR) as detail 
                         FROM tb_riwayat_soal r 
                         JOIN tb_siswa s ON r.rfid_tag = s.rfid_tag 
                         ORDER BY r.waktu_selesai DESC LIMIT 2)
                        ORDER BY waktu DESC LIMIT 5
                    ";
                    $q_act = mysqli_query($conn, $sql_activity);

                    if(mysqli_num_rows($q_act) > 0) {
                        while($act = mysqli_fetch_assoc($q_act)) {
                            $waktu_indo = date('d M Y, H:i', strtotime($act['waktu']));
                            
                            if($act['tipe'] == 'belajar') {
                                echo "
                                <div class='log-item'>
                                    <div class='log-icon icon-belajar'><i class='fas fa-book-reader'></i></div>
                                    <div class='log-text'>
                                        <h4>{$act['nama_siswa']} belajar materi benua</h4>
                                        <p>Menyentuh Benua {$act['detail']} &bull; {$waktu_indo}</p>
                                    </div>
                                </div>";
                            } else {
                                echo "
                                <div class='log-item'>
                                    <div class='log-icon icon-kuis'><i class='fas fa-gamepad'></i></div>
                                    <div class='log-text'>
                                        <h4>{$act['nama_siswa']} menyelesaikan Kuis Adaptif</h4>
                                        <p>Mendapatkan Skor: {$act['detail']} Poin &bull; {$waktu_indo}</p>
                                    </div>
                                </div>";
                            }
                        }
                    } else {
                        echo "<p style='text-align:center; font-style:italic; color:#7f8c8d; margin-top:20px;'>Belum ada aktivitas terekam hari ini.</p>";
                    }
                    ?>
                </div>
            </div>

        </div>

    </div>
</body>
</html>
