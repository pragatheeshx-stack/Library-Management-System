<?php
$conn = new mysqli("localhost", "root", "", "librarydb");
$success = false;

if (isset($_POST['register_action'])) {
    $fn = $_POST['fullname'];
    $un = $_POST['username'];
    $em = $_POST['email'];
    $ph = $_POST['phone'];
    $ps = $_POST['password'];
    $rl = "Student"; // Default role

    $sql = "INSERT INTO users (full_name, username, email, phone, role, password) VALUES ('$fn', '$un', '$em', '$ph', '$rl', '$ps')";
    if ($conn->query($sql)) {
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Premium Library Register</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<style>

*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}

body{
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background:linear-gradient(-45deg,#1e3c72,#2a5298,#0f2027,#203a43);
    background-size:400% 400%;
    animation:bgMove 12s ease infinite;
    overflow: hidden;
}

@keyframes bgMove{0%{background-position:0% 50%;}50%{background-position:100% 50%;}100%{background-position:0% 50%;}}

/* Main Container */
.container{
    width:420px;
    background:rgba(255,255,255,0.12);
    backdrop-filter:blur(25px);
    padding:40px;
    border-radius:25px;
    box-shadow:0 25px 60px rgba(0,0,0,0.6);
    color:white;
    animation:fade 1.2s ease;
    transition: filter 0.3s ease;
}

/* Blur effect when success is active */
body.blurred .container {
    filter: blur(8px);
    pointer-events: none;
}

@keyframes fade{from{opacity:0; transform:translateY(-40px);}to{opacity:1; transform:translateY(0);}}

h2{text-align:center;margin-bottom:25px;font-weight:600;}

.input-group{position:relative;margin:18px 0;}
.input-group input{width:100%;padding:12px 40px 12px 12px;border-radius:10px;border:none;outline:none;font-size:14px;background: white; color: #333;}
.input-group label{position:absolute;left:12px;top:12px;color:#555;font-size:13px;transition:0.3s;pointer-events:none;}
.input-group input:focus + label, .input-group input:not(:placeholder-shown) + label {top:-8px;left:8px;font-size:11px;background:white;padding:0 5px;border-radius:5px;color:#1e3c72;}

/* Password toggle icon */
.eye-icon {
    position: absolute;
    right: 15px;
    top: 13px;
    color: #555;
    cursor: pointer;
    font-size: 16px;
    z-index: 10;
}

button{width:100%;margin-top:20px;padding:12px;border:none;border-radius:50px;background:linear-gradient(45deg,#ffd700,#ff9900);font-weight:bold;cursor:pointer;transition:0.3s;color: #000;}
button:hover{transform:scale(1.07);box-shadow:0 10px 25px rgba(255,165,0,0.7);}

/* Success Overlay Style */
.success-overlay {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0, 0, 0, 0.4);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 9999;
}

.success-card {
    background: white;
    color: #333;
    padding: 40px;
    border-radius: 20px;
    text-align: center;
    box-shadow: 0 15px 40px rgba(0,0,0,0.4);
    transform: scale(0.7);
    opacity: 0;
    transition: 0.4s ease;
}

.success-overlay.active { display: flex; }
.success-overlay.active .success-card { transform: scale(1); opacity: 1; }

.success-card i {
    font-size: 60px;
    color: #28a745;
    margin-bottom: 15px;
}

</style>
</head>
<body class="<?php echo $success ? 'blurred' : ''; ?>">

<div class="success-overlay <?php echo $success ? 'active' : ''; ?>" id="successOverlay">
    <div class="success-card">
        <i class="fas fa-check-circle"></i>
        <h3>Registration Successful!</h3>
        <p style="font-size: 14px; color: #666; margin-top: 10px;">Redirecting to Login...</p>
    </div>
</div>

<div class="container">
    <h2>Create Account</h2>
    <form method="POST">
        <div class="input-group">
            <input type="text" name="fullname" required placeholder=" ">
            <label>Full Name</label>
        </div>
        <div class="input-group">
            <input type="text" name="username" required placeholder=" ">
            <label>Username</label>
        </div>
        <div class="input-group">
            <input type="email" name="email" required placeholder=" ">
            <label>Email</label>
        </div>
        <div class="input-group">
            <input type="tel" name="phone" required placeholder=" ">
            <label>Phone Number</label>
        </div>
        <div class="input-group">
            <input type="password" name="password" id="password" required placeholder=" ">
            <label>Password</label>
            <i class="fas fa-eye eye-icon" id="toggleIcon" onclick="togglePass()"></i>
        </div>
        <input type="hidden" name="register_action" value="1">
        <button type="submit">Register</button>
        <div style="text-align:center; margin-top:15px; font-size:13px;">
            Already Registered? <a href="login.php" style="color:#ffd700; text-decoration:none;">Login here</a>
        </div>
    </form>
</div>

<script>
// Password toggle logic
function togglePass() {
    const passInput = document.getElementById("password");
    const icon = document.getElementById("toggleIcon");
    if (passInput.type === "password") {
        passInput.type = "text";
        icon.classList.replace("fa-eye", "fa-eye-slash");
    } else {
        passInput.type = "password";
        icon.classList.replace("fa-eye-slash", "fa-eye");
    }
}

// Redirect logic
<?php if($success): ?>
    setTimeout(function(){
        window.location.href = 'login.php';
    }, 1500);
<?php endif; ?>
</script>

</body>
</html>