<?php
session_start();
include 'koneksi.php';

// Pastikan sudah login
if (!isset($_SESSION['login'])) { 
    header("Location: login.php"); 
    exit; 
}

// PROTEKSI HALAMAN: Hanya 'admin' yang boleh mengakses halaman ini
if ($_SESSION['role'] != 'admin') {
    echo "<script>alert('Akses Ditolak! Hanya Admin yang dapat mengakses halaman Kelola Akun Guru.'); window.location='dashboard.php';</script>";
    exit;
}

// Logika Tambah Data Guru
if (isset($_POST['tambah'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']); 
    $role = mysqli_real_escape_string($conn, $_POST['role']); 

    // Cek apakah username sudah digunakan
    $cek_user = mysqli_query($conn, "SELECT * FROM tb_guru WHERE username = '$username'");
    if (mysqli_num_rows($cek_user) > 0) {
        echo "<script>alert('Gagal! Username sudah terdaftar. Silakan gunakan username lain.');</script>";
    } else {
        $query = mysqli_query($conn, "INSERT INTO tb_guru (nama_guru, username, password, role) VALUES ('$nama', '$username', '$password', '$role')");
        if($query) {
            echo "<script>alert('Data guru berhasil ditambahkan!'); window.location='guru.php';</script>";
        } else {
            echo "<script>alert('Gagal menambahkan data guru!');</script>";
        }
    }
}

// Logika Hapus Data Guru
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    
    // Proteksi: Jangan biarkan admin menghapus akunnya sendiri
    if ($id_hapus == $_SESSION['id_guru']) {
        echo "<script>alert('Akses ditolak! Anda tidak dapat menghapus akun Anda sendiri.'); window.location='guru.php';</script>";
    } else {
        mysqli_query($conn, "DELETE FROM tb_guru WHERE id_guru = $id_hapus");
        echo "<script>window.location='guru.php';</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Guru - Smart Globe</title>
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

        /* --- STYLING FORM (GRID 2 KOLOM) --- */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            align-items: start;
        }

        .input-group { margin-bottom: 0; }
        .input-group label { display: block; margin-bottom: 6px; font-weight: 600; color: #34495e; font-size: 14px;}
        .input-group input, .input-group select { 
            width: 100%; 
            padding: 10px 15px; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            font-size: 14px; 
            box-sizing: border-box;
            transition: border-color 0.3s ease;
            font-family: inherit;
        }
        .input-group input:focus, .input-group select:focus { border-color: #3498db; outline: none; }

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
        }
        .btn-submit:hover { background: #2980b9; }

        @media (max-width: 900px) {
            .form-grid { grid-template-columns: 1fr; }
        }

        /* --- STYLING TABLE --- */
        table { width: 100%; border-collapse: collapse; } 
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee;} 
        th { background: #f8f9fa; color: #2c3e50; font-weight: 600;} 
        tr:hover { background-color: #fcfcfc; }
        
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
        
        .badge-admin { background: #2ecc71; color: white; padding: 5px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .badge-user { background: #f39c12; color: white; padding: 5px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .badge-anda { background: #3498db; color: white; padding: 5px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; }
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
            <!-- Menu Data Guru hanya muncul untuk Admin -->
            <?php if($_SESSION['role'] == 'admin'): ?>
            <a href="guru.php" class="active"><i class="fas fa-chalkboard-teacher"></i> Data Guru</a>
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
        <h2 class="page-title">Kelola Akun Guru & Akses</h2>
        <p class="page-desc">Tambahkan akun pengajar baru dan tentukan hak akses mereka (Admin/User).</p>
        
        <div class="card">
            <form method="POST">
                <h3><i class="fas fa-user-shield"></i> Tambah Akun Baru</h3>
                
                <div class="form-grid">
                    <div class="input-group">
                        <label>Nama Lengkap Guru</label>
                        <input type="text" name="nama" placeholder="Masukkan nama..." required autocomplete="off">
                    </div>
                    <div class="input-group">
                        <label>Username (Untuk Login)</label>
                        <input type="text" name="username" placeholder="Buat username unik..." required autocomplete="off">
                    </div>
                    <div class="input-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Buat kata sandi..." required>
                    </div>
                    <div class="input-group">
                        <label>Hak Akses (Role)</label>
                        <select name="role" required>
                            <option value="user">User (Guru Biasa)</option>
                            <option value="admin">Admin (Akses Penuh)</option>
                        </select>
                    </div>
                </div>
                
                <div style="margin-top: 20px;">
                    <button type="submit" name="tambah" class="btn-submit" style="width: auto; padding: 10px 30px;"><i class="fas fa-save"></i> Simpan Data Akun</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h3><i class="fas fa-users-cog"></i> Daftar Akun Sistem</h3>
            <table>
                <tr>
                    <th width="5%">No</th>
                    <th width="35%">Nama Guru</th>
                    <th width="25%">Username</th>
                    <th width="15%">Hak Akses</th>
                    <th width="20%">Aksi</th>
                </tr>
                <?php
                $query = mysqli_query($conn, "SELECT * FROM tb_guru ORDER BY id_guru DESC");
                $no = 1;
                while ($row = mysqli_fetch_assoc($query)) {
                    echo "<tr>
                        <td>{$no}</td>
                        <td><strong>{$row['nama_guru']}</strong></td>
                        <td><code>{$row['username']}</code></td>
                        <td>";
                        
                    // Menampilkan Badge Hak Akses
                    if ($row['role'] == 'admin') {
                        echo "<span class='badge-admin'><i class='fas fa-user-shield'></i> Admin</span>";
                    } else {
                        echo "<span class='badge-user'><i class='fas fa-user'></i> User</span>";
                    }

                    echo "</td><td>";
                    
                    // Aksi Hapus / Penanda Akun Sendiri
                    if ($row['id_guru'] == $_SESSION['id_guru']) {
                        echo "<span class='badge-anda'><i class='fas fa-check-circle'></i> Akun Anda</span>";
                    } else {
                        echo "<a href='guru.php?hapus={$row['id_guru']}' class='btn-hapus' onclick='return confirm(\"Yakin ingin menghapus akun ini?\")'><i class='fas fa-trash-alt'></i> Hapus</a>";
                    }
                    
                    echo "</td></tr>";
                    $no++;
                }
                ?>
            </table>
        </div>
    </div>
</body>
</html>
