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
    <title>Proses K-Means & Hasil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .accordion-button:not(.collapsed) {
            color: #0d6efd;
            background-color: #e7f1ff;
        }
        .badge-rank-1 { background-color: #198754; } /* Hijau Tua */
        .badge-rank-2 { background-color: #20c997; } /* Hijau Muda */
        .badge-rank-3 { background-color: #0d6efd; } /* Biru */
        .badge-rank-4 { background-color: #ffc107; color: black; } /* Kuning */
        .badge-rank-5 { background-color: #dc3545; } /* Merah */
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="dashboard.php">App K-Means</a>
    <div class="navbar-nav ms-auto">
        <a class="nav-link" href="dashboard.php">Dashboard</a>
        <a class="nav-link" href="index.php">Data Awal</a>
        <a class="nav-link" href="elbow.php">Analisis Elbow</a>
        <a class="nav-link active" href="proses_kmeans.php">Proses & Hasil</a>
        <a class="nav-link" href="cetak_hasil.php">Laporan</a>
        <a class="nav-link btn btn-danger btn-sm text-white ms-2" href="logout.php">Logout</a>
    </div>
  </div>
</nav>

<div class="container mb-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-cogs"></i> Proses & Hasil K-Means</h2>
        <div>
            <a href="proses_kmeans.php" class="btn btn-warning btn-sm me-2"><i class="fas fa-sync"></i> Refresh Proses</a>
            <a href="cetak_hasil.php" class="btn btn-primary btn-sm"><i class="fas fa-print"></i> Cetak Laporan</a>
        </div>
    </div>
    
    <?php
    include 'koneksi.php';

    // ===========================================
    // BAGIAN 1: PERSIAPAN DATA & NORMALISASI
    // ===========================================
    
    $raw_data = [];
    $query = mysqli_query($koneksi, "SELECT * FROM tb_data_motor");
    while($row = mysqli_fetch_assoc($query)){ $raw_data[] = $row; }

    if(empty($raw_data)){
        echo "<div class='alert alert-danger'>Data Kosong! Silakan input data dulu.</div>";
        exit;
    }

    // Cari Min-Max untuk Normalisasi
    $min_umur = 1000; $max_umur = 0;
    $min_rusak = 1000; $max_rusak = 0;
    $min_servis = 1000; $max_servis = 0;
    $min_kondisi = 1000; $max_kondisi = 0;

    foreach($raw_data as $d){
        if($d['umur'] < $min_umur) $min_umur = $d['umur'];
        if($d['umur'] > $max_umur) $max_umur = $d['umur'];
        if($d['kerusakan'] < $min_rusak) $min_rusak = $d['kerusakan'];
        if($d['kerusakan'] > $max_rusak) $max_rusak = $d['kerusakan'];
        if($d['servis'] < $min_servis) $min_servis = $d['servis'];
        if($d['servis'] > $max_servis) $max_servis = $d['servis'];
        if($d['kondisi'] < $min_kondisi) $min_kondisi = $d['kondisi'];
        if($d['kondisi'] > $max_kondisi) $max_kondisi = $d['kondisi'];
    }

    $data_norm = [];
    foreach($raw_data as $key => $d){
        $data_norm[$key] = [
            'umur' => ($d['umur'] - $min_umur) / ($max_umur - $min_umur),
            'kerusakan' => ($d['kerusakan'] - $min_rusak) / ($max_rusak - $min_rusak),
            'servis' => ($d['servis'] - $min_servis) / ($max_servis - $min_servis),
            'kondisi' => ($d['kondisi'] - $min_kondisi) / ($max_kondisi - $min_kondisi)
        ];
    }

    // ===========================================
    // BAGIAN 2: ALGORITMA K-MEANS
    // ===========================================
    
    $k = 5; 
    $centroids = [];
    
    // --- [PENTING] FIXED SEED AGAR HASIL KONSISTEN ---
    srand(42); // Mengunci angka random agar iterasi selalu sama setiap refresh
    $random_keys = array_rand($data_norm, $k);
    srand(); // Mengembalikan fungsi random ke normal (opsional)
    // -------------------------------------------------

    foreach($random_keys as $i => $key){
        $centroids[$i] = $data_norm[$key];
    }

    $cluster_hasil = []; 
    $iterasi = 0;
    $berubah = true;
    
    // Array untuk menyimpan history setiap iterasi (untuk ditampilkan di Accordion)
    $riwayat_iterasi = [];

    while($berubah && $iterasi < 100){
        $iterasi++;
        $berubah = false;
        $temp_cluster_hasil = [];

        // Hitung Jarak (Euclidean)
        foreach($data_norm as $key => $d){
            $jarak_terdekat = null;
            $cluster_terpilih = null;
            foreach($centroids as $c_index => $c){
                $jarak = sqrt(
                    pow($d['umur'] - $c['umur'], 2) +
                    pow($d['kerusakan'] - $c['kerusakan'], 2) +
                    pow($d['servis'] - $c['servis'], 2) +
                    pow($d['kondisi'] - $c['kondisi'], 2)
                );
                if($jarak_terdekat === null || $jarak < $jarak_terdekat){
                    $jarak_terdekat = $jarak;
                    $cluster_terpilih = $c_index;
                }
            }
            $temp_cluster_hasil[$key] = $cluster_terpilih;
        }

        // Cek apakah posisi data berubah cluster
        if($temp_cluster_hasil !== $cluster_hasil){
            $berubah = true;
            $cluster_hasil = $temp_cluster_hasil;
        }

        // Simpan snapshot iterasi ini
        $riwayat_iterasi[] = [
            'iterasi' => $iterasi,
            'centroids' => $centroids,
            'hasil_cluster' => $cluster_hasil
        ];

        // Hitung Pusat Cluster Baru (Rata-rata)
        $new_centroids = [];
        for($i=0; $i<$k; $i++){
            $sum_u=0; $sum_r=0; $sum_s=0; $sum_k=0; $count=0;
            foreach($cluster_hasil as $data_idx => $c_idx){
                if($c_idx == $i){
                    $sum_u += $data_norm[$data_idx]['umur'];
                    $sum_r += $data_norm[$data_idx]['kerusakan'];
                    $sum_s += $data_norm[$data_idx]['servis'];
                    $sum_k += $data_norm[$data_idx]['kondisi'];
                    $count++;
                }
            }
            if($count > 0){
                $new_centroids[$i] = ['umur'=>$sum_u/$count, 'kerusakan'=>$sum_r/$count, 'servis'=>$sum_s/$count, 'kondisi'=>$sum_k/$count];
            } else {
                $new_centroids[$i] = $centroids[$i];
            }
        }
        $centroids = $new_centroids;
    }

    // ===========================================
    // BAGIAN 3: RANKING & LABELING & STATISTIK
    // ===========================================
    
    // Hitung skor kualitas tiap centroid akhir untuk penentuan label
    // Rumus: Kondisi (Makin tinggi bagus) - Faktor Jelek (Umur+Rusak+Servis)
    $skor_centroid = [];
    foreach($centroids as $id_lama => $c){
        $skor_centroid[$id_lama] = $c['kondisi'] - ($c['umur'] + $c['kerusakan'] + $c['servis']);
    }
    arsort($skor_centroid); // Urutkan dari nilai tertinggi

    $map_id_baru = [];
    $rank = 1; 
    $label_urut = [
        1 => "Sangat Baik", 2 => "Baik", 3 => "Cukup Baik", 4 => "Kurang Baik", 5 => "Buruk"
    ];

    foreach($skor_centroid as $id_lama => $nilai_skor){
        $map_id_baru[$id_lama] = $rank; 
        $rank++;
    }

    // Siapkan penyimpanan DB & Statistik Rata-rata
    mysqli_query($koneksi, "TRUNCATE TABLE tb_hasil");
    
    // Array statistik per cluster (Data ASLI)
    $stats_cluster = []; 
    for($i=1; $i<=5; $i++){
        $stats_cluster[$i] = ['count' => 0, 'sum_umur' => 0, 'sum_rusak' => 0, 'sum_servis' => 0, 'sum_kondisi' => 0];
    }

    foreach($raw_data as $key => $d){
        $id_lama = $cluster_hasil[$key]; 
        $id_baru = $map_id_baru[$id_lama];
        $label = $label_urut[$id_baru];
        $nm = mysqli_real_escape_string($koneksi, $d['nama_motor']);
        
        // Simpan ke DB
        mysqli_query($koneksi, "INSERT INTO tb_hasil (nama_motor, cluster_id, keterangan) VALUES ('$nm', '$id_baru', '$label')");

        // Kumpulkan Statistik
        $stats_cluster[$id_baru]['count']++;
        $stats_cluster[$id_baru]['sum_umur'] += $d['umur'];
        $stats_cluster[$id_baru]['sum_rusak'] += $d['kerusakan'];
        $stats_cluster[$id_baru]['sum_servis'] += $d['servis'];
        $stats_cluster[$id_baru]['sum_kondisi'] += $d['kondisi'];
    }
    ?>

    <div class="alert alert-info shadow-sm">
        <i class="fas fa-info-circle"></i> Algoritma K-Means konvergen (stabil) pada <b>Iterasi ke-<?php echo $iterasi; ?></b>.
    </div>

    <div class="accordion mb-5" id="accordionIterasi">
        <?php foreach($riwayat_iterasi as $index => $history): ?>
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading<?php echo $index; ?>">
                    <button class="accordion-button <?php echo ($index+1 == $iterasi) ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>">
                        <b>Iterasi Ke-<?php echo $history['iterasi']; ?></b> 
                        <?php if($index+1 == $iterasi) echo " <span class='badge bg-success ms-2'>KONVERGEN (SELESAI)</span>"; ?>
                    </button>
                </h2>
                <div id="collapse<?php echo $index; ?>" class="accordion-collapse collapse <?php echo ($index+1 == $iterasi) ? 'show' : ''; ?>" data-bs-parent="#accordionIterasi">
                    <div class="accordion-body">
                        
                        <div class="mb-3">
                            <h6 class="text-primary">Titik Pusat (Centroid) pada Iterasi <?php echo $history['iterasi']; ?>:</h6>
                            <table class="table table-sm table-bordered w-auto bg-white">
                                <thead class="table-light">
                                    <tr>
                                        <th>Centroid</th>
                                        <th>Umur (Norm)</th>
                                        <th>Kerusakan (Norm)</th>
                                        <th>Servis (Norm)</th>
                                        <th>Kondisi (Norm)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($history['centroids'] as $cid => $cval): ?>
                                    <tr>
                                        <td>C-<?php echo $cid; ?></td>
                                        <td><?php echo number_format($cval['umur'], 4); ?></td>
                                        <td><?php echo number_format($cval['kerusakan'], 4); ?></td>
                                        <td><?php echo number_format($cval['servis'], 4); ?></td>
                                        <td><?php echo number_format($cval['kondisi'], 4); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <h6 class="text-primary">Pergerakan Data:</h6>
                        <div class="table-responsive" style="max-height: 250px; overflow-y:auto;">
                            <table class="table table-bordered table-sm table-striped">
                                <thead>
                                    <tr><th>Nama Motor</th><th>Masuk Cluster Sementara</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach($raw_data as $key_data => $val_data): 
                                        $c_id_iterasi = $history['hasil_cluster'][$key_data]; ?>
                                    <tr>
                                        <td><?php echo $val_data['nama_motor']; ?></td>
                                        <td>Cluster Index <?php echo $c_id_iterasi; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="m-0"><i class="fas fa-chart-bar"></i> Analisis Karakteristik Cluster (Nilai Rata-rata Asli)</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered text-center align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Rank</th>
                            <th>Keterangan</th>
                            <th>Jml Data</th>
                            <th>Rata2 Umur</th>
                            <th>Rata2 Kerusakan</th>
                            <th>Rata2 Servis</th>
                            <th>Rata2 Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php for($i=1; $i<=5; $i++): 
                            $c = $stats_cluster[$i];
                            $jml = $c['count'];
                            $avg_umur = $jml > 0 ? number_format($c['sum_umur']/$jml, 1) : 0;
                            $avg_rusak = $jml > 0 ? number_format($c['sum_rusak']/$jml, 1) : 0;
                            $avg_servis = $jml > 0 ? number_format($c['sum_servis']/$jml, 1) : 0;
                            $avg_kondisi = $jml > 0 ? number_format($c['sum_kondisi']/$jml, 1) : 0;
                        ?>
                        <tr>
                            <td><span class="badge badge-rank-<?php echo $i; ?> rounded-circle p-2"><?php echo $i; ?></span></td>
                            <td class="fw-bold"><?php echo $label_urut[$i]; ?></td>
                            <td><?php echo $jml; ?></td>
                            <td><?php echo $avg_umur; ?> Thn</td>
                            <td><?php echo $avg_rusak; ?></td>
                            <td><?php echo $avg_servis; ?> kali</td>
                            <td><?php echo $avg_kondisi; ?></td>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow mb-5">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-dark">Detail Hasil Akhir per Motor</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Motor</th>
                            <th>Cluster ID</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no=1;
                        $q_final = mysqli_query($koneksi, "SELECT * FROM tb_hasil");
                        while($f = mysqli_fetch_array($q_final)): 
                            $bg = "";
                            if($f['cluster_id'] == 1) $bg="table-success"; 
                            if($f['cluster_id'] == 5) $bg="table-danger";
                        ?>
                        <tr class="<?php echo $bg; ?>">
                            <td><?php echo $no++; ?></td>
                            <td><?php echo $f['nama_motor']; ?></td>
                            <td class="text-center"><b><?php echo $f['cluster_id']; ?></b></td>
                            <td><b><?php echo $f['keterangan']; ?></b></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>