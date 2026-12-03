<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) { 
    header("Location: login.php"); 
    exit; 
}

// Inisialisasi variabel untuk mode Edit
$id_edit = '';
$id_benua_edit = '';
$kesulitan_edit = '';
$tipe_edit = '';
$teks_edit = '';
$kunci_edit = '';
$led_soal_edit = 'on'; // Default on
$mode_edit = false;

// 1. Tangkap parameter edit
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $mode_edit = true;
    
    $ambil_data = mysqli_query($conn, "SELECT * FROM tb_soal WHERE id_soal = $id_edit");
    if (mysqli_num_rows($ambil_data) > 0) {
        $row_edit = mysqli_fetch_assoc($ambil_data);
        $id_benua_edit = $row_edit['id_benua'];
        $kesulitan_edit = $row_edit['tingkat_kesulitan'];
        $tipe_edit = $row_edit['tipe_jawaban'];
        $teks_edit = $row_edit['teks_soal'];
        $kunci_edit = $row_edit['kunci_jawaban_suara'];
        $led_soal_edit = $row_edit['status_led'];
    }
}

// 2. Logika Tambah Soal
if (isset($_POST['tambah'])) {
    $id_benua = (int)$_POST['id_benua'];
    $kesulitan = (int)$_POST['tingkat_kesulitan'];
    $tipe = mysqli_real_escape_string($conn, $_POST['tipe_jawaban']);
    $teks = mysqli_real_escape_string($conn, $_POST['teks_soal']);
    $status_led = mysqli_real_escape_string($conn, $_POST['status_led']);
    $kunci = ($tipe == 'suara') ? "'" . mysqli_real_escape_string($conn, strtolower($_POST['kunci_jawaban_suara'])) . "'" : "NULL";

    $query = mysqli_query($conn, "INSERT INTO tb_soal (id_benua, tingkat_kesulitan, tipe_jawaban, teks_soal, kunci_jawaban_suara, status_led) VALUES ($id_benua, $kesulitan, '$tipe', '$teks', $kunci, '$status_led')");
    if($query) {
        echo "<script>alert('Soal berhasil ditambahkan!'); window.location='soal.php';</script>";
    }
}

// 3. Logika Simpan Perubahan (Edit)
if (isset($_POST['update'])) {
    $id_soal = (int)$_POST['id_soal'];
    $id_benua = (int)$_POST['id_benua'];
    $kesulitan = (int)$_POST['tingkat_kesulitan'];
    $tipe = mysqli_real_escape_string($conn, $_POST['tipe_jawaban']);
    $teks = mysqli_real_escape_string($conn, $_POST['teks_soal']);
    $status_led = mysqli_real_escape_string($conn, $_POST['status_led']);
    $kunci = ($tipe == 'suara') ? "'" . mysqli_real_escape_string($conn, strtolower($_POST['kunci_jawaban_suara'])) . "'" : "NULL";

    $query = mysqli_query($conn, "UPDATE tb_soal SET id_benua=$id_benua, tingkat_kesulitan=$kesulitan, tipe_jawaban='$tipe', teks_soal='$teks', kunci_jawaban_suara=$kunci, status_led='$status_led' WHERE id_soal=$id_soal");
    if($query) {
        echo "<script>alert('Soal berhasil diperbarui!'); window.location='soal.php';</script>";
    }
}

// 4. Logika Hapus Soal
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM tb_soal WHERE id_soal = $id_hapus");
    echo "<script>window.location='soal.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Soal - Smart Globe</title>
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

        /* --- STYLING FORM --- */
        .edit-form-card { border-left: 5px solid #f39c12; background-color: #fffdf8; }
        
        .input-group { margin-bottom: 15px; }
        .input-group label { display: block; margin-bottom: 6px; font-weight: 600; color: #34495e; font-size: 14px;}
        .input-group input, .input-group select, .input-group textarea { 
            width: 100%; 
            padding: 10px 15px; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            font-size: 14px; 
            box-sizing: border-box;
            transition: border-color 0.3s ease;
            font-family: inherit;
        }
        .input-group textarea { height: 80px; resize: vertical; }
        .input-group input:focus, .input-group select:focus, .input-group textarea:focus { border-color: #3498db; outline: none; }
        .input-group small { display: block; margin-top: 5px; color: #95a5a6; font-size: 12px;}

        .btn-submit { background: #2ecc71; color: white; padding: 12px 20px; border: none; cursor: pointer; border-radius: 6px; font-size: 15px; font-weight: 600; transition: background 0.3s; display: inline-flex; align-items: center; gap: 8px;}
        .btn-submit:hover { background: #27ae60; }
        .btn-update { background: #f39c12; color: white; padding: 12px 20px; border: none; cursor: pointer; border-radius: 6px; font-size: 15px; font-weight: 600; transition: background 0.3s; display: inline-flex; align-items: center; gap: 8px;}
        .btn-update:hover { background: #e67e22; }
        .btn-cancel { background: #95a5a6; color: white; padding: 11px 20px; text-decoration: none; border-radius: 6px; margin-left: 10px; font-size: 14px; font-weight: 600; transition: background 0.3s;}
        .btn-cancel:hover { background: #7f8c8d; }

        /* --- STYLING TABLE & BADGES --- */
        table { width: 100%; border-collapse: collapse; } 
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; vertical-align: top;} 
        th { background: #f8f9fa; color: #2c3e50; font-weight: 600;} 
        tr:hover { background-color: #f9f9f9; }

        .badge { padding: 5px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; color: white; display: inline-block; white-space: nowrap;}
        .bg-mudah { background: #2ecc71; } 
        .bg-sedang { background: #f1c40f; color: #8a6d3b;} 
        .bg-sulit { background: #e74c3c; }

        .badge-tipe { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; background: #e1f5fe; color: #0288d1; border: 1px solid #b3e5fc; display: inline-block; white-space: nowrap;}
        .badge-tipe.suara { background: #f3e5f5; color: #7b1fa2; border-color: #e1bee7;}
        
        /* Badge LED baru */
        .badge-led { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; background: #fff3e0; color: #e67e22; border: 1px solid #ffe0b2; display: inline-block;}
        .badge-led.off { background: #f5f5f5; color: #9e9e9e; border-color: #e0e0e0; }

        .btn-edit { color: #f39c12; text-decoration: none; font-weight: bold; margin-right: 10px; display: inline-flex; align-items: center; gap: 4px;}
        .btn-edit:hover { text-decoration: underline; }
        .btn-hapus { color: #e74c3c; text-decoration: none; font-weight: bold; display: inline-flex; align-items: center; gap: 4px;}
        .btn-hapus:hover { text-decoration: underline; }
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
            <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
            <a href="guru.php"><i class="fas fa-chalkboard-teacher"></i> Data Guru</a>
            <?php endif; ?>
            <a href="materi.php"><i class="fas fa-book-open"></i> Materi Benua</a>
            <a href="soal.php" class="active"><i class="fas fa-tasks"></i> Bank Soal</a>
            <a href="log_belajar.php"><i class="fas fa-history"></i> Log Belajar</a>
            <a href="log_soal.php"><i class="fas fa-trophy"></i> Log Mode Soal</a>
        </div>
        <div class="logout-container">
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Keluar Sistem</a>
        </div>
    </div>

    <div class="content">
        <h2 class="page-title">Kelola Bank Soal Adaptif</h2>
        <p class="page-desc">Tambahkan atau ubah soal. Sistem kuis adaptif akan mengalirkan tingkat kesulitan otomatis berdasarkan respons siswa.</p>
        
        <div class="card <?= $mode_edit ? 'edit-form-card' : '' ?>">
            <form method="POST">
                <h3>
                    <?php if($mode_edit): ?>
                        <i class="fas fa-edit"></i> Edit Soal
                    <?php else: ?>
                        <i class="fas fa-plus-circle"></i> Tambah Soal Baru
                    <?php endif; ?>
                </h3>
                
                <?php if($mode_edit): ?>
                    <input type="hidden" name="id_soal" value="<?= $id_edit ?>">
                <?php endif; ?>

                <div class="input-group">
                    <label>Teks Pertanyaan (Akan dibacakan oleh TTS)</label>
                    <textarea name="teks_soal" placeholder="Tuliskan pertanyaan di sini..." required><?= $teks_edit ?></textarea>
                </div>

                <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                    <div class="input-group" style="flex: 1; min-width: 200px;">
                        <label>Target Benua (Kunci Jawaban Sentuh)</label>
                        <select name="id_benua" required>
                            <option value="">-- Pilih Benua --</option>
                            <?php
                            $q_benua = mysqli_query($conn, "SELECT id_benua, nama_benua FROM tb_materi_benua");
                            while($b = mysqli_fetch_assoc($q_benua)){
                                $selected = ($b['id_benua'] == $id_benua_edit) ? 'selected' : '';
                                echo "<option value='{$b['id_benua']}' $selected>{$b['nama_benua']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="input-group" style="flex: 1; min-width: 200px;">
                        <label>Tingkat Kesulitan Awal</label>
                        <select name="tingkat_kesulitan" required>
                            <option value="1" <?= ($kesulitan_edit == 1) ? 'selected' : '' ?>>Level 1 - Mudah</option>
                            <option value="2" <?= ($kesulitan_edit == 2) ? 'selected' : '' ?>>Level 2 - Sedang</option>
                            <option value="3" <?= ($kesulitan_edit == 3) ? 'selected' : '' ?>>Level 3 - Sulit</option>
                        </select>
                    </div>

                    <div class="input-group" style="flex: 1; min-width: 200px;">
                        <label>Nyalakan Lampu LED Globe?</label>
                        <select name="status_led" required>
                            <option value="on" <?= ($led_soal_edit == 'on') ? 'selected' : '' ?>>Ya (Lampu Berkedip)</option>
                            <option value="off" <?= ($led_soal_edit == 'off') ? 'selected' : '' ?>>Tidak (Lampu Mati)</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 20px; flex-wrap: wrap; background: #f8f9fa; padding: 15px; border-radius: 6px; border: 1px dashed #ddd; margin-bottom: 20px;">
                    <div class="input-group" style="flex: 1; margin-bottom: 0;">
                        <label>Tipe Jawaban</label>
                        <select name="tipe_jawaban" id="pilih_tipe" onchange="aturFormKunci()" required>
                            <option value="sentuh" <?= ($tipe_edit == 'sentuh') ? 'selected' : '' ?>>Sentuh Sensor Globe</option>
                            <option value="suara" <?= ($tipe_edit == 'suara') ? 'selected' : '' ?>>Input Suara (Mic)</option>
                        </select>
                    </div>
                    
                    <div class="input-group" style="flex: 2; margin-bottom: 0;">
                        <label>Kunci Jawaban Suara</label>
                        <input type="text" name="kunci_jawaban_suara" id="input_kunci" value="<?= $kunci_edit ?>" placeholder="Wajib diisi jika tipe suara..." <?= ($tipe_edit != 'suara' && $mode_edit) ? 'disabled' : '' ?>>
                        <small>Gunakan huruf kecil. Contoh: asia (Kosongkan jika tipe jawaban sentuh).</small>
                    </div>
                </div>
                
                <?php if($mode_edit): ?>
                    <button type="submit" name="update" class="btn-update"><i class="fas fa-save"></i> Simpan Perubahan</button>
                    <a href="soal.php" class="btn-cancel">Batal</a>
                <?php else: ?>
                    <button type="submit" name="tambah" class="btn-submit"><i class="fas fa-plus"></i> Simpan Soal</button>
                <?php endif; ?>
            </form>
        </div>

        <div class="card">
            <h3><i class="fas fa-list-alt"></i> Daftar Keseluruhan Soal</h3>
            <table>
                <tr>
                    <th width="10%">Level</th>
                    <th width="12%">Target Benua</th>
                    <th width="33%">Teks Pertanyaan</th>
                    <th width="12%">Metode</th>
                    <th width="13%">Lampu LED</th>
                    <th width="10%">Kunci Suara</th>
                    <th width="10%">Aksi</th>
                </tr>
                <?php
                $sql = "SELECT s.*, b.nama_benua FROM tb_soal s JOIN tb_materi_benua b ON s.id_benua = b.id_benua ORDER BY s.tingkat_kesulitan ASC, s.id_soal DESC";
                $query = mysqli_query($conn, $sql);
                
                while ($row = mysqli_fetch_assoc($query)) {
                    if($row['tingkat_kesulitan'] == 1) { 
                        $badge = "<span class='badge bg-mudah'><i class='fas fa-star'></i> Mudah</span>"; 
                    }
                    elseif($row['tingkat_kesulitan'] == 2) { 
                        $badge = "<span class='badge bg-sedang'><i class='fas fa-star'></i><i class='fas fa-star'></i> Sedang</span>"; 
                    }
                    else { 
                        $badge = "<span class='badge bg-sulit'><i class='fas fa-star'></i><i class='fas fa-star'></i><i class='fas fa-star'></i> Sulit</span>"; 
                    }

                    if($row['tipe_jawaban'] == 'suara') {
                        $tipe_badge = "<span class='badge-tipe suara'><i class='fas fa-microphone'></i> Suara</span>";
                        $kunci = "<strong style='color:#8e44ad; font-style:italic;'>{$row['kunci_jawaban_suara']}</strong>";
                    } else {
                        $tipe_badge = "<span class='badge-tipe'><i class='fas fa-hand-pointer'></i> Sentuh</span>";
                        $kunci = "<span style='color:#ccc;'>-</span>";
                    }

                    // BADGE STATUS INDIKATOR LED BARU
                    if($row['status_led'] == 'off') {
                        $led_badge = "<span class='badge-led off'><i class='fas fa-lightbulb'></i> Mati</span>";
                    } else {
                        $led_badge = "<span class='badge-led'><i class='fas fa-lightbulb'></i> Berkedip</span>";
                    }

                    echo "<tr>
                        <td>{$badge}</td>
                        <td><strong>{$row['nama_benua']}</strong></td>
                        <td style='color:#555;'>{$row['teks_soal']}</td>
                        <td>{$tipe_badge}</td>
                        <td>{$led_badge}</td>
                        <td>{$kunci}</td>
                        <td>
                            <a href='soal.php?edit={$row['id_soal']}' class='btn-edit'><i class='fas fa-edit'></i> Edit</a><br><br>
                            <a href='soal.php?hapus={$row['id_soal']}' class='btn-hapus' onclick='return confirm(\"Yakin hapus soal ini?\")'><i class='fas fa-trash-alt'></i> Hapus</a>
                        </td>
                    </tr>";
                }
                ?>
            </table>
        </div>
    </div>

    <script>
        function aturFormKunci() {
            var tipe = document.getElementById("pilih_tipe").value;
            var kunci = document.getElementById("input_kunci");
            
            if (tipe === "sentuh") {
                kunci.value = "";
                kunci.disabled = true;
                kunci.required = false;
                kunci.style.backgroundColor = "#e9ecef";
            } else {
                kunci.disabled = false;
                kunci.required = true;
                kunci.style.backgroundColor = "#fff";
            }
        }
        window.onload = aturFormKunci;
    </script>
</body>
</html>
