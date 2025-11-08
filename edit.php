<?php
// edit.php — versi gabungan detail + edit sesuai kepegawaian (3).sql
include 'includes/auth_check.php';
include 'koneksi.php';
include 'includes/header.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { 
  echo "<p>Data tidak ditemukan.</p>"; 
  include 'includes/footer.php'; 
  exit; 
}

// ambil data pegawai lengkap + jabatan & departemen terakhir
$sql = "
SELECT p.id_pegawai, p.nama_pegawai, p.email, p.telepon, p.alamat, p.tanggal_masuk,
       j.id_jabatan, j.nama_jabatan, j.gaji AS gaji_pokok,
       pj.tanggal_mulai, pj.status_jabatan,
       d.id_departemen, d.nama_departemen, d.lokasi,
       pd.tanggal_penempatan, pd.status_penugasan
FROM pegawai p
LEFT JOIN (
  SELECT pj1.*
  FROM pegawai_jabatan pj1
  INNER JOIN (
    SELECT id_pegawai, MAX(tanggal_mulai) AS max_tgl
    FROM pegawai_jabatan
    WHERE status_jabatan = 'aktif'
    GROUP BY id_pegawai
  ) pj2 ON pj1.id_pegawai = pj2.id_pegawai AND pj1.tanggal_mulai = pj2.max_tgl
) pj ON p.id_pegawai = pj.id_pegawai
LEFT JOIN jabatan j ON pj.id_jabatan = j.id_jabatan
LEFT JOIN (
  SELECT pd1.*
  FROM pegawai_departemen pd1
  INNER JOIN (
    SELECT id_pegawai, MAX(tanggal_penempatan) AS max_tgl
    FROM pegawai_departemen
    GROUP BY id_pegawai
  ) pd2 ON pd1.id_pegawai = pd2.id_pegawai AND pd1.tanggal_penempatan = pd2.max_tgl
) pd ON p.id_pegawai = pd.id_pegawai
LEFT JOIN departemen d ON pd.id_departemen = d.id_departemen
WHERE p.id_pegawai = ?
LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
if (!$res->num_rows) {
  echo "<p>Data tidak ditemukan.</p>";
  include 'includes/footer.php';
  exit;
}
$data = $res->fetch_assoc();
$stmt->close();

$jab = $conn->query("SELECT id_jabatan, nama_jabatan FROM jabatan ORDER BY nama_jabatan");
$dep = $conn->query("SELECT id_departemen, nama_departemen FROM departemen ORDER BY nama_departemen");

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

  if ($nama === '') $errors[] = "Nama harus diisi.";
  if ($email === '') $errors[] = "Email harus diisi.";

  if (empty($errors)) {
    // update pegawai
    $s = $conn->prepare("
      UPDATE pegawai 
      SET nama_pegawai=?, email=?, telepon=?, alamat=?, tanggal_masuk=?, updated_at=NOW() 
      WHERE id_pegawai=?");
    $s->bind_param("sssssi", $nama, $email, $telepon, $alamat, $tanggal_masuk, $id);
    $s->execute(); $s->close();

    // nonaktifkan jabatan lama dan insert baru
    $conn->query("UPDATE pegawai_jabatan SET status_jabatan='non-aktif' WHERE id_pegawai=$id");
    $s2 = $conn->prepare("
      INSERT INTO pegawai_jabatan (id_pegawai, id_jabatan, tanggal_mulai, status_jabatan, created_at, updated_at)
      VALUES (?, ?, ?, 'aktif', NOW(), NOW())");
    $s2->bind_param("iis", $id, $jabatan_id, $tanggal_masuk);
    $s2->execute(); $s2->close();

    // insert penempatan departemen baru
    $s3 = $conn->prepare("
      INSERT INTO pegawai_departemen (id_pegawai, id_departemen, tanggal_penempatan, status_penugasan, created_at, updated_at)
      VALUES (?, ?, ?, ?, NOW(), NOW())");
    $s3->bind_param("iiss", $id, $departemen_id, $tanggal_masuk, $status);
    $s3->execute(); $s3->close();

    header("Location: detail.php?id=$id");
    exit;
  }
}

function format_rupiah($v) {
  return $v ? 'Rp ' . number_format($v, 0, ',', '.') : '-';
}
?>

<div style="padding:20px;max-width:900px;margin:auto;font-family:Arial,sans-serif">
  <h2>Edit Data Pegawai</h2>

  <?php if ($errors): ?>
    <div style="color:#b91c1c;margin-bottom:12px">
      <ul>
        <?php foreach ($errors as $e): ?><li><?php echo htmlspecialchars($e); ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post">
    <table style="width:100%;border-collapse:collapse">
      <tr><th style="text-align:left;padding:8px;width:220px">Nama</th>
        <td><input type="text" name="nama" required value="<?php echo htmlspecialchars($_POST['nama'] ?? $data['nama_pegawai']); ?>"></td>
      </tr>

      <tr><th>Email</th>
        <td><input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? $data['email']); ?>"></td>
      </tr>

      <tr><th>Telepon</th>
        <td><input type="text" name="telepon" value="<?php echo htmlspecialchars($_POST['telepon'] ?? $data['telepon']); ?>"></td>
      </tr>

      <tr><th>Alamat</th>
        <td><textarea name="alamat" rows="2"><?php echo htmlspecialchars($_POST['alamat'] ?? $data['alamat']); ?></textarea></td>
      </tr>

      <tr><th>Tanggal Masuk</th>
        <td><input type="date" name="tanggal_masuk" value="<?php echo htmlspecialchars($_POST['tanggal_masuk'] ?? $data['tanggal_masuk']); ?>"></td>
      </tr>

      <tr><th>Jabatan</th>
        <td>
          <select name="jabatan_id">
            <?php while ($r = $jab->fetch_assoc()) {
              $sel = ((isset($_POST['jabatan_id']) && $_POST['jabatan_id'] == $r['id_jabatan'])
                || (!isset($_POST['jabatan_id']) && $data['id_jabatan'] == $r['id_jabatan'])) ? 'selected' : '';
              echo "<option value='{$r['id_jabatan']}' $sel>".htmlspecialchars($r['nama_jabatan'])."</option>";
            } ?>
          </select>
        </td>
      </tr>

      <tr><th>Gaji Pokok</th>
        <td><input type="text" readonly value="<?php echo format_rupiah($data['gaji_pokok']); ?>"></td>
      </tr>

      <tr><th>Status Jabatan</th>
        <td><input type="text" readonly value="<?php echo htmlspecialchars($data['status_jabatan'] ?? 'aktif'); ?>"></td>
      </tr>

      <tr><th>Departemen</th>
        <td>
          <select name="departemen_id">
            <?php 
            $dep = $conn->query("SELECT id_departemen, nama_departemen FROM departemen ORDER BY nama_departemen");
            while ($r = $dep->fetch_assoc()) {
              $sel = ((isset($_POST['departemen_id']) && $_POST['departemen_id'] == $r['id_departemen'])
                || (!isset($_POST['departemen_id']) && $data['id_departemen'] == $r['id_departemen'])) ? 'selected' : '';
              echo "<option value='{$r['id_departemen']}' $sel>".htmlspecialchars($r['nama_departemen'])."</option>";
            }
            ?>
          </select>
        </td>
      </tr>

      <tr><th>Lokasi Departemen</th>
        <td><input type="text" readonly value="<?php echo htmlspecialchars($data['lokasi'] ?? '-'); ?>"></td>
      </tr>

      <tr><th>Status Penugasan</th>
        <td>
          <?php $curStatus = $_POST['status'] ?? ($data['status_penugasan'] ?? 'tetap'); ?>
          <select name="status">
            <option value="tetap" <?php echo $curStatus=='tetap'?'selected':''; ?>>Tetap</option>
            <option value="kontrak" <?php echo $curStatus=='kontrak'?'selected':''; ?>>Kontrak</option>
            <option value="magang" <?php echo $curStatus=='magang'?'selected':''; ?>>Magang</option>
          </select>
        </td>
      </tr>

      <tr><th>Tanggal Mulai Jabatan</th>
        <td><input type="text" readonly value="<?php echo htmlspecialchars($data['tanggal_mulai'] ?? '-'); ?>"></td>
      </tr>

      <tr><th>Tanggal Penempatan</th>
        <td><input type="text" readonly value="<?php echo htmlspecialchars($data['tanggal_penempatan'] ?? '-'); ?>"></td>
      </tr>
    </table>

    <button type="submit" class="submit" style="margin-top:12px">Simpan Perubahan</button>
  </form>
</div>

<?php include 'includes/footer.php'; ?>
