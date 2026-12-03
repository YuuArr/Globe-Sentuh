<?php
session_start();
include 'koneksi.php';

// Pastikan sudah login
if (!isset($_SESSION['login'])) { 
    header("Location: login.php"); 
    exit; 
}

// Fitur Opsional: Membersihkan semua log belajar (Reset Data)
if (isset($_GET['bersihkan'])) {
    mysqli_query($conn, "TRUNCATE TABLE tb_log_belajar"); // Menghapus semua isi tabel
    echo "<script>alert('Semua riwayat log belajar berhasil dibersihkan!'); window.location='log_belajar.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Mode Belajar - Smart Globe</title>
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
        .sidebar-header h2 { margin: 0; font-size: 20px; color: #fff; display: flex; align-items: center; justify-content: center; gap: 10px;}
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

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #f1f2f6; 
            padding-bottom: 15px; 
            margin-bottom: 20px;
        }

        .card-header h3 { margin: 0; color: #34495e; display: flex; align-items: center; gap: 8px;}
        .card-header h3 i { color: #3498db; }

        .btn-danger { 
            background: #e74c3c; 
            color: white; 
            padding: 10px 16px; 
            text-decoration: none; 
            border-radius: 6px; 
            font-size: 14px; 
            font-weight: 600;
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-danger:hover { background: #c0392b; }

        /* --- STYLING TABLE & BADGES --- */
        table { width: 100%; border-collapse: collapse; } 
        th, td { padding: 14px 15px; text-align: left; border-bottom: 1px solid #eee; } 
        th { background: #f8f9fa; color: #2c3e50; font-weight: 600;} 
        tr:hover { background-color: #f9f9f9; }

        .badge-waktu { 
            background: #e1f5fe; 
            color: #0288d1; 
            padding: 6px 10px; 
            border-radius: 6px; 
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }

        .text-benua {
            color: #27ae60;
            font-weight: bold;
            font-size: 15px;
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
            <a href="log_belajar.php" class="active"><i class="fas fa-history"></i> Log Belajar</a>
            <a href="log_soal.php"><i class="fas fa-trophy"></i> Log Mode Soal</a>
        </div>
        <div class="logout-container">
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Keluar Sistem</a>
        </div>
    </div>

    <div class="content">
        <h2 class="page-title">Pantauan Log Mode Belajar</h2>
        <p class="page-desc">Pantau secara <i>real-time</i> riwayat interaksi siswa dengan globe saat mengeksplorasi materi benua. Data ini dikirim otomatis oleh sensor Raspberry Pi.</p>
        
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-clipboard-list"></i> Daftar Riwayat Interaksi</h3>
                <a href="log_belajar.php?bersihkan=true" class="btn-danger" onclick="return confirm('Peringatan! Ini akan menghapus SEMUA riwayat mode belajar. Apakah Anda yakin?')"><i class="fas fa-trash-alt"></i> Bersihkan Semua Log</a>
            </div>

            <table>
                <tr>
                    <th width="5%">No</th>
                    <th width="20%"><i class="far fa-clock"></i> Waktu Akses</th>
                    <th width="25%">Nama Siswa</th>
                    <th width="15%">Kelas</th>
                    <th width="35%">Aktivitas</th>
                </tr>
                <?php
                // Query JOIN 3 Tabel untuk mengambil data log secara utuh
                // Menampilkan dari yang paling terbaru (DESC)
                $sql = "SELECT 
                            l.waktu_akses, 
                            s.nama_siswa, 
                            s.kelas, 
                            b.nama_benua 
                        FROM tb_log_belajar l
                        JOIN tb_siswa s ON l.rfid_tag = s.rfid_tag
                        JOIN tb_materi_benua b ON l.id_benua = b.id_benua
                        ORDER BY l.waktu_akses DESC";
                
                $query = mysqli_query($conn, $sql);
                $no = 1;
                
                // Cek apakah ada data
                if(mysqli_num_rows($query) > 0) {
                    while ($row = mysqli_fetch_assoc($query)) {
                        // Format waktu agar lebih mudah dibaca (Contoh: 25 Oct 2025, 14:30:00)
                        $waktu = date('d M Y, H:i:s', strtotime($row['waktu_akses']));

                        echo "<tr>
                            <td>{$no}</td>
                            <td><span class='badge-waktu'>{$waktu}</span></td>
                            <td><strong style='color:#2c3e50;'>{$row['nama_siswa']}</strong></td>
                            <td>{$row['kelas']}</td>
                            <td>Menyentuh Benua <span class='text-benua'>{$row['nama_benua']}</span></td>
                        </tr>";
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='5' style='text-align:center; padding: 30px; color:#7f8c8d; font-style:italic;'>Belum ada aktivitas mode belajar yang tercatat di dalam sistem.</td></tr>";
                }
                ?>
            </table>
        </div>
    </div>
</body>
</html>
