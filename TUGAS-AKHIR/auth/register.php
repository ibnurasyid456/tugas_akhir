<?php
session_start();
$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
<title>Daftar Akun</title>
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
    box-shadow: 0 0 20px rgba(0,0,0,.3);
}
input,button,select{
    width:100%;
    padding:10px;
    margin-top:10px;
    border:1px solid #ddd;
    border-radius:5px;
    box-sizing:border-box;
}
button{
    background:#0d47a1;
    color:white;
    border:none;
    cursor:pointer;
}
button:hover{
    background:#0a3d91;
}
.form-group{
    margin-bottom:10px;
}
label{
    display:block;
    margin-bottom:5px;
    font-weight:bold;
    color:#333;
}
.link-login{
    text-align:center;
    margin-top:15px;
}
.link-login a{
    color:#0d47a1;
    text-decoration:none;
}
.link-login a:hover{
    text-decoration:underline;
}
.message{
    padding:10px;
    border-radius:5px;
    margin-bottom:15px;
    text-align:center;
}
.error{
    background:#ffebee;
    color:#c62828;
    border:1px solid #ef5350;
}
.success{
    background:#e8f5e9;
    color:#2e7d32;
    border:1px solid #66bb6a;
}
</style>
</head>
<body>
<div class="overlay">
<div class="box">
<h3 align="center">Daftar Akun Baru</h3>

<?php if($error): ?>
<div class="message error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if($success): ?>
<div class="message success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<form method="POST" action="proses_register.php">
    <div class="form-group">
        <label>Username:</label>
        <input type="text" name="username" placeholder="Masukkan username" required>
    </div>
    
    <div class="form-group">
        <label>Email:</label>
        <input type="email" name="email" placeholder="Masukkan email" required>
    </div>
    
    <div class="form-group">
        <label>Password:</label>
        <input type="password" name="password" placeholder="Masukkan password" required>
    </div>
    
    <div class="form-group">
        <label>Konfirmasi Password:</label>
        <input type="password" name="password_confirm" placeholder="Konfirmasi password" required>
    </div>
    
    <div class="form-group">
        <label>Role:</label>
        <select name="role" required>
            <option value="petugas" selected>Petugas</option>
        </select>
    </div>
    
    <button type="submit">Daftar</button>
</form>

<div class="link-login">
    Sudah punya akun? <a href="login.php">Login di sini</a>
</div>
</div>
</div>
</body>
</html>
