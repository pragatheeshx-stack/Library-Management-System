<?php
// Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "librarydb";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "Connection failed: " . $conn->connect_error]));
}

// 2. API 
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    // Fetch Requests
    if ($_GET['action'] == 'fetch') {
        $result = $conn->query("SELECT * FROM acquisition ORDER BY id DESC");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    // Add Request
    if ($_GET['action'] == 'add') {
        $data = json_decode(file_get_contents("php://input"), true);
        if(!empty($data['student_name'])) {
            $stmt = $conn->prepare("INSERT INTO acquisition (student_name, book_title, author, department, quantity, request_date) VALUES (?, ?, ?, ?, ?, CURDATE())");
            $stmt->bind_param("ssssi", $data['student_name'], $data['book_title'], $data['author'], $data['department'], $data['quantity']);
            
            if($stmt->execute()) {
                echo json_encode(["status" => "success"]);
            } else {
                echo json_encode(["status" => "error", "message" => $conn->error]);
            }
        }
        exit;
    }

    // Delete Request
    if ($_GET['action'] == 'delete') {
        $data = json_decode(file_get_contents("php://input"), true);
        $stmt = $conn->prepare("DELETE FROM acquisition WHERE id = ?");
        $stmt->bind_param("i", $data['id']);
        $stmt->execute();
        echo json_encode(["status" => "success"]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Book Request | Library System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: "Segoe UI", sans-serif; }
        body { 
            min-height: 100vh; 
            background: url("https://images.unsplash.com/photo-1521587760476-6c12a4b040da") no-repeat center center/cover fixed; 
            color: white; 
        }
        body::after { content: ""; position: fixed; width: 100%; height: 100%; background: rgba(10, 20, 30, 0.85); top: 0; left: 0; z-index: -1; }

        /* Menu Styles */
        .menu-btn { position: fixed; top: 20px; left: 25px; font-size: 26px; cursor: pointer; z-index: 1001; background: rgba(0,0,0,0.3); padding: 5px 12px; border-radius: 8px; backdrop-filter: blur(5px); }
        .sidebar { position: fixed; top: 0; left: 0; width: 250px; height: 100%; background: linear-gradient(180deg, rgba(30,60,90,0.95), rgba(10,20,30,0.95)); padding-top: 80px; transform: translateX(-100%); transition: 0.4s; z-index: 1000; backdrop-filter: blur(10px); }
        .sidebar.active { transform: translateX(0); }
        .sidebar a { display: block; padding: 15px 25px; color: white; text-decoration: none; transition: 0.3s; }
        .sidebar a:hover { background: #ffd700; color: black; }
        .overlay-click { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); opacity: 0; visibility: hidden; z-index: 900; }
        .overlay-click.active { opacity: 1; visibility: visible; }

        header { padding: 60px 0 20px; text-align: center; font-size: 28px; font-weight: 800; color: #ffd700; text-transform: uppercase; letter-spacing: 2px; }
        .container { padding: 0 40px 40px; }
        .section-title { color: #ffd700; margin: 25px 0 15px; border-left: 5px solid #ffd700; padding-left: 15px; font-size: 20px; font-weight: 600; }
        
        .glass-card { background: rgba(255, 255, 255, 0.08); padding: 25px; border-radius: 15px; border: 1px solid rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); margin-bottom: 30px; }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        
        input, select { padding: 12px; border-radius: 8px; border: 1px solid rgba(255, 255, 255, 0.2); background: rgba(0, 0, 0, 0.5); color: white; outline: none; width: 100%; }
        select option { background: #1a2a3a; }
        input:focus { border-color: #ffd700; }
        
        .btn-req { background: #ffd700; color: black; border: none; padding: 14px; border-radius: 8px; font-weight: bold; cursor: pointer; width: 100%; margin-top: 20px; text-transform: uppercase; transition: 0.3s; }
        .btn-req:hover { background: #ffae00; transform: translateY(-2px); }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; color: #ffd700; padding: 15px; border-bottom: 2px solid rgba(255, 215, 0, 0.3); font-size: 14px; }
        td { padding: 15px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); font-size: 15px; }
        .delete-btn { background: #ef4444; border: none; color: white; padding: 8px 12px; border-radius: 6px; cursor: pointer; transition: 0.3s; }
        .delete-btn:hover { background: #dc2626; }
    </style>
</head>
<body>

<div class="menu-btn" onclick="toggleMenu()">☰ MENU</div>

<div class="sidebar" id="sidebar">
    <div style="text-align:center; color:#ffd700; font-weight:bold; padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 10px;">ADMIN PANEL</div>
    <a href="admin.html">🏠 Home</a>
    <a href="acquisition.php"> Acquisition</a>
    <a href="circulation.php"> Circulation</a>
    <a href="cataloging.php"> Cataloging</a>
    <a href="vendor.php"> Vendor</a>
    <a href="periodical.php"> Periodical</a>
    <hr style="opacity: 0.1; margin: 10px 0;">
    <a href="login.php" style="color:#ff6b6b;">🚪 Logout</a>
</div>

<div class="overlay-click" id="overlayClick" onclick="toggleMenu()"></div>

<header><i class="fa-solid fa-cart-shopping"></i> Acquisition & Student Requests</header>

<div class="container">
    <div class="section-title">New Book Request</div>
    <div class="glass-card">
        <div class="form-row">
            <input type="text" id="sName" placeholder="Student Name / ID">
            <input type="text" id="sBook" placeholder="Book Title">
            <input type="text" id="sAuthor" placeholder="Author">
            <select id="sDept">
                <option value="">Select Department</option>
                <option value="TAM">Tamil</option>
                <option value="ENG">English</option>
                <option value="MAT">Maths</option>
                <option value="BCA">BCA</option>
                <option value="CS">Computer Science</option>
                <option value="PHY">Physics</option>
                <option value="CHE">Chemistry</option>
                <option value="BCOM">B.Com</option>
            </select>
            <input type="number" id="sQty" placeholder="Quantity" min="1">
        </div>
        <button class="btn-req" onclick="submitRequest()">Submit Request</button>
    </div>

    <div class="section-title">Request History</div>
    <div class="glass-card" style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>Book Title</th>
                    <th>Author</th>
                    <th>Dept</th>
                    <th>Qty</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="requestTable">
                </tbody>
        </table>
    </div>
</div>

<script>
function toggleMenu() {
    document.getElementById("sidebar").classList.toggle("active");
    document.getElementById("overlayClick").classList.toggle("active");
}

window.onload = loadTable;

function loadTable() {
    // Current file fetch 
    fetch('acquisition.php?action=fetch')
    .then(res => res.json())
    .then(data => {
        const tableBody = document.getElementById("requestTable");
        tableBody.innerHTML = ""; 
        data.forEach(row => {
            tableBody.innerHTML += `
                <tr>
                    <td>${row.student_name}</td>
                    <td>${row.book_title}</td>
                    <td>${row.author}</td>
                    <td><span style="background:rgba(255,215,0,0.1); padding:4px 8px; border-radius:4px; color:#ffd700;">${row.department}</span></td>
                    <td>${row.quantity}</td>
                    <td><button class="delete-btn" onclick="deleteRequest(${row.id})"><i class="fa-solid fa-trash"></i></button></td>
                </tr>
            `;
        });
    })
    .catch(err => console.error("Error loading table:", err));
}

function submitRequest() {
    const data = {
        student_name: document.getElementById("sName").value,
        book_title: document.getElementById("sBook").value,
        author: document.getElementById("sAuthor").value,
        department: document.getElementById("sDept").value,
        quantity: document.getElementById("sQty").value
    };

    if (!data.student_name || !data.book_title || !data.department || !data.quantity) {
        alert("Please fill all required fields!");
        return;
    }

    fetch('acquisition.php?action=add', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(res => {
        if(res.status === "success") {
            alert("Request Registered!");
           
            document.getElementById("sName").value = "";
            document.getElementById("sBook").value = "";
            document.getElementById("sAuthor").value = "";
            document.getElementById("sDept").value = "";
            document.getElementById("sQty").value = "";
            loadTable(); // 
        } else {
            alert("Database Error!");
        }
    })
    .catch(err => console.error("Error submitting request:", err));
}

function deleteRequest(id) {
    if(confirm("Are you sure you want to remove this request?")) {
        fetch('acquisition.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id })
        })
        .then(res => res.json())
        .then(res => {
            if(res.status === "success") {
                loadTable();
            }
        });
    }
}
</script>
</body>
</html>