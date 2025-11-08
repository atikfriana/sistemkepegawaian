<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Sistem Kepegawaian</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <header class="site-header">
    <div class="wrap">
      <h1 class="site-title">Sistem Manajemen Pegawai</h1>
      <nav class="nav-right">
        <?php if (isset($_SESSION['user_id'])): ?>
          <span style="margin-right:12px;">Halo, <?php echo htmlspecialchars($_SESSION['username']); ?>👋</span>
          <a href="index.php">Dashboard</a>
          <a href="logout.php" style="color:#ffdddd;">Logout</a>
        <?php else: ?>
          <a href="login.php">Login</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>
  <main class="wrap main-card">
