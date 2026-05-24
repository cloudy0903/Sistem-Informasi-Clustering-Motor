<?php
session_start();
if($_SESSION['status'] != "login"){
    header("location:login.php?pesan=belum_login");
    exit;
}
include 'koneksi.php';

// --- PERSIAPAN DATA UNTUK GRAFIK & KARTU ---

// 1. Hitung Total Data Motor
$q_total = mysqli_query($koneksi, "SELECT * FROM tb_data_motor");
$total_data = mysqli_num_rows($q_total);

// 2. Hitung Sebaran Data Hasil Clustering (Group By Keterangan)
// Kita inisialisasi array dulu agar urutannya rapi
$data_grafik = [
    "Sangat Baik" => 0,
    "Baik" => 0,
    "Cukup Baik" => 0,
    "Kurang Baik" => 0,
    "Buruk" => 0
];

// Ambil data dari tb_hasil
$q_hasil = mysqli_query($koneksi, "SELECT keterangan, COUNT(*) as jumlah FROM tb_hasil GROUP BY keterangan");
while($row = mysqli_fetch_assoc($q_hasil)){
    // Masukkan jumlah ke array sesuai labelnya
    $label = $row['keterangan'];
    if(isset($data_grafik[$label])){
        $data_grafik[$label] = $row['jumlah'];
    }
}

// Ubah ke format JSON agar bisa dibaca Javascript
$json_labels = json_encode(array_keys($data_grafik));
$json_data   = json_encode(array_values($data_grafik));
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - Sistem K-Means</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        .card-stat { border: none; border-radius: 10px; color: white; }
        .bg-gradient-primary { background: linear-gradient(45deg, #4e73df, #224abe); }
        .bg-gradient-success { background: linear-gradient(45deg, #1cc88a, #13855c); }
        .bg-gradient-warning { background: linear-gradient(45deg, #f6c23e, #dda20a); }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="dashboard.php">App K-Means</a>
    <div class="navbar-nav ms-auto">
        <a class="nav-link active" href="dashboard.php">Dashboard</a>
        <a class="nav-link" href="index.php">Data Awal</a>
        <a class="nav-link" href="elbow.php">Analisis Elbow</a>
        <a class="nav-link" href="proses_kmeans.php">Proses & Hasil</a>
        <a class="nav-link" href="cetak_hasil.php">Laporan</a>
        <a class="nav-link btn btn-danger btn-sm text-white ms-2" href="logout.php">Logout</a>
    </div>
  </div>
</nav>

<div class="container">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Dashboard Utama</h3>
        <span class="text-muted">Halo, <b><?php echo $_SESSION['nama']; ?></b></span>
    </div>

    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card card-stat bg-gradient-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Total Data Motor</div>
                            <div class="h3 mb-0 font-weight-bold"><?php echo $total_data; ?> Unit</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-motorcycle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-stat bg-gradient-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Jumlah Cluster</div>
                            <div class="h3 mb-0 font-weight-bold">5 Kelompok</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-layer-group fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-stat bg-gradient-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Tanggal Login</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo date('d M Y'); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        
        <div class="col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Grafik Hasil Clustering</h6>
                </div>
                <div class="card-body">
                    <div style="height: 300px;">
                        <canvas id="myPieChart"></canvas>
                    </div>
                    <?php if($total_data == 0): ?>
                        <p class="text-center text-muted mt-3">Belum ada data untuk ditampilkan.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Rincian Data</h6>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <?php foreach($data_grafik as $label => $jumlah): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?php echo $label; ?>
                            <span class="badge bg-primary rounded-pill"><?php echo $jumlah; ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <hr>
                    <a href="proses_kmeans.php" class="btn btn-outline-primary w-100">Update Proses Clustering &rarr;</a>
                </div>
            </div>
        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Ambil data dari PHP
    const labels = <?php echo $json_labels; ?>;
    const dataJumlah = <?php echo $json_data; ?>;

    // Konfigurasi Chart
    const ctx = document.getElementById('myPieChart').getContext('2d');
    const myPieChart = new Chart(ctx, {
        type: 'doughnut', // Bisa diganti 'pie' atau 'bar'
        data: {
            labels: labels,
            datasets: [{
                data: dataJumlah,
                backgroundColor: [
                    '#1cc88a', // Sangat Baik (Hijau)
                    '#36b9cc', // Baik (Biru Muda)
                    '#4e73df', // Cukup (Biru)
                    '#f6c23e', // Kurang (Kuning)
                    '#e74a3b'  // Buruk (Merah)
                ],
                hoverBackgroundColor: ['#17a673', '#2c9faf', '#2e59d9', '#dda20a', '#be2617'],
                hoverBorderColor: "rgba(234, 236, 244, 1)",
            }],
        },
        options: {
            maintainAspectRatio: false,
            tooltips: {
                backgroundColor: "rgb(255,255,255)",
                bodyFontColor: "#858796",
                borderColor: '#dddfeb',
                borderWidth: 1,
                xPadding: 15,
                yPadding: 15,
                displayColors: false,
                caretPadding: 10,
            },
            legend: {
                display: true,
                position: 'bottom'
            },
        },
    });
</script>

</body>
</html>