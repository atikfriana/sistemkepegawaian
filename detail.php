<?php
// detail.php (versi terbaru sesuai kepegawaian (3).sql)
// Pastikan: ada include koneksi ($conn), auth, header, footer seperti struktur projectmu.

include 'includes/auth_check.php';
include 'koneksi.php';
include 'includes/header.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
  echo "<p>Data tidak ditemukan.</p>";
  include 'includes/footer.php';
  exit;
}

// Query ambil data pegawai + jabatan terakhir + departemen terakhir
$sql = "
SELECT p.id_pegawai, p.nama_pegawai, p.email, p.telepon, p.alamat, p.tanggal_masuk,
       j.nama_jabatan, j.gaji AS gaji_pokok,
       pj.tanggal_mulai, pj.status_jabatan,
       d.nama_departemen, d.lokasi,
       pd.tanggal_penempatan, pd.status_penugasan
FROM pegawai p

-- subquery: ambil baris pegawai_jabatan terakhir per pegawai (berdasarkan tanggal_mulai, status aktif)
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

-- subquery: ambil baris pegawai_departemen terakhir per pegawai (berdasarkan tanggal_penempatan)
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
if (!$stmt) {
  // Debug ringan — hapus/ubah di production jika perlu
  die("Prepare failed: " . htmlspecialchars($conn->error));
}
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if (!$res || $res->num_rows === 0) {
  echo "<p>Data tidak ditemukan.</p>";
  $stmt->close();
  include 'includes/footer.php';
  exit;
}

$row = $res->fetch_assoc();

function format_rupiah($amount) {
  if ($amount === null || $amount === '') return '-';
  return 'Rp ' . number_format((int)$amount, 0, ',', '.');
}
?>

<div style="padding:20px;max-width:920px;margin:auto;font-family:Arial, sans-serif">
  <h2 style="margin-bottom:10px">Detail Pegawai</h2>

  <table style="width:100%;border-collapse:collapse">
    <tr>
      <th style="text-align:left;padding:8px;width:220px;border-bottom:1px solid #eee">Nama</th>
      <td style="padding:8px;border-bottom:1px solid #eee"><?php echo htmlspecialchars($row['nama_pegawai'] ?? '-'); ?></td>
    </tr>

    <tr>
      <th style="text-align:left;padding:8px;border-bottom:1px solid #eee">Email</th>
      <td style="padding:8px;border-bottom:1px solid #eee"><?php echo htmlspecialchars($row['email'] ?? '-'); ?></td>
    </tr>

    <tr>
      <th style="text-align:left;padding:8px;border-bottom:1px solid #eee">Telepon</th>
      <td style="padding:8px;border-bottom:1px solid #eee"><?php echo htmlspecialchars($row['telepon'] ?? '-'); ?></td>
    </tr>

    <tr>
      <th style="text-align:left;padding:8px;border-bottom:1px solid #eee">Alamat</th>
      <td style="padding:8px;border-bottom:1px solid #eee"><?php echo nl2br(htmlspecialchars($row['alamat'] ?? '-')); ?></td>
    </tr>

    <tr>
      <th style="text-align:left;padding:8px;border-bottom:1px solid #eee">Tanggal Masuk</th>
      <td style="padding:8px;border-bottom:1px solid #eee"><?php echo htmlspecialchars($row['tanggal_masuk'] ?? '-'); ?></td>
    </tr>

    <tr>
      <th style="text-align:left;padding:8px;border-bottom:1px solid #eee">Jabatan (terkini)</th>
      <td style="padding:8px;border-bottom:1px solid #eee">
        <?php echo htmlspecialchars($row['nama_jabatan'] ?? '-'); ?>
        <?php if (!empty($row['tanggal_mulai'])): ?>
          <small style="color:#666"> (mulai: <?php echo htmlspecialchars($row['tanggal_mulai']); ?>)</small>
        <?php endif; ?>
      </td>
    </tr>

    <tr>
      <th style="text-align:left;padding:8px;border-bottom:1px solid #eee">Gaji Pokok</th>
      <td style="padding:8px;border-bottom:1px solid #eee"><?php echo format_rupiah($row['gaji_pokok'] ?? null); ?></td>
    </tr>

    <tr>
      <th style="text-align:left;padding:8px;border-bottom:1px solid #eee">Status Jabatan</th>
      <td style="padding:8px;border-bottom:1px solid #eee"><?php echo htmlspecialchars($row['status_jabatan'] ?? '-'); ?></td>
    </tr>

    <tr>
      <th style="text-align:left;padding:8px;border-bottom:1px solid #eee">Departemen (terkini)</th>
      <td style="padding:8px;border-bottom:1px solid #eee">
        <?php echo htmlspecialchars($row['nama_departemen'] ?? '-'); ?>
        <?php if (!empty($row['tanggal_penempatan'])): ?>
          <small style="color:#666"> (penempatan: <?php echo htmlspecialchars($row['tanggal_penempatan']); ?>)</small>
        <?php endif; ?>
      </td>
    </tr>

    <tr>
      <th style="text-align:left;padding:8px;border-bottom:1px solid #eee">Lokasi</th>
      <td style="padding:8px;border-bottom:1px solid #eee"><?php echo htmlspecialchars($row['lokasi'] ?? '-'); ?></td>
    </tr>

    <tr>
      <th style="text-align:left;padding:8px;border-bottom:1px solid #eee">Status Penugasan</th>
      <td style="padding:8px;border-bottom:1px solid #eee"><?php echo htmlspecialchars($row['status_penugasan'] ?? '-'); ?></td>
    </tr>
  </table>

  <p style="margin-top:12px">
    <a href="edit.php?id=<?php echo htmlspecialchars($row['id_pegawai']); ?>">Edit</a> |
    <a href="index.php">Kembali</a>
  </p>
</div>

<?php
$stmt->close();
include 'includes/footer.php';
