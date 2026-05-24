<!DOCTYPE html>
<html>
<head>
    <title>Login - Sistem K-Means</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f0f2f5; }
        .card-login { max-width: 400px; margin: 100px auto; }
    </style>
</head>
<body>

<div class="container">
    <div class="card card-login shadow">
        <div class="card-header bg-primary text-white text-center">
            <h4>LOGIN ADMIN</h4>
        </div>
        <div class="card-body p-4">
            
            <?php 
            if(isset($_GET['pesan'])){
                if($_GET['pesan']=="gagal"){
                    echo "<div class='alert alert-danger'>Username/Password salah!</div>";
                } else if($_GET['pesan']=="belum_login"){
                    echo "<div class='alert alert-warning'>Silakan login dulu!</div>";
                } else if($_GET['pesan']=="logout"){
                    echo "<div class='alert alert-success'>Berhasil Logout.</div>";
                }
            }
            ?>

            <form action="login_aksi.php" method="post">
                <div class="mb-3">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">MASUK</button>
            </form>
        </div>
        <div class="card-footer text-center text-muted">
            Sistem K-Means Motor
        </div>
    </div>
</div>

</body>
</html>