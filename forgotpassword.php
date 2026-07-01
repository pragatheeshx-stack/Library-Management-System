<?php
session_start();

// Database Connection
$conn = new mysqli("localhost", "root", "", "librarydb");

$status = "";

if (isset($_POST['reset_password'])) {
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $new_password = $conn->real_escape_string($_POST['new_password']);

    // Check if user exists with matching email and phone
    $check_user = "SELECT * FROM users WHERE email = '$email' AND phone = '$phone'";
    $result = $conn->query($check_user);

    if ($result->num_rows > 0) {
        // Update password
        $update_sql = "UPDATE users SET password = '$new_password' WHERE email = '$email'";
        if ($conn->query($update_sql)) {
            $status = "success";
        } else {
            $status = "error";
        }
    } else {
        $status = "not_found";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Library System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        
        body {
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(-45deg, #1e3c72, #2a5298, #0f2027, #203a43);
            background-size: 400% 400%;
            animation: bgMove 12s ease infinite;
            overflow: hidden;
        }

        @keyframes bgMove {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .container {
            width: 420px;
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(25px);
            padding: 40px;
            border-radius: 25px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.6);
            color: white;
            animation: fade 1.2s ease;
            text-align: center;
        }

        @keyframes fade {
            from { opacity: 0; transform: translateY(-40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header-icon {
            font-size: 50px;
            color: #ffd700;
            margin-bottom: 15px;
        }

        h2 { margin-bottom: 10px; font-weight: 600; }
        p { font-size: 13px; color: rgba(255,255,255,0.7); margin-bottom: 25px; }

        .input-group { position: relative; margin: 18px 0; text-align: left; }
        
        .input-group label {
            display: block;
            font-size: 12px;
            margin-bottom: 5px;
            color: #ffd700;
            font-weight: 500;
        }

        .input-group input {
            width: 100%;
            padding: 12px 40px 12px 40px;
            border-radius: 10px;
            border: none;
            outline: none;
            font-size: 14px;
            background: #fff;
            color: #333;
        }

        .input-group i.left-icon {
            position: absolute;
            left: 15px;
            top: 36px;
            color: #555;
            font-size: 16px;
        }

        /* Show/Hide Icon Styling */
        .eye-icon {
            position: absolute;
            right: 15px;
            top: 36px;
            color: #555;
            font-size: 16px;
            cursor: pointer;
        }

        button {
            width: 100%;
            margin-top: 20px;
            padding: 12px;
            border: none;
            border-radius: 50px;
            background: linear-gradient(45deg, #ffd700, #ff9900);
            font-weight: bold;
            font-size: 15px;
            cursor: pointer;
            transition: 0.3s;
            color: #000;
        }

        button:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 25px rgba(255, 165, 0, 0.5);
        }

        .back-link {
            display: block;
            margin-top: 20px;
            font-size: 13px;
            color: #ffd700;
            text-decoration: none;
            transition: 0.3s;
        }

        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="container">
    <div class="header-icon"><i class="fas fa-key"></i></div>
    <h2>Reset Password</h2>
    <p>Enter your details to recover your account</p>

    <form method="POST">
        <div class="input-group">
            <label>Registered Email</label>
            <input type="email" name="email" placeholder="email@example.com" required>
            <i class="fas fa-envelope left-icon"></i>
        </div>
        
        <div class="input-group">
            <label>Phone Number</label>
            <input type="tel" name="phone" placeholder="Your phone number" required>
            <i class="fas fa-phone left-icon"></i>
        </div>
        
        <div class="input-group">
            <label>New Password</label>
            <input type="password" id="password" name="new_password" placeholder="Enter new password" required>
            <i class="fas fa-lock left-icon"></i>
            <i class="fas fa-eye eye-icon" id="toggleIcon" onclick="togglePassword()"></i>
        </div>
        
        <button type="submit" name="reset_password">Update Password</button>
        
        <a href="login.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Login</a>
    </form>
</div>

<script>
    // Toggle Password Function
    function togglePassword() {
        const passwordInput = document.getElementById("password");
        const toggleIcon = document.getElementById("toggleIcon");
        
        if (passwordInput.type === "password") {
            passwordInput.type = "text";
            toggleIcon.classList.replace("fa-eye", "fa-eye-slash");
        } else {
            passwordInput.type = "password";
            toggleIcon.classList.replace("fa-eye-slash", "fa-eye");
        }
    }

    // Handle Alerts based on PHP status
    <?php if($status == "success"): ?>
        Swal.fire({
            icon: 'success',
            title: 'Password Updated',
            text: 'You can now login with your new password.',
            confirmButtonColor: '#ffd700'
        }).then(() => {
            window.location.href = 'login.php';
        });
    <?php elseif($status == "not_found"): ?>
        Swal.fire({
            icon: 'error',
            title: 'User Not Found',
            text: 'Email and Phone number do not match our records.',
            confirmButtonColor: '#ff9900'
        });
    <?php elseif($status == "error"): ?>
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Something went wrong. Please try again later.'
        });
    <?php endif; ?>
</script>

</body>
</html>