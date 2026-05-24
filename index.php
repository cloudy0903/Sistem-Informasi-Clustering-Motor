<?php
// --- SECURITY CHECK ---
session_start();
if($_SESSION['status'] != "login"){
    header("location:login.php?pesan=belum_login");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Data Awal - Sistem K-Means</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="dashboard.php">App K-Means</a>
    <div class="navbar-nav ms-auto">
        <a class="nav-link" href="dashboard.php">Dashboard</a>
        <a class="nav-link active" href="index.php">Data Awal</a>
        <a class="nav-link" href="elbow.php">Analisis Elbow</a>
        <a class="nav-link" href="proses_kmeans.php">Proses & Hasil</a>
        <a class="nav-link" href="cetak_hasil.php">Laporan</a>
        <a class="nav-link btn btn-danger btn-sm text-white ms-2" href="logout.php">Logout</a>
    </div>
  </div>
</nav>

<div class="container mb-5">
    <h3 class="mb-4">Kelola Data Motor</h3>

    <div class="row">
        <div class="col-md-7">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-file-excel"></i> Import Data Excel/CSV
                </div>
                <div class="card-body">
                    <form action="upload_aksi.php" method="post" enctype="multipart/form-data">
                        <div class="input-group">
                            <input type="file" name="file_data" class="form-control" required accept=".csv, .xlsx">
                            <button type="submit" name="upload" class="btn btn-success">Upload & Reset</button>
                        </div>
                        <small class="text-muted">Format: Nama, Umur, Kerusakan, Servis, Kondisi. (Upload akan menghapus data lama!)</small>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-plus-circle"></i> Tambah Manual
                </div>
                <div class="card-body text-center">
                    <p>Ingin menambah 1 data motor saja?</p>
                    <a href="tambah.php" class="btn btn-outline-primary w-100">Input Data Manual</a>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead class="table-dark text-center">
                        <tr>
                            <th>No</th>
                            <th>Nama Motor</th>
                            <th>Umur (Thn)</th>
                            <th>Kerusakan</th>
                            <th>Servis</th>
                            <th>Kondisi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        include 'koneksi.php';
                        $no = 1;
                        $data = mysqli_query($koneksi, "SELECT * FROM tb_data_motor ORDER BY id DESC");
                        
                        if(mysqli_num_rows($data) == 0){
                            echo "<tr><td colspan='7' class='text-center'>Data Kosong. Silakan Upload atau Tambah Manual.</td></tr>";
                        }

                        while($d = mysqli_fetch_array($data)){
                        ?>
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td><?php echo $d['nama_motor']; ?></td>
                            <td class="text-center"><?php echo $d['umur']; ?></td>
                            <td class="text-center"><?php echo $d['kerusakan']; ?></td>
                            <td class="text-center"><?php echo $d['servis']; ?></td>
                            <td class="text-center"><?php echo $d['kondisi']; ?></td>
                            <td class="text-center">
                                <a href="hapus.php?id=<?php echo $d['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus data ini?')">
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>