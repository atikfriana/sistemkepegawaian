<?php
session_start();
include 'koneksi.php';

// kalau sudah login, langsung ke index
if (isset($_SESSION['user_id'])) {
  header("Location: index.php");
  exit;
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = trim($_POST['password'] ?? '');

  if ($username && $password) {
    // cek user berdasarkan username
    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
      $user = $res->fetch_assoc();

      // verifikasi password (bcrypt)
      if ($password === $user['password'] || password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header("Location: index.php");
        exit;
      } else {
        $error = "Password salah!";
      }
    } else {
      $error = "Username tidak ditemukan!";
    }
  } else {
    $error = "Isi semua kolom!";
  }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Login - Sistem Kepegawaian</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="login-container">
  <form class="login-box" method="post">
    <h2>Login Admin</h2>
    <?php if ($error): ?>
      <div class="alert"><?php echo $error; ?></div>
    <?php endif; ?>
    <div class="input-group">
      <label>Username</label>
      <input type="text" name="username" placeholder="Masukkan username" required>
    </div>
    <div class="input-group">
      <label>Password</label>
      <input type="password" name="password" placeholder="Masukkan password" required>
    </div>
    <button type="submit" class="submit">Masuk</button>
  </form>
</div>
</body>
</html>
