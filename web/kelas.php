<?php
session_start();
include 'koneksi.php';

// Pastikan sudah login
if (!isset($_SESSION['login'])) { 
    header("Location: login.php"); 
    exit; 
}

// Logika Tambah Data Kelas
if (isset($_POST['tambah'])) {
    $nama_kelas = mysqli_real_escape_string($conn, strtoupper($_POST['nama_kelas'])); // Auto huruf besar

    // Cek apakah kelas sudah ada
    $cek_kelas = mysqli_query($conn, "SELECT * FROM tb_kelas WHERE nama_kelas = '$nama_kelas'");
    if (mysqli_num_rows($cek_kelas) > 0) {
        echo "<script>alert('Gagal! Kelas tersebut sudah dibuat.');</script>";
    } else {
        $query = mysqli_query($conn, "INSERT INTO tb_kelas (nama_kelas) VALUES ('$nama_kelas')");
        if($query) {
            echo "<script>alert('Kelas baru berhasil ditambahkan!'); window.location='kelas.php';</script>";
        } else {
            echo "<script>alert('Gagal menambahkan kelas!');</script>";
        }
    }
}

// Logika Hapus Data Kelas
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM tb_kelas WHERE id_kelas = $id_hapus");
    echo "<script>window.location='kelas.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kelas - Smart Globe</title>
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
        p.page-desc { color: #7f8c8d; margin-bottom: 25px; }

        .card { 
            background: #fff; 
            padding: 25px; 
            border-radius: 10px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
            margin-bottom: 30px;
        }

        .card h3 { margin-top: 0; color: #34495e; border-bottom: 2px solid #f1f2f6; padding-bottom: 10px; margin-bottom: 20px;}
        .card h3 i { color: #3498db; margin-right: 8px; }

        /* --- STYLING FORM (GRID) --- */
        .form-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
            align-items: end;
        }

        .input-group { margin-bottom: 0; }
        .input-group label { display: block; margin-bottom: 6px; font-weight: 600; color: #34495e; font-size: 14px;}
        .input-group input { 
            width: 100%; 
            padding: 10px 15px; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            font-size: 14px; 
            box-sizing: border-box;
            transition: border-color 0.3s ease;
            font-family: inherit;
        }
        .input-group input:focus { border-color: #3498db; outline: none; }

        .btn-submit { 
            background: #3498db; 
            color: white; 
            padding: 11px 20px; 
            border: none; 
            cursor: pointer; 
            border-radius: 6px; 
            font-size: 14px; 
            font-weight: 600; 
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 40px;
            width: 100%;
        }
        .btn-submit:hover { background: #2980b9; }

        /* --- STYLING TABLE --- */
        table { width: 100%; border-collapse: collapse; } 
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee;} 
        th { background: #f8f9fa; color: #2c3e50; font-weight: 600;} 
        tr:hover { background-color: #fcfcfc; }
        
        .action-buttons { display: flex; gap: 10px; }
        
        .btn-detail { 
            background: #2ecc71; 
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
        .btn-detail:hover { background: #27ae60; }
        
        .btn-rapor { 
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
        .btn-rapor:hover { background: #2980b9; }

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
        
        .badge-count { background: #e1f5fe; color: #0288d1; padding: 4px 10px; border-radius: 12px; font-size: 13px; font-weight: bold; }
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
            <a href="kelas.php" class="active"><i class="fas fa-school"></i> Data Kelas</a>
            
            <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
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
        // MODE 1: LIHAT ANGGOTA KELAS (DETAIL)
        // ==============================================================
        if (isset($_GET['detail'])): 
            $nama_kelas_detail = mysqli_real_escape_string($conn, $_GET['detail']);
        ?>
            <a href="kelas.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Data Kelas</a>
            
            <div class="card">
                <h3><i class="fas fa-users"></i> Daftar Anggota Kelas: <?= $nama_kelas_detail ?></h3>
                <table>
                    <tr>
                        <th width="5%">No</th>
                        <th width="20%">RFID Tag</th>
                        <th width="20%">NIS</th>
                        <th width="35%">Nama Siswa</th>
                        <th width="20%">Aksi</th>
                    </tr>
                    <?php
                    $sql_siswa = "SELECT * FROM tb_siswa WHERE kelas = '$nama_kelas_detail' ORDER BY nama_siswa ASC";
                    $q_siswa = mysqli_query($conn, $sql_siswa);
                    $no = 1;

                    if (mysqli_num_rows($q_siswa) > 0) {
                        while($s = mysqli_fetch_assoc($q_siswa)) {
                            echo "<tr>
                                <td>{$no}</td>
                                <td><code style='color:#2980b9; font-weight:bold;'>{$s['rfid_tag']}</code></td>
                                <td>{$s['nis']}</td>
                                <td><strong>{$s['nama_siswa']}</strong></td>
                                <td>
                                    <a href='siswa.php?detail={$s['rfid_tag']}' class='btn-rapor' title='Lihat log belajar dan nilai kuis'><i class='fas fa-chart-pie'></i> Rapor Siswa</a>
                                </td>
                            </tr>";
                            $no++;
                        }
                    } else {
                        echo "<tr><td colspan='5' style='text-align:center; color:#7f8c8d; font-style:italic;'>Belum ada siswa yang terdaftar di kelas ini.</td></tr>";
                    }
                    ?>
                </table>
            </div>

        <?php 
        // ==============================================================
        // MODE 2: TAMPILAN MANAJEMEN KELAS UTAMA (DEFAULT)
        // ==============================================================
        else: 
        ?>
            <h2 class="page-title">Kelola Data Kelas</h2>
            <p class="page-desc">Tambahkan tingkatan kelas baru dan pantau jumlah serta daftar siswa yang terdaftar di dalamnya.</p>
            
            <div class="card">
                <form method="POST">
                    <h3><i class="fas fa-plus-circle"></i> Tambah Kelas Baru</h3>
                    <div class="form-grid">
                        <div class="input-group">
                            <label>Nama Kelas</label>
                            <input type="text" name="nama_kelas" placeholder="Contoh: 6A, 6B, 5C..." required autocomplete="off">
                        </div>
                        <div>
                            <button type="submit" name="tambah" class="btn-submit"><i class="fas fa-save"></i> Simpan Kelas</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <h3><i class="fas fa-layer-group"></i> Daftar Kelas Terdaftar</h3>
                <table>
                    <tr>
                        <th width="10%">No</th>
                        <th width="45%">Nama Kelas</th>
                        <th width="25%">Total Siswa</th>
                        <th width="20%">Aksi</th>
                    </tr>
                    <?php
                    $query = mysqli_query($conn, "SELECT * FROM tb_kelas ORDER BY nama_kelas ASC");
                    $no = 1;
                    
                    if(mysqli_num_rows($query) > 0) {
                        while ($row = mysqli_fetch_assoc($query)) {
                            // Hitung jumlah siswa di kelas ini secara dinamis
                            $n_kelas = $row['nama_kelas'];
                            $hitung_siswa = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tb_siswa WHERE kelas = '$n_kelas'"));

                            echo "<tr>
                                <td>{$no}</td>
                                <td><strong style='font-size:16px; color:#2c3e50;'>Kelas {$row['nama_kelas']}</strong></td>
                                <td><span class='badge-count'>{$hitung_siswa} Siswa</span></td>
                                <td>
                                    <div class='action-buttons'>
                                        <a href='kelas.php?detail={$row['nama_kelas']}' class='btn-detail'><i class='fas fa-search'></i> Anggota</a>
                                        <a href='kelas.php?hapus={$row['id_kelas']}' onclick='return confirm(\"Hapus kelas {$row['nama_kelas']}? Langkah ini tidak akan menghapus data siswanya.\")' class='btn-hapus'><i class='fas fa-trash-alt'></i> Hapus</a>
                                    </div>
                                </td>
                            </tr>";
                            $no++;
                        }
                    } else {
                        echo "<tr><td colspan='4' style='text-align:center; color:#7f8c8d; font-style:italic;'>Belum ada data kelas.</td></tr>";
                    }
                    ?>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
