<?php 
// Mengaktifkan session php
session_start();

// Menghubungkan dengan koneksi
include 'koneksi.php';

// Menangkap data yang dikirim dari form
$username = $_POST['username'];
$password = md5($_POST['password']); // Enkripsi inputan dengan MD5 agar cocok dengan db

// Menyeleksi data admin dengan username dan password yang sesuai
$data = mysqli_query($koneksi,"SELECT * FROM tb_admin WHERE username='$username' AND password='$password'");

// Menghitung jumlah data yang ditemukan
$cek = mysqli_num_rows($data);

if($cek > 0){
    // Jika ketemu, ambil datanya
    $row = mysqli_fetch_assoc($data);

    // Set session status = login
    $_SESSION['username'] = $username;
    $_SESSION['nama'] = $row['nama_lengkap'];
    $_SESSION['status'] = "login";

    // Alihkan ke halaman utama (index.php)
    header("location:dashboard.php");
}else{
    // Jika gagal, alihkan kembali ke login dengan pesan error
    header("location:login.php?pesan=gagal");
}
?>