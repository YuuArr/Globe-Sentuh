<?php
session_start();
include 'koneksi.php';

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['login'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = mysqli_prepare($conn, "SELECT * FROM tb_guru WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($data) {
        // Passwords are stored as password_hash() hashes
        if (password_verify($password, $data['password'])) {
            session_regenerate_id(true);
            $_SESSION['login'] = true;
            $_SESSION['id_guru'] = $data['id_guru'];
            $_SESSION['nama_guru'] = $data['nama_guru'];
            $_SESSION['role'] = $data['role'];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Username tidak terdaftar!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Smart Globe</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0;
            color: #333;
        }
        
        .login-box { 
            background: #ffffff; 
            padding: 40px 30px; 
            border-radius: 12px; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.1); 
            width: 100%;
            max-width: 350px; 
            text-align: center;
        }

        .login-header h2 {
            margin: 0;
            color: #2c3e50;
            font-size: 24px;
            font-weight: 700;
        }

        .login-header p {
            color: #7f8c8d;
            font-size: 14px;
            margin-top: 5px;
            margin-bottom: 25px;
        }

        .input-group {
            text-align: left;
            margin-bottom: 15px;
        }

        .input-group input { 
            width: 100%; 
            padding: 12px 15px; 
            margin-top: 5px; 
            box-sizing: border-box; 
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .input-group input:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 8px rgba(52, 152, 219, 0.2);
        }

        button { 
            width: 100%; 
            padding: 12px; 
            background: #3498db; 
            color: white; 
            border: none; 
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer; 
            transition: background 0.3s ease, transform 0.1s ease;
            margin-top: 10px;
        }

        button:hover { 
            background: #2980b9; 
        }

        button:active {
            transform: scale(0.98);
        }

        .error { 
            background: #fee2e2;
            color: #dc2626; 
            padding: 10px;
            border-radius: 6px;
            font-size: 13px; 
            margin-bottom: 20px;
            border: 1px solid #f87171;
        }

        .icon-globe {
            font-size: 45px;
            margin-bottom: 15px;
            color: #3498db; /* Memberikan warna biru pada ikon */
        }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="icon-globe"><i class="fas fa-globe-americas"></i></div>
        <div class="login-header">
            <h2>Smart Globe</h2>
            <p>Panel Admin & Guru</p>
        </div>
        
        <?php if($error) echo "<div class='error'>$error</div>"; ?>
        
        <form method="POST">
            <div class="input-group">
                <input type="text" name="username" placeholder="Username" required autocomplete="off">
            </div>
            <div class="input-group">
                <input type="password" name="password" placeholder="Password" required>
            </div>
            <button type="submit" name="login">Masuk Sistem</button>
        </form>
    </div>
</body>
</html>
