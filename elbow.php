<?php
session_start();
if($_SESSION['status'] != "login"){
    header("location:login.php?pesan=belum_login");
    exit;
}
include 'koneksi.php';

// --- FUNGSI MENGHITUNG JARAK (EUCLIDEAN) ---
function hitung_jarak($data1, $data2){
    $total = 0;
    foreach($data1 as $k => $v){
        $total += pow($v - $data2[$k], 2);
    }
    return sqrt($total);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Analisis Elbow Method</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="dashboard.php">App K-Means</a>
    <div class="navbar-nav ms-auto">
        <a class="nav-link" href="dashboard.php">Dashboard</a>
        <a class="nav-link" href="index.php">Data Awal</a>
        <a class="nav-link active" href="elbow.php">Analisis Elbow</a> <a class="nav-link" href="proses_kmeans.php">Proses Clustering</a>
        <a class="nav-link" href="cetak_hasil.php">Laporan</a>
    </div>
  </div>
</nav>

<div class="container mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3><i class="fas fa-chart-line"></i> Analisis Elbow Method</h3>
        <a href="proses_kmeans.php" class="btn btn-primary">Lanjut ke Proses Clustering &rarr;</a>
    </div>

    <?php
    // 1. AMBIL DATA & NORMALISASI (Sama seperti sebelumnya)
    $raw_data = [];
    $query = mysqli_query($koneksi, "SELECT * FROM tb_data_motor");
    while($row = mysqli_fetch_assoc($query)){ 
        $raw_data[] = [
            'umur' => $row['umur'],
            'kerusakan' => $row['kerusakan'],
            'servis' => $row['servis'],
            'kondisi' => $row['kondisi']
        ]; 
    }

    if(count($raw_data) < 10){
        echo "<div class='alert alert-warning'>Data terlalu sedikit untuk analisis Elbow. Minimal 10 data.</div>";
        exit;
    }

    // Normalisasi Min-Max
    $min = ['umur'=>1000, 'kerusakan'=>1000, 'servis'=>1000, 'kondisi'=>1000];
    $max = ['umur'=>0, 'kerusakan'=>0, 'servis'=>0, 'kondisi'=>0];

    foreach($raw_data as $d){
        foreach($d as $k=>$v){
            if($v < $min[$k]) $min[$k] = $v;
            if($v > $max[$k]) $max[$k] = $v;
        }
    }

    $data_norm = [];
    foreach($raw_data as $index => $d){
        foreach($d as $k=>$v){
            $data_norm[$index][$k] = ($d[$k] - $min[$k]) / ($max[$k] - $min[$k]);
        }
    }

    // 2. PROSES ELBOW (Looping K=1 sampai K=10)
    $sse_results = []; // Menyimpan nilai SSE (Sum of Squared Errors) untuk setiap K
    $max_k = 10; // Kita coba sampai 10 cluster

    // Looping Cluster K=1 s/d 10
    for($k_test = 1; $k_test <= $max_k; $k_test++){
        
        // Inisialisasi Centroid Awal (Random)
        $centroids = [];
        $random_keys = array_rand($data_norm, $k_test);
        
        // Jika k=1, array_rand mengembalikan integer, bukan array
        if($k_test == 1) $random_keys = [$random_keys];

        foreach($random_keys as $i => $key){
            $centroids[$i] = $data_norm[$key];
        }

        // Mulai Iterasi K-Means Sederhana (Cukup 10-20 iterasi untuk estimasi)
        $iterasi = 0;
        $cluster_assignment = [];
        
        while($iterasi < 20){
            $iterasi++;
            $new_assignment = [];
            
            // Assign Data ke Centroid Terdekat
            foreach($data_norm as $idx => $d){
                $min_dist = null;
                $pilih_c = 0;
                foreach($centroids as $c_idx => $c){
                    $dist = hitung_jarak($d, $c);
                    if($min_dist === null || $dist < $min_dist){
                        $min_dist = $dist;
                        $pilih_c = $c_idx;
                    }
                }
                $new_assignment[$idx] = $pilih_c;
            }
            $cluster_assignment = $new_assignment;

            // Update Centroid
            $new_centroids = [];
            for($c=0; $c<$k_test; $c++){
                $sum = ['umur'=>0, 'kerusakan'=>0, 'servis'=>0, 'kondisi'=>0];
                $count = 0;
                foreach($cluster_assignment as $d_idx => $c_assigned){
                    if($c_assigned == $c){
                        foreach($sum as $key => $val) $sum[$key] += $data_norm[$d_idx][$key];
                        $count++;
                    }
                }
                if($count > 0){
                    foreach($sum as $key => $val) $new_centroids[$c][$key] = $sum[$key]/$count;
                } else {
                    $new_centroids[$c] = $centroids[$c]; // Tetap jika kosong
                }
            }
            $centroids = $new_centroids;
        }

        // HITUNG SSE / WCSS (Within-Cluster Sum of Squares)
        // Rumus: Total jarak kuadrat setiap data ke centroid-nya
        $total_sse = 0;
        foreach($data_norm as $idx => $d){
            $c_idx = $cluster_assignment[$idx];
            $centroid = $centroids[$c_idx];
            $dist = hitung_jarak($d, $centroid);
            $total_sse += ($dist * $dist); // Kuadrat jarak
        }

        $sse_results[] = $total_sse;
    }

    // Siapkan Data untuk Chart.js
    $json_sse = json_encode($sse_results);
    $json_labels = json_encode(range(1, $max_k));
    ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3 bg-info text-white">
            <h6 class="m-0 font-weight-bold">Grafik Elbow Method (Menentukan K Optimal)</h6>
        </div>
        <div class="card-body">
            <p>Grafik ini menunjukkan nilai <b>SSE (Sum of Squared Errors)</b>. Titik siku (elbow) adalah jumlah cluster yang optimal secara statistik.</p>
            <div style="height: 400px;">
                <canvas id="elbowChart"></canvas>
            </div>
            
            <div class="alert alert-secondary mt-3">
                <strong>Cara Membaca:</strong><br>
                Lihat di mana grafik mulai melandai secara drastis (membentuk siku lengan).
                <ul>
                    <li>Jika siku di angka 3, berarti secara alami data terbagi 3.</li>
                    <li>Jika siku di angka 5, berarti keputusan Anda memilih 5 Cluster sangat tepat.</li>
                    <li>Meskipun statistik menyarankan angka lain, Anda tetap bisa memilih <b>5 Cluster</b> berdasarkan kebutuhan bisnis (Sangat Baik s/d Buruk).</li>
                </ul>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('elbowChart').getContext('2d');
    const elbowChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo $json_labels; ?>, // Label 1, 2, 3... 10
            datasets: [{
                label: 'Nilai SSE (Error)',
                data: <?php echo $json_sse; ?>, // Data Error
                borderColor: 'blue',
                backgroundColor: 'rgba(0, 0, 255, 0.1)',
                borderWidth: 2,
                pointBackgroundColor: 'red',
                pointRadius: 5,
                fill: true,
                tension: 0.1 // Garis sedikit melengkung
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { 
                    title: { display: true, text: 'Jumlah Cluster (k)' } 
                },
                y: { 
                    title: { display: true, text: 'Sum of Squared Errors (SSE)' },
                    beginAtZero: false
                }
            },
            plugins: {
                legend: { display: true }
            }
        }
    });
</script>

</body>
</html>