<?php
include 'koneksi.php';

if(isset($_GET['id'])){
    $id = $_GET['id'];
    mysqli_query($koneksi, "DELETE FROM tb_data_motor WHERE id='$id'");
}

header("location:index.php");
?>