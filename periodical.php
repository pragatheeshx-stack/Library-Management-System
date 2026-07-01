<?php
// 1. Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "librarydb";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 2. API Handler
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    // FETCH: Get all periodicals
    if ($_GET['action'] == 'fetch') {
        $result = $conn->query("SELECT * FROM periodicals ORDER BY id DESC");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    // ADD: Save with Duplicate Check (Volume & Issue)
    if ($_GET['action'] == 'add') {
        $data = json_decode(file_get_contents("php://input"), true);
        $name = $data['name'];
        $type = $data['type'];
        $vol = $data['vol_no'];
        $issue = $data['issue_no'];
        $date = $data['p_date'];
        $price = $data['price'];

        $check = $conn->query("SELECT * FROM periodicals WHERE vol_no = '$vol' AND issue_no = '$issue'");
        
        if ($check->num_rows > 0) {
            echo json_encode(["status" => "error", "message" => "This Volume & Issue already exists in Database!"]);
        } else {
            $stmt = $conn->prepare("INSERT INTO periodicals (name, type, vol_no, issue_no, p_date, price) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssd", $name, $type, $vol, $issue, $date, $price);
            
            if($stmt->execute()) {
                echo json_encode(["status" => "success"]);
            } else {
                echo json_encode(["status" => "error", "message" => "DB Error: " . $conn->error]);
            }
        }
        exit;
    }

    // DELETE: Remove record with Vol and Issue No
    if ($_GET['action'] == 'delete') {
        $data = json_decode(file_get_contents("php://input"), true);
        $vol = $data['vol_no'];
        $issue = $data['issue_no'];

        $stmt = $conn->prepare("DELETE FROM periodicals WHERE vol_no = ? AND issue_no = ?");
        $stmt->bind_param("ss", $vol, $issue);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            echo json_encode(["status" => "success"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Record not found! Check Vol/Issue No."]);
        }
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library | Periodical System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #ffd700;
            --accent: #ffae00;
            --card-bg: rgba(255, 255, 255, 0.05);
            --border: rgba(255, 255, 255, 0.1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

        body {
            background: radial-gradient(circle at top right, #1e293b, #0f172a);
            color: #f8fafc;
            min-height: 100vh;
            padding: 20px;
        }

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
            background: linear-gradient(180deg, rgba(30, 60, 90, 0.95), rgba(10, 20, 30, 0.95));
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

        /* Main UI Components */
        main { margin-top: 60px; padding: 20px; }

        header h1 { 
            color: var(--primary); font-size: 26px; margin-bottom: 30px;
            display: flex; align-items: center; gap: 15px;
        }

        .dashboard-grid {
            display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 25px; margin-bottom: 30px;
        }

        .glass-panel {
            background: var(--card-bg); border: 1px solid var(--border);
            border-radius: 20px; padding: 25px; backdrop-filter: blur(15px);
        }

        .panel-title {
            font-size: 18px; font-weight: 600; margin-bottom: 20px;
            display: flex; align-items: center; gap: 10px;
            justify-content: space-between;
        }

        .input-group {
            display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;
        }

        input, select {
            background: rgba(255, 255, 255, 0.05); border: 1px solid var(--border);
            padding: 12px 15px; border-radius: 10px; color: white; outline: none;
            width: 100%; font-size: 14px;
        }

        select option { background: #1e293b; color: white; }

        input:focus, select:focus { border-color: var(--primary); }

        .search-box {
            width: 250px;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 13px;
        }

        .btn {
            margin-top: 20px; padding: 12px; border-radius: 10px; border: none;
            font-weight: 700; cursor: pointer; transition: 0.3s; text-transform: uppercase;
        }

        .btn-add { background: linear-gradient(135deg, var(--primary), var(--accent)); color: #000; width: 100%; }
        .btn-del { background: #ef4444; color: white; width: 100%; }

        /* Table Styling */
        .table-wrapper { overflow-x: auto; margin-top: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: #94a3b8; font-size: 13px; border-bottom: 1px solid var(--border); }
        td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.02); font-size: 14px; }
        .vol-tag { color: var(--primary); font-weight: bold; }
    </style>
</head>
<body>

    <div class="menu-btn" onclick="toggleMenu()">
        <i class="fa-solid fa-bars"></i> 
        <span class="menu-text">MENU</span>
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
        <a href="login.php" style="color: #ff6b6b;">🚪 Logout</a>
    </div>

    <div class="overlay-click" id="overlayClick" onclick="closeMenu()"></div>

    <main>
        <header>
            <h1><i class="fa-solid fa-layer-group"></i> PERIODICAL CONTROL SYSTEM</h1>
        </header>

        <div class="dashboard-grid">
            <div class="glass-panel">
                <div class="panel-title"><span><i class="fa-solid fa-circle-plus" style="color:var(--primary)"></i> Add New Periodical</span></div>
                <div class="input-group">
                    <input type="text" id="p_name" placeholder="Periodical Name">
                    <select id="p_type">
                        <option value="Newspaper">Newspaper</option>
                        <option value="Magazine">Magazine</option>
                        <option value="Journal">Journal</option>
                    </select>
                    <input type="text" id="vol_no" placeholder="Volume No">
                    <input type="text" id="issue_no" placeholder="Issue No">
                    <input type="date" id="p_date">
                    <input type="number" id="p_price" placeholder="Price (INR)">
                </div>
                <button class="btn btn-add" onclick="savePeriodical()">Register Periodical</button>
            </div>

            <div class="glass-panel">
                <div class="panel-title"><span><i class="fa-solid fa-trash-can" style="color:#ef4444"></i> Delete Periodical</span></div>
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <input type="text" id="del_vol" placeholder="Enter Volume No">
                    <input type="text" id="del_issue" placeholder="Enter Issue No">
                    <button class="btn btn-del" onclick="deletePeriodical()">Remove Record</button>
                </div>
            </div>
        </div>

        <div class="glass-panel">
            <div class="panel-title">
                <span><i class="fa-solid fa-list-ul"></i> Periodical Inventory</span>
                <input type="text" id="searchInput" class="search-box" onkeyup="filterPeriodicals()" placeholder="🔍 Search Periodical Name...">
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>NAME</th>
                            <th>TYPE</th>
                            <th>VOL NO</th>
                            <th>ISSUE NO</th>
                            <th>DATE</th>
                            <th>PRICE</th>
                        </tr>
                    </thead>
                    <tbody id="periodicalTable"></tbody>
                </table>
            </div>
        </div>
    </main>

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

        window.onload = loadPeriodicals;

        // Fetch Data
        function loadPeriodicals() {
            fetch('periodical.php?action=fetch')
            .then(res => res.json())
            .then(data => {
                const table = document.getElementById("periodicalTable");
                table.innerHTML = "";
                data.forEach(p => {
                    table.innerHTML += `<tr>
                        <td>${p.name}</td>
                        <td>${p.type}</td>
                        <td class="vol-tag">#${p.vol_no}</td>
                        <td>${p.issue_no}</td>
                        <td>${p.p_date}</td>
                        <td>₹${p.price}</td>
                    </tr>`;
                });
            });
        }

        // Search Filter
        function filterPeriodicals() {
            let filter = document.getElementById("searchInput").value.toUpperCase();
            let tr = document.getElementById("periodicalTable").getElementsByTagName("tr");

            for (let i = 0; i < tr.length; i++) {
                let td = tr[i].getElementsByTagName("td")[0]; 
                if (td) {
                    let txtValue = td.textContent || td.innerText;
                    tr[i].style.display = (txtValue.toUpperCase().indexOf(filter) > -1) ? "" : "none";
                }
            }
        }

        // Add Periodical
        function savePeriodical() {
            const data = {
                name: document.getElementById("p_name").value,
                type: document.getElementById("p_type").value,
                vol_no: document.getElementById("vol_no").value,
                issue_no: document.getElementById("issue_no").value,
                p_date: document.getElementById("p_date").value,
                price: document.getElementById("p_price").value
            };

            if(!data.name || !data.vol_no || !data.issue_no) return alert("Fill essential details!");

            fetch('periodical.php?action=add', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(res => res.json()).then(res => {
                if(res.status === "success") {
                    alert("Registered!");
                    loadPeriodicals();
                    document.getElementById("p_name").value = "";
                    document.getElementById("vol_no").value = "";
                    document.getElementById("issue_no").value = "";
                } else alert(res.message);
            });
        }

        // Delete Periodical
        function deletePeriodical() {
            const vol = document.getElementById("del_vol").value;
            const issue = document.getElementById("del_issue").value;
            if(!vol || !issue) return alert("Enter Vol & Issue!");

            if(confirm("Confirm Delete Vol #" + vol + " Issue #" + issue + "?")) {
                fetch('periodical.php?action=delete', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({vol_no: vol, issue_no: issue})
                })
                .then(res => res.json()).then(res => {
                    if(res.status === "success") {
                        alert("Deleted!");
                        loadPeriodicals();
                    } else alert(res.message);
                });
            }
        }
    </script>
</body>
</html>