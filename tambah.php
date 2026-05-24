<?php
session_start();
if($_SESSION['status'] != "login"){
    header("location:login.php?pesan=belum_login");
    exit;
}
include 'koneksi.php';

if(isset($_POST['simpan'])){
    $nama = $_POST['nama'];
    $umur = $_POST['umur'];
    $rusak = $_POST['rusak'];
    $servis = $_POST['servis'];
    $kondisi = $_POST['kondisi'];

    mysqli_query($koneksi, "INSERT INTO tb_data_motor VALUES(NULL, '$nama', '$umur', '$rusak', '$servis', '$kondisi')");
    header("location:index.php");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Tambah Data Manual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5" style="max-width: 600px;">
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h5>Tambah Data Motor Manual</h5>
        </div>
        <div class="card-body">
            <form method="post">
                <div class="mb-3">
                    <label>Nama Motor</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label>Umur (Tahun)</label>
                        <input type="number" name="umur" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Tingkat Kerusakan (1-10)</label>
                        <input type="number" name="rusak" class="form-control" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label>Frekuensi Servis</label>
                        <input type="number" name="servis" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Kondisi (1-10)</label>
                        <input type="number" name="kondisi" class="form-control" required>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="index.php" class="btn btn-secondary">Kembali</a>
                    <button type="submit" name="simpan" class="btn btn-success">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>