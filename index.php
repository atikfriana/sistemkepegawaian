<?php
include 'includes/auth_check.php';
include 'koneksi.php';
include 'includes/header.php';

$search = trim($_GET['search'] ?? '');

// pagination simple
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;
$start = ($page - 1) * $perPage;

// prepared search
$whereSql = "";
$params = [];
$types = "";

if ($search !== '') {
    $whereSql = "WHERE p.nama_pegawai LIKE ? OR p.email LIKE ?";
    $like = "%{$search}%";
    $params = [$like, $like];
    $types = "ss";
}

// total count
$countSql = "SELECT COUNT(DISTINCT p.id_pegawai) AS total FROM pegawai p $whereSql";
$stmt = $conn->prepare($countSql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$total = (int)$res['total'];
$stmt->close();

// main query (ambil jabatan & departemen terakhir, plus gaji)
$sql = "
SELECT 
  p.id_pegawai, p.nama_pegawai, p.email,
  j.nama_jabatan, j.gaji AS gaji_pokok,
  d.nama_departemen, pd.status_penugasan
FROM pegawai p
LEFT JOIN (
  SELECT pj1.id_pegawai, pj1.id_jabatan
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
  SELECT pd1.id_pegawai, pd1.id_departemen, pd1.status_penugasan
  FROM pegawai_departemen pd1
  INNER JOIN (
    SELECT id_pegawai, MAX(tanggal_penempatan) AS max_tgl
    FROM pegawai_departemen
    GROUP BY id_pegawai
  ) pd2 ON pd1.id_pegawai = pd2.id_pegawai AND pd1.tanggal_penempatan = pd2.max_tgl
) pd ON p.id_pegawai = pd.id_pegawai
LEFT JOIN departemen d ON pd.id_departemen = d.id_departemen
$whereSql
ORDER BY p.id_pegawai ASC
LIMIT ?, ?
";

$stmt = $conn->prepare($sql);
if ($types) {
    $params[] = $start;
    $params[] = $perPage;
    $bindTypes = $types . "ii";
    $stmt->bind_param($bindTypes, ...$params);
} else {
    $stmt->bind_param("ii", $start, $perPage);
}

$stmt->execute();
$result = $stmt->get_result();

function format_rupiah($v) {
  return $v ? 'Rp ' . number_format($v, 0, ',', '.') : '-';
}
?>

<div>
  <h2>Daftar Pegawai</h2>

  <div class="controls">
    <form class="search-box" method="get">
      <input type="text" name="search" placeholder="Cari nama atau email..." value="<?php echo htmlspecialchars($search); ?>">
      <button type="submit">Cari</button>
    </form>
    <div>
      <a class="btn" href="tambah.php">+ Tambah Pegawai</a>
    </div>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>Nama</th>
          <th>Email</th>
          <th>Jabatan</th>
          <th>Departemen</th>
          <th>Gaji</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
<?php
$no = $start + 1;
if ($result->num_rows) {
  while ($row = $result->fetch_assoc()) {
    $badgeClass = match($row['status_penugasan'] ?? '-') {
      'tetap' => 'badge-green',
      'kontrak' => 'badge-purple',
      'magang' => 'badge-blue',
      default => 'badge-gray'
    };
    echo "<tr>
      <td>{$no}</td>
      <td>".htmlspecialchars($row['nama_pegawai'] ?? '-')."</td>
      <td>".htmlspecialchars($row['email'] ?? '-')."</td>
      <td>".htmlspecialchars($row['nama_jabatan'] ?? '-')."</td>
      <td>".htmlspecialchars($row['nama_departemen'] ?? '-')."</td>
      <td>".format_rupiah($row['gaji_pokok'] ?? 0)."</td>
      <td><span class='badge {$badgeClass}'>".htmlspecialchars($row['status_penugasan'] ?? '-')."</span></td>
      <td class='action'>
        <a href='detail.php?id={$row['id_pegawai']}'>Detail</a>
        <a href='edit.php?id={$row['id_pegawai']}'>Edit</a>
        <a href='hapus.php?id={$row['id_pegawai']}' onclick=\"return confirm('Hapus pegawai ini?')\">Hapus</a>
      </td>
    </tr>";
    $no++;
  }
} else {
  echo "<tr><td colspan='8'>Data tidak ditemukan.</td></tr>";
}
?>
      </tbody>
    </table>
  </div>

  <!-- simple pagination -->
  <div style="margin-top:12px">
<?php
$totalPages = (int)ceil($total / $perPage);
for ($p = 1; $p <= $totalPages; $p++) {
  $q = http_build_query(['search'=>$search, 'page'=>$p]);
  $class = $p === $page ? "style='font-weight:700;margin-right:8px'" : "style='margin-right:8px'";
  echo "<a {$class} href='?{$q}'>$p</a>";
}
?>
  </div>
</div>

<?php
$stmt->close();
include 'includes/footer.php';
?>
