<?php
session_start();

// Get and clear error message
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login</title>
<style>
/* Reset & Base */
* {margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', sans-serif;}
body {display:flex; flex-direction:column; min-height:100vh; background:#eef5ee;}

/* Header */
.header {
    background: #2e7d32;
    color: #fff;
    height: 80px;
    display:flex;
    align-items:center;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

/* Main container */
.main {flex:1; display:flex; justify-content:center; align-items:center; padding:20px;}

/* Login card */
.login-container {
    background:#fff;
    width:100%;
    max-width:400px;
    border-radius:12px;
    padding:40px 30px;
    box-shadow:0 10px 30px rgba(0,0,0,0.1);
    text-align:center;
    position:relative;
    transition: transform 0.3s ease;
}

.login-container:hover {transform: translateY(-5px);}

/* Logo */
.login-container img {height:100px; margin-bottom:20px;}

/* Title */
.login-container h4 {font-size: 1.0rem; font-weight: 700; color: #2e7d32; text-align: center; margin-bottom: 20px;}

/* Error message */
.error {color:#e53935; margin-bottom:15px; font-size:14px;}

/* Input group */
.input-group {position:relative; margin-bottom:25px;}
.input-group input {
    width:100%;
    padding:14px 15px;
    border:1px solid #ccc;
    border-radius:8px;
    outline:none;
    font-size:14px;
    transition: border 0.3s;
}
.input-group input:focus {border-color:#2e7d32;}
.input-group label {
    position:absolute;
    top:50%;
    left:15px;
    transform:translateY(-50%);
    background:#fff;
    padding:0 5px;
    color:#888;
    font-size:14px;
    transition:0.3s;
    pointer-events:none;
}
.input-group input:focus + label,
.input-group input:valid + label {top:-10px; font-size:12px; color:#2e7d32;}

/* Password toggle */
.toggle-password {position:absolute; right:15px; top:50%; transform:translateY(-50%); font-size:12px; color:#666; cursor:pointer;}

/* Login button */
.login-btn {
    width:100%;
    padding:14px;
    background:#2e7d32;
    border:none;
    border-radius:8px;
    color:#fff;
    font-size:16px;
    font-weight:600;
    cursor:pointer;
    transition: background 0.3s, transform 0.2s;
}
.login-btn:hover {background:#256628; transform: translateY(-2px);}

/* Footer */
.footer {background:#1b5e20; color:#fff; text-align:center; padding:15px; font-size:13px; box-shadow: 0 -4px 6px rgba(0,0,0,0.1);}

/* Responsive */
@media (max-width:480px){
    .login-container {padding:30px 20px;}
    .login-container h2 {font-size:20px;}
    .login-btn {font-size:14px; padding:12px;}

}
</style>
</head>
<body>

<div class="header">

</div>

<div class="main">
    <div class="login-container">
        <img src="../uploads/logo.png" alt="AniHub Logo">
        <h4>Login Admin Account</h4>

        <?php if(!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="../php/admin/admin_login.php">
            <div class="input-group">
                <input type="email" name="email" required>
                <label>Email</label>
            </div>
            <div class="input-group">
                <input type="password" name="password" id="password" required>
                <label>Password</label>
                <span class="toggle-password" onclick="togglePassword()"></span>
            </div>
            <button type="submit" class="login-btn">Login</button>
        </form>
    </div>
</div>

<div class="footer">© 2026 AniHub | Department of Agriculture | All Rights Reserved</div>

<script>
function togglePassword(){
    const pw = document.getElementById('password');
    const toggle = document.querySelector('.toggle-password');
    if(pw.type==='password'){ pw.type='text'; toggle.textContent='Hide'; }
    else { pw.type='password'; toggle.textContent='Show'; }
}
</script>

</body>
</html>