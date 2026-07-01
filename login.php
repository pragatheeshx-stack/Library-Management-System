<?php
session_start();

$conn = new mysqli("localhost", "root", "", "librarydb");

if (isset($_POST['login_action'])) {
    $u = $conn->real_escape_string($_POST['username']);
    $p = $_POST['password'];

    $res = $conn->query("SELECT * FROM users WHERE username='$u' AND password='$p'");
    
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $_SESSION['username'] = $u;
        $_SESSION['role'] = $row['role']; 

        if ($u === 'admin123' || $row['role'] === 'Admin') {
            header("Location: admin.html");
        } else {
            header("Location: home.html");
        }
        exit();
    } else {
        echo "<script>alert('Invalid Username or Password! ❌');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Premium Library Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        *{margin:0;padding:0;box-sizing:border-box;font-family:"Poppins",sans-serif;}
        
        body{
            height:100vh;
            display:flex;
            justify-content:center;
            align-items:center;
            background:linear-gradient(-45deg,#1e3c72,#2a5298,#0f2027,#203a43);
            background-size:400% 400%;
            animation:bgMove 12s ease infinite;
        }
        
        @keyframes bgMove{0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;}}
        
        .container{
            width:900px;
            height:520px;
            display:flex;
            border-radius:25px;
            overflow:hidden;
            background:rgba(255,255,255,0.1);
            backdrop-filter:blur(20px);
            box-shadow:0 25px 60px rgba(0,0,0,0.6);
            animation:fade 1.2s ease;
        }
        
        @keyframes fade{from{opacity:0; transform:translateY(-40px);}to{opacity:1; transform:translateY(0);}}
        
        .left{
            flex:1;
            background:url("https://images.unsplash.com/photo-1521587760476-6c12a4b040da") no-repeat center/cover;
            position:relative;
        }
        
        .left::after{
            content:"📚 Welcome to Library";
            position:absolute;
            bottom:40px;
            left:30px;
            color:white;
            font-size:22px;
            font-weight:600;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        
        .right{flex:1;padding:40px 50px;color:white;display:flex;flex-direction:column;justify-content:center;}
        
        .input-group{margin:12px 0;position:relative;}
        
        .input-group input, select{
            width:100%;
            padding:12px 40px 12px 15px;
            border-radius:10px;
            border:none;
            outline:none;
            font-size:14px;
            color: #333;
        }
        
        /* Show/Hide Password Icon styling */
        .eye{
            position:absolute;
            right:12px;
            top:50%;
            transform:translateY(-50%);
            cursor:pointer;
            font-size:16px;
            color: #666;
            z-index: 10;
        }
        
        button{
            width: 100%;
            margin-top:20px;
            padding:12px;
            border:none;
            border-radius:50px;
            background:linear-gradient(45deg,#ffd700,#ff9900);
            font-weight:bold;
            cursor:pointer;
            transition:0.3s;
            color: #000;
        }
        
        button:hover{transform:scale(1.05);box-shadow:0 10px 25px rgba(255,165,0,0.5);}
        
        .links-container {
            margin-top: 20px;
            text-align: center;
            font-size: 13px;
        }
        
        .links-container a {
            color: #ffd700;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
        }
        
        .links-container a:hover {
            text-decoration: underline;
        }
        
        .forgot-pass {
            display: block;
            margin-bottom: 10px;
            color: rgba(255,255,255,0.8) !important;
            font-weight: 400 !important;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="left"></div>
    <div class="right">
        <h2 style="margin-bottom: 20px;">Login</h2>
        <form method="POST">
            <div class="input-group">
                <input type="text" name="username" placeholder="Username" required>
            </div>
            <div class="input-group">
                <input type="password" id="password" name="password" placeholder="Password" required>
                <i class="fa-solid fa-eye eye" id="toggleIcon" onclick="togglePassword()"></i>
            </div>
            
            <input type="hidden" name="login_action" value="1">
            <button type="submit">Login</button>
            
            <div class="links-container">
                <a href="forgotpassword.php" class="forgot-pass">Forgot Password?</a>
                <div class="reg-link">Don't have an account? <a href="register.php">Register here</a></div>
            </div>
        </form>
    </div>
</div>

<script>
function togglePassword(){
    const p = document.getElementById("password");
    const icon = document.getElementById("toggleIcon");
    
    if(p.type === "password"){ 
        p.type = "text"; 
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else { 
        p.type = "password"; 
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
}
</script>
</body>
</html>