<?php

$host = "localhost";
$user = "root";
$pass = "";
$db   = "librarydb";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    // Fetch Vendors
    if ($_GET['action'] == 'fetch') {
        $result = $conn->query("SELECT * FROM vendor");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    // Add Vendor
    if ($_GET['action'] == 'add') {
        $data = json_decode(file_get_contents("php://input"), true);
        $stmt = $conn->prepare("INSERT INTO vendor (`Vendor Name`, `Phone`, `Email`) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $data['name'], $data['phone'], $data['email']);
        $stmt->execute();
        echo json_encode(["status" => "success"]);
        exit;
    }

    // Delete Vendor
    if ($_GET['action'] == 'delete') {
        $data = json_decode(file_get_contents("php://input"), true);
        $stmt = $conn->prepare("DELETE FROM vendor WHERE No = ?");
        $stmt->bind_param("i", $data['id']);
        $stmt->execute();
        echo json_encode(["status" => "deleted"]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Management | PHP</title>
    <style>

        /* ===== MENU BUTTON WITH TOGGLE TEXT ===== */
        .menu-btn {
            position: fixed;
            top: 25px;
            left: 25px;
            font-size: 24px;
            color: white;
            cursor: pointer;
            z-index: 1001;
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(0, 0, 0, 0.4);
            padding: 8px 15px;
            border-radius: 8px;
            backdrop-filter: blur(5px);
            transition: 0.3s;
        }

        .menu-text {
            font-size: 16px;
            font-weight: 600;
            display: none; /* Hidden by default */
            letter-spacing: 1px;
        }

        /* Show text when button has .active class */
        .menu-btn.active .menu-text {
            display: inline;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100%;
            backdrop-filter: blur(20px);
            background: linear-gradient(180deg, rgba(30, 60, 90, 0.95), rgba(30, 24, 10, 0.95));
            padding-top: 80px;
            transform: translateX(-100%);
            transition: transform 0.4s ease;
            z-index: 1000;
        }

        .sidebar.active {
            transform: translateX(0);
        }

        .sidebar a {
            display: block;
            padding: 15px 25px;
            color: white;
            text-decoration: none;
            font-size: 16px;
            transition: 0.3s;
        }

        .sidebar a:hover, .sidebar a.active {
            background: #ffd700;
            color: black;
        }

        /* CLICK OUTSIDE OVERLAY */
        .overlay-click {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            opacity: 0;
            visibility: hidden;
            transition: 0.3s;
            z-index: 900;
        }

        .overlay-click.active {
            opacity: 1;
            visibility: visible;
        }

        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { 
            background: url("https://images.unsplash.com/photo-1507842217343-583bb7270b66") no-repeat center fixed;
            background-size: cover; color: white; 
        }
        body::after { content: ""; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: -1; }
        .container { width: 90%; max-width: 1200px; margin: 40px auto; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid rgba(255, 215, 0, 0.3); padding-bottom: 20px; }
        header h1 { color: #ffd700; letter-spacing: 2px; font-size: 24px; }
        .btn { padding: 10px 20px; border-radius: 8px; border: none; cursor: pointer; font-weight: bold; transition: 0.3s; text-transform: uppercase; font-size: 13px; }
        .btn-add { background: #ffd700; color: #000; }
        .btn-delete { background: #ff4d4d; color: white; }
        .search-box { background: rgba(255,255,255,0.1); padding: 20px; border-radius: 15px; backdrop-filter: blur(10px); margin-bottom: 30px; }
        input { width: 100%; padding: 12px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.6); color: white; outline: none; }
        .results { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .card { background: rgba(255,255,255,0.08); padding: 20px; border-radius: 15px; border: 1px solid rgba(255,255,255,0.1); position: relative; transition: 0.3s; }
        .vendor-id { font-size: 11px; color: #ffd700; background: rgba(255,215,0,0.1); padding: 2px 8px; border-radius: 4px; display: inline-block; margin-bottom: 10px; }
        .delete-check { position: absolute; top: 15px; right: 15px; transform: scale(1.3); cursor: pointer; }
        .modal { display: none; position: fixed; z-index: 100; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); }
        .modal-content { background: #1a1a1a; margin: 10% auto; padding: 30px; border: 1px solid #ffd700; width: 400px; border-radius: 15px; }
    </style>
</head>
<body>
<div class="menu-btn" onclick="toggleMenu()">
    ☰ <span class="menu-text">MENU</span>
</div>

<div class="sidebar" id="sidebar">
    <div style="text-align: center; padding-bottom: 20px; color: #ffd700; font-weight: bold; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 10px;">
        ADMIN PANEL
    </div>
    <a href="admin.html">🏠 Home</a>
    <a href="acquisition.php"> Acquisition</a>
    <a href="circulation.php"> Circulation</a>
    <a href="cataloging.php"> Cataloging</a>
    <a href="vendor.php"> Vendor</a>
    <a href="periodical.php"> Periodical</a>
    <hr style="border: 0.1px solid rgba(255,255,255,0.1); margin: 10px 0;">
    <a href="" onclick="switchPage(this,'Logout Successful')" style="color: #ff6b6b;">🚪 Logout</a>
</div>

<div class="overlay-click" id="overlayClick" onclick="closeMenu()"></div>
<div id="vendorModal" class="modal">
    <div class="modal-content">
        <h2>Add New Vendor</h2>
        <input type="text" id="vName" placeholder="Vendor Name" style="margin-bottom:10px;">
        <input type="text" id="vPhone" placeholder="Phone Number" style="margin-bottom:10px;">
        <input type="email" id="vEmail" placeholder="Email Address" style="margin-bottom:10px;">
        <div style="display:flex; justify-content: space-between; margin-top:10px;">
            <button class="btn btn-add" onclick="saveVendor()">Save</button>
            <button class="btn btn-delete" onclick="closeModal()">Cancel</button>
        </div>
    </div>
</div>

<div class="container">
    <header>
        <h1>🤝 VENDOR DIRECTORY</h1>
        <div class="action-btns">
            <button class="btn btn-add" onclick="openModal()">+ Add Vendor</button>
            <button class="btn btn-delete" onclick="deleteSelected()">🗑 Delete</button>
        </div>
    </header>

    <div class="search-box">
        <input type="text" id="searchInput" placeholder="Search..." onkeyup="filterVendors()">
    </div>

    <div class="results" id="results"></div>
</div>

<script>

      // Menu Control with Text Toggle
        function toggleMenu(){
            let sidebar = document.getElementById("sidebar");
            let overlay = document.getElementById("overlayClick");
            let menuBtn = document.querySelector(".menu-btn");

            sidebar.classList.toggle("active");
            overlay.classList.toggle("active");
            menuBtn.classList.toggle("active"); // This toggles the visibility of the "MENU" text
        }

        function closeMenu(){
            document.getElementById("sidebar").classList.remove("active");
            document.getElementById("overlayClick").classList.remove("active");
            document.querySelector(".menu-btn").classList.remove("active");
        }
        
let allVendors = [];


window.onload = function() {
    fetch('vendor.php?action=fetch')
        .then(res => res.json())
        .then(data => {
            allVendors = data;
            displayResults(allVendors);
        });
};

function displayResults(data) {
    let resultsDiv = document.getElementById("results");
    resultsDiv.innerHTML = "";
    data.forEach(v => {
        resultsDiv.innerHTML += `
            <div class="card">
                <input type="checkbox" class="delete-check" value="${v.No}">
                <span class="vendor-id">SERIAL NO: ${v.No}</span>
                <h3 style="color:#ffd700;">${v['Vendor Name']}</h3> 
                <p>📞 ${v.Phone}</p>
                <p>✉️ ${v.Email}</p>
            </div>
        `;
    });
}

async function saveVendor() {
    const name = document.getElementById('vName').value;
    const phone = document.getElementById('vPhone').value;
    const email = document.getElementById('vEmail').value;

    await fetch('vendor.php?action=add', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ name, phone, email })
    });
    location.reload();
}

async function deleteSelected() {
    let checked = document.querySelectorAll('.delete-check:checked');
    for(let cb of checked) {
        await fetch('vendor.php?action=delete', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: cb.value})
        });
    }
    location.reload();
}

function openModal() { document.getElementById('vendorModal').style.display = 'block'; }
function closeModal() { document.getElementById('vendorModal').style.display = 'none'; }

function filterVendors() {
    let term = document.getElementById("searchInput").value.toLowerCase();
    let filtered = allVendors.filter(v => v['Vendor Name'].toLowerCase().includes(term));
    displayResults(filtered);
}
</script>
</body>
</html>