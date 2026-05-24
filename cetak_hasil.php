<?php
session_start();
if($_SESSION['status'] != "login"){
    header("location:login.php?pesan=belum_login");
    exit;
}
include 'koneksi.php';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Laporan Hasil Clustering</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none; }
            .card { border: none; }
            /* Hapus background warna saat print */
            .table-success, .table-warning, .table-danger { background-color: white !important; }
        }
    </style>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="dashboard.php">App K-Means</a>
    <div class="navbar-nav ms-auto">
        <a class="nav-link" href="dashboard.php">Dashboard</a>
        <a class="nav-link" href="index.php">Data Awal</a>
        <a class="nav-link" href="elbow.php">Analisis Elbow</a>
        <a class="nav-link" href="proses_kmeans.php">Proses & Hasil</a>
        <a class="nav-link active" href="cetak_hasil.php">Laporan</a>
        <a class="nav-link btn btn-danger btn-sm text-white ms-2" href="logout.php">Logout</a>
    </div>
  </div>
</nav>
</head>
<body>

<div class="container mt-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Laporan Hasil Clustering Motor</h2>
            <p class="text-muted">Diurutkan berdasarkan Cluster 1 (Terbaik) s/d Cluster 5 (Terburuk)</p>
        </div>
        <div class="no-print">
            <button onclick="window.print()" class="btn btn-success">🖨️ Cetak PDF</button>
            <a href="index.php" class="btn btn-secondary">Kembali</a>
        </div>
    </div>

    <table class="table table-bordered">
        <thead class="table-dark">
            <tr>
                <th>No</th>
                <th>Nama Motor</th>
                <th class="text-center">Cluster ID</th>
                <th>Hasil Keputusan</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            
            // Query sekarang simpel, cukup urutkan berdasarkan cluster_id (ASCENDING 1->5)
            $query = mysqli_query($koneksi, "SELECT * FROM tb_hasil ORDER BY cluster_id ASC");
            
            if(mysqli_num_rows($query) == 0){
                echo "<tr><td colspan='4' class='text-center'>Belum ada hasil.</td></tr>";
            }

            while($d = mysqli_fetch_array($query)){
                $warna = "";
                // Cluster 1 = Hijau (Sangat Baik)
                if($d['cluster_id'] == 1) $warna = "table-success"; 
                // Cluster 5 = Merah (Buruk)
                else if($d['cluster_id'] == 5) $warna = "table-danger"; 
                // Cluster 4 = Kuning (Kurang Baik)
                else if($d['cluster_id'] == 4) $warna = "table-warning";
            ?>
            <tr class="<?php echo $warna; ?>">
                <td><?php echo $no++; ?></td>
                <td><b><?php echo $d['nama_motor']; ?></b></td>
                <td class="text-center"><b><?php echo $d['cluster_id']; ?></b></td>
                <td><?php echo $d['keterangan']; ?></td>
            </tr>
            <?php } ?>
        </tbody>
    </table>

    <div class="mt-5 text-end">
        <p>Dicetak pada tanggal: <?php echo date('d-m-Y'); ?></p>
        <br><br><br>
        <p>( <?php echo $_SESSION['nama']; ?> )</p>
    </div>

</div>

</body>
</html>