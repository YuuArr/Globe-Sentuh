<?php
session_start();
include 'koneksi.php';

// Pastikan sudah login
if (!isset($_SESSION['login'])) { 
    header("Location: login.php"); 
    exit; 
}

// Inisialisasi variabel untuk mode Edit
$id_edit = '';
$nama_edit = '';
$sensor_edit = '';
$led_edit = '';
$deskripsi_edit = '';
$mode_edit = false;

// 1. Menangkap data saat tombol Edit diklik
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $mode_edit = true;
    
    $ambil_data = mysqli_query($conn, "SELECT * FROM tb_materi_benua WHERE id_benua = $id_edit");
    if (mysqli_num_rows($ambil_data) > 0) {
        $row_edit = mysqli_fetch_assoc($ambil_data);
        $nama_edit = $row_edit['nama_benua'];
        $sensor_edit = $row_edit['pin_sensor'];
        $led_edit = $row_edit['pin_led'];
        $deskripsi_edit = $row_edit['deskripsi'];
    }
}

// 2. Logika Simpan Perubahan (Update)
if (isset($_POST['update'])) {
    $id_benua = (int)$_POST['id_benua'];
    // Nama, PIN Sensor, dan PIN LED tidak lagi diambil dari POST karena statusnya readonly
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);

    // Kueri update hanya mengubah kolom deskripsi saja
    $query = mysqli_query($conn, "UPDATE tb_materi_benua SET deskripsi='$deskripsi' WHERE id_benua=$id_benua");
    
    if($query) {
        echo "<script>alert('Materi benua berhasil diperbarui!'); window.location='materi.php';</script>";
    } else {
        echo "<script>alert('Gagal memperbarui materi!');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi Benua - Smart Globe</title>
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

        .card h3 { margin-top: 0; color: #34495e; border-bottom: 2px solid #f1f2f6; padding-bottom: 10px; margin-bottom: 20px;}
        .card h3 i { color: #3498db; margin-right: 8px; }

        /* --- STYLING FORM EDIT --- */
        .edit-form-card {
            border-left: 5px solid #f39c12;
            background-color: #fffdf8;
        }
        
        .input-group { margin-bottom: 15px; }
        .input-group label { display: block; margin-bottom: 6px; font-weight: 600; color: #34495e; font-size: 14px;}
        .input-group input { 
            width: 100%; 
            max-width: 400px;
            padding: 10px 15px; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            font-size: 14px; 
            box-sizing: border-box;
            transition: border-color 0.3s ease;
            font-family: inherit;
        }
        
        /* Tambahan styling untuk input readonly */
        .input-group input[readonly] {
            background-color: #e9ecef;
            color: #6c757d;
            cursor: not-allowed;
            border-color: #ced4da;
        }
        
        .input-group textarea { 
            width: 100%; 
            max-width: 800px; 
            height: 200px; 
            padding: 15px;
            border: 1px solid #ddd; 
            border-radius: 6px; 
            box-sizing: border-box;
            font-family: 'Courier New', Courier, monospace; 
            font-size: 14px;
            line-height: 1.6;
            resize: vertical;
        }

        .input-group input:not([readonly]):focus, .input-group textarea:focus { border-color: #3498db; outline: none; }

        .btn-update { 
            background: #f39c12; 
            color: white; 
            padding: 12px 20px; 
            border: none; 
            cursor: pointer; 
            border-radius: 6px; 
            font-size: 15px; 
            font-weight: 600; 
            margin-top: 10px; 
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-update:hover { background: #e67e22; }
        
        .btn-cancel { 
            background: #95a5a6; 
            color: white; 
            padding: 11px 20px; 
            text-decoration: none; 
            border-radius: 6px; 
            margin-left: 10px; 
            font-size: 14px; 
            font-weight: 600; 
            transition: background 0.3s;
        }
        .btn-cancel:hover { background: #7f8c8d; }

        /* --- STYLING TABLE --- */
        table { width: 100%; border-collapse: collapse; } 
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; vertical-align: top;} 
        th { background: #f8f9fa; color: #2c3e50; font-weight: 600;} 
        tr:hover { background-color: #f9f9f9; }
        
        .pin-badge {
            background-color: #e1f5fe;
            color: #0288d1;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: bold;
            display: inline-block;
            margin-bottom: 4px;
        }
        
        .pin-badge-led {
            background-color: #fff3e0;
            color: #f57c00;
        }

        .text-truncate { 
            max-width: 500px; 
            display: -webkit-box; 
            -webkit-line-clamp: 3; 
            -webkit-box-orient: vertical; 
            overflow: hidden; 
            text-overflow: ellipsis; 
            color: #555;
            line-height: 1.5;
        }

        .btn-edit { 
            color: white; 
            background: #3498db; 
            padding: 8px 15px; 
            text-decoration: none; 
            border-radius: 4px; 
            font-size: 13px; 
            font-weight: bold; 
            transition: background 0.3s; 
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-edit:hover { background: #2980b9; }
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
            <a href="materi.php" class="active"><i class="fas fa-book-open"></i> Materi Benua</a>
            <a href="soal.php"><i class="fas fa-tasks"></i> Bank Soal</a>
            <a href="log_belajar.php"><i class="fas fa-history"></i> Log Belajar</a>
            <a href="log_soal.php"><i class="fas fa-trophy"></i> Log Mode Soal</a>
        </div>
        <div class="logout-container">
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Keluar Sistem</a>
        </div>
    </div>

    <div class="content">
        <h2 class="page-title">Kelola Materi Globe</h2>
        <p class="page-desc">Konfigurasi perangkat keras (Nama, PIN Sensor, PIN LED) telah dikunci untuk mencegah kerusakan sistem pembacaan pada Raspberry Pi. Anda hanya dapat mengubah Teks Materi yang akan dibacakan oleh sistem TTS.</p>
        
        <?php if($mode_edit): ?>
        <div class="card edit-form-card">
            <form method="POST">
                <h3><i class="fas fa-edit"></i> Edit Materi: <?= $nama_edit ?></h3>
                <input type="hidden" name="id_benua" value="<?= $id_edit ?>">

                <div class="input-group">
                    <label>Nama Benua (Terkunci)</label>
                    <input type="text" name="nama_benua" value="<?= $nama_edit ?>" readonly>
                </div>
                
                <div style="display: flex; gap: 20px; max-width: 400px;">
                    <div class="input-group" style="flex: 1;">
                        <label>Pin GPIO Sensor (Terkunci)</label>
                        <input type="number" name="pin_sensor" value="<?= $sensor_edit ?>" readonly>
                    </div>
                    <div class="input-group" style="flex: 1;">
                        <label>Pin GPIO LED (Terkunci)</label>
                        <input type="number" name="pin_led" value="<?= $led_edit ?>" readonly>
                    </div>
                </div>

                <div class="input-group">
                    <label>Teks Materi (Sistem TTS akan membacakan persis seperti ini)</label>
                    <textarea name="deskripsi" required><?= $deskripsi_edit ?></textarea>
                </div>
                
                <button type="submit" name="update" class="btn-update"><i class="fas fa-save"></i> Simpan Perubahan</button>
                <a href="materi.php" class="btn-cancel">Batal</a>
            </form>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3><i class="fas fa-globe-asia"></i> Daftar Materi Benua</h3>
            <table>
                <tr>
                    <th width="12%">Benua</th>
                    <th width="15%">Konfigurasi Hardware</th>
                    <th width="60%">Pratinjau Teks (Suara TTS)</th>
                    <th width="13%">Aksi</th>
                </tr>
                <?php
                $query = mysqli_query($conn, "SELECT * FROM tb_materi_benua ORDER BY id_benua ASC");
                while ($row = mysqli_fetch_assoc($query)) {
                    // Menggunakan kutipan tunggal (single quotes) untuk class font awesome agar tidak error saat di-echo
                    echo "<tr>
                        <td><strong style='font-size: 16px; color: #2c3e50;'>{$row['nama_benua']}</strong></td>
                        <td>
                            <span class='pin-badge'><i class='fas fa-microchip'></i> GPIO {$row['pin_sensor']}</span><br>
                            <span class='pin-badge pin-badge-led'><i class='fas fa-lightbulb'></i> GPIO {$row['pin_led']}</span>
                        </td>
                        <td><div class='text-truncate'>{$row['deskripsi']}</div></td>
                        <td>
                            <a href='materi.php?edit={$row['id_benua']}' class='btn-edit'><i class='fas fa-edit'></i> Edit</a>
                        </td>
                    </tr>";
                }
                ?>
            </table>
        </div>
    </div>
</body>
</html>
