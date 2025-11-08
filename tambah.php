<?php
include 'includes/auth_check.php';
include 'koneksi.php';
include 'includes/header.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $tanggal_masuk = $_POST['tanggal_masuk'] ?? null;
    $jabatan_id = (int)($_POST['jabatan_id'] ?? 0);
    $departemen_id = (int)($_POST['departemen_id'] ?? 0);
    $status = $_POST['status'] ?? 'tetap';

    if ($nama === '') $errors[] = "Nama harus diisi";
    if ($email === '') $errors[] = "Email harus diisi";

    if (empty($errors)) {
        // insert pegawai
        $stmt = $conn->prepare("INSERT INTO pegawai (nama_pegawai,email,telepon,alamat,tanggal_masuk,created_at,updated_at)
            VALUES (?,?,?,?,?,NOW(),NOW())");
        $stmt->bind_param("sssss", $nama, $email, $telepon, $alamat, $tanggal_masuk);
        $ok = $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        if ($ok) {
            // insert pegawai_jabatan
            $s2 = $conn->prepare("INSERT INTO pegawai_jabatan (id_pegawai, id_jabatan, tanggal_mulai, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
            $s2->bind_param("iis", $newId, $jabatan_id, $tanggal_masuk);
            $s2->execute(); $s2->close();

            // insert pegawai_departemen
            $s3 = $conn->prepare("INSERT INTO pegawai_departemen (id_pegawai, id_departemen, tanggal_penempatan, status_penugasan, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
            $s3->bind_param("iiss", $newId, $departemen_id, $tanggal_masuk, $status);
            $s3->execute(); $s3->close();

            header("Location: index.php");
            exit;
        } else {
            $errors[] = "Gagal menyimpan data: " . $conn->error;
        }
    }
}

// load jabatan & departemen
$jab = $conn->query("SELECT id_jabatan, nama_jabatan FROM jabatan ORDER BY nama_jabatan");
$dep = $conn->query("SELECT id_departemen, nama_departemen FROM departemen ORDER BY nama_departemen");
?>

<div>
  <h2>Tambah Pegawai</h2>

  <?php if ($errors) { echo "<div style='color:#b91c1c;margin-bottom:12px'><ul>"; foreach($errors as $e) echo "<li>$e</li>"; echo "</ul></div>"; } ?>

  <form method="post">
    <div class="form-row">
      <div class="col">
        <label>Nama</label>
        <input type="text" name="nama" required value="<?php echo htmlspecialchars($_POST['nama'] ?? '') ?>">
      </div>
      <div class="col">
        <label>Email</label>
        <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
    </div>

    <div class="form-row">
      <div class="col">
        <label>Telepon</label>
        <input type="text" name="telepon" value="<?php echo htmlspecialchars($_POST['telepon'] ?? '') ?>">
      </div>
      <div class="col">
        <label>Tanggal Masuk</label>
        <input type="date" name="tanggal_masuk" value="<?php echo htmlspecialchars($_POST['tanggal_masuk'] ?? '') ?>">
      </div>
    </div>

    <div class="form-row">
      <div class="col">
        <label>Jabatan</label>
        <select name="jabatan_id">
          <?php while($r = $jab->fetch_assoc()) {
            $sel = (isset($_POST['jabatan_id']) && $_POST['jabatan_id']==$r['id_jabatan']) ? 'selected' : '';
            echo "<option value='{$r['id_jabatan']}' $sel>".htmlspecialchars($r['nama_jabatan'])."</option>";
          } ?>
        </select>
      </div>
      <div class="col">
        <label>Departemen</label>
        <select name="departemen_id">
          <?php while($r = $dep->fetch_assoc()) {
            $sel = (isset($_POST['departemen_id']) && $_POST['departemen_id']==$r['id_departemen']) ? 'selected' : '';
            echo "<option value='{$r['id_departemen']}' $sel>".htmlspecialchars($r['nama_departemen'])."</option>";
          } ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div class="col">
        <label>Status Penugasan</label>
        <select name="status">
          <option value="tetap">tetap</option>
          <option value="kontrak">kontrak</option>
          <option value="magang">magang</option>
        </select>
      </div>
      <div class="col">
        <label>Alamat</label>
        <input type="text" name="alamat" value="<?php echo htmlspecialchars($_POST['alamat'] ?? '') ?>">
      </div>
    </div>

    <button class="submit" type="submit">Simpan</button>
  </form>
</div>

<?php include 'includes/footer.php'; ?>
