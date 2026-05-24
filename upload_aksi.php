<?php
include 'koneksi.php';
include 'SimpleXLSX.php'; 

// --- PERBAIKAN DI SINI ---
// Kita memberitahu PHP untuk menggunakan class dari namespace Shuchkin
use Shuchkin\SimpleXLSX; 
// -------------------------

if (isset($_POST['upload'])) {

    // Cek error upload
    if($_FILES['file_data']['error'] == 0){
        
        $tmp_name = $_FILES['file_data']['tmp_name'];
        $filename = $_FILES['file_data']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // Validasi Ekstensi
        if($ext !== 'csv' && $ext !== 'xlsx'){
            echo "<script>alert('Format file harus .CSV atau .XLSX!'); window.location='index.php';</script>";
            exit;
        }

        // KOSONGKAN TABLE LAMA
        mysqli_query($koneksi, "TRUNCATE TABLE tb_data_motor");

        // LOGIKA PENANGANAN FILE
        if($ext == 'csv'){
            // --- PROSES CSV ---
            $file = fopen($tmp_name, "r");
            $row = 0;
            while (($data = fgetcsv($file, 1000, ",")) !== FALSE) {
                $row++;
                if($row == 1) continue; // Skip Header

                $nama = $data[0];
                $umur = $data[1];
                $rusak = $data[2];
                $servis = $data[3];
                $kondisi = $data[4];

                insertData($koneksi, $nama, $umur, $rusak, $servis, $kondisi);
            }
            fclose($file);

        } else if ($ext == 'xlsx') {
            // --- PROSES XLSX ---
            // Sekarang PHP sudah mengenali class ini karena ada 'use' diatas
            if ( $xlsx = SimpleXLSX::parse($tmp_name) ) {
                $row = 0;
                foreach ( $xlsx->rows() as $data ) {
                    $row++;
                    if($row == 1) continue; // Skip Header

                    // Pastikan urutan kolom excel:
                    // A: Nama, B: Umur, C: Rusak, D: Servis, E: Kondisi
                    $nama = $data[0] ?? '';
                    $umur = $data[1] ?? 0;
                    $rusak = $data[2] ?? 0;
                    $servis = $data[3] ?? 0;
                    $kondisi = $data[4] ?? 0;

                    insertData($koneksi, $nama, $umur, $rusak, $servis, $kondisi);
                }
            } else {
                // Tampilkan error jika gagal baca excel
                echo SimpleXLSX::parseError();
            }
        }
        
        echo "<script>alert('Berhasil Upload Data (Format $ext)!'); window.location='index.php';</script>";

    } else {
        echo "Terjadi kesalahan saat upload.";
    }

} else {
    header("location:index.php");
}

// Fungsi Insert agar kode rapi
function insertData($koneksi, $nama, $umur, $rusak, $servis, $kondisi){
    if(!empty($nama)){
        // Escape string untuk keamanan database
        $nama = mysqli_real_escape_string($koneksi, $nama);
        $umur = (int)$umur;
        $rusak = (int)$rusak;
        $servis = (int)$servis;
        $kondisi = (int)$kondisi;

        $query = "INSERT INTO tb_data_motor (nama_motor, umur, kerusakan, servis, kondisi) 
                  VALUES ('$nama', '$umur', '$rusak', '$servis', '$kondisi')";
        mysqli_query($koneksi, $query);
    }
}
?>