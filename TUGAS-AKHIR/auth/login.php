<?php
session_start();
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
<title>Login</title>
<style>
body{
    height:100vh;
    margin:0;
    background:url("../assets/img/login.jpg") center/cover no-repeat;
    font-family:Arial;
}
.overlay{
    height:100%;
    display:flex;
    justify-content:center;
    align-items:center;
    background:rgba(0,0,0,.4);
}
.box{
    background:#fff;
    width:350px;
    padding:30px;
    border-radius:10px;
}
input,button{
    width:100%;
    padding:10px;
    margin-top:10px;
}
button{
    background:#0d47a1;
    color:white;
    border:none;
}
</style>
</head>
<body>
<div class="overlay">
<div class="box">
<h3 align="center">Login Inventaris</h3>

<?php if($error): ?>
<p style="color:red;text-align:center"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="POST" action="proses_login.php">
<input name="username" placeholder="Username" required>
<input type="password" name="password" placeholder="Password" required>
<button type="submit">Login</button>
</form>

<p align="center" style="margin-top:20px">Belum punya akun? <a href="register.php" style="color:#0d47a1;text-decoration:none">Daftar di sini</a></p>
</div>
</div>
</body>
</html>