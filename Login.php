<?php
session_start();
require_once 'User.php';
$user = new User();
$error = "";

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $login_result = $user->loginMultiRole($username, $password);
    if ($login_result) {
        if ($login_result['role'] === 'admin') {
            $_SESSION['admin'] = $login_result['username'];
            $_SESSION['role'] = 'admin';
            header("Location: index.php");
            exit;
        } elseif ($login_result['role'] === 'guru') {
            $_SESSION['guru_id'] = $login_result['id'];
            $_SESSION['guru_nama'] = $login_result['nama'];
            $_SESSION['guru_nip'] = $login_result['nip'];
            $_SESSION['role'] = 'guru';
            header("Location: dashboard_guru.php");
            exit;
        }
    } else {
        $error = "Username/NIP atau Password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login — E-GURU</title>
    <link rel="stylesheet" href="style.css"> </head>
<body class="login-body">
    <div class="login-container">
        <h2>🏫 Login E-GURU</h2>
        <p style="color: var(--text-muted); font-size: 12px; margin-bottom: 20px;">Silakan masuk menggunakan akun Admin atau NIP Anda sebagai Guru.</p>
        <?php if ($error) echo "<div class='error'>$error</div>"; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username / NIP" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Masuk</button>
        </form>
    </div>
</body>
</html>