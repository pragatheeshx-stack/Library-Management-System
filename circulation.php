<?php
// 1. Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "librarydb";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

// 2. API Logic
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    // Fetch all records
    if ($_GET['action'] == 'fetch') {
        $result = $conn->query("SELECT * FROM circulation ORDER BY id DESC");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    // Issue Book with Duplicate Checks
    if ($_GET['action'] == 'issue') {
        $data = json_decode(file_get_contents("php://input"), true);
        $mid = $data['memberId'];
        $acc = $data['acc'];

        // Check if Member already has an issued book
        $checkMember = $conn->query("SELECT * FROM circulation WHERE member_id='$mid' AND status='Issued'");
        if ($checkMember->num_rows > 0) {
            echo json_encode(["status" => "error", "message" => "This Member Already has a book!"]);
            exit;
        }

        // Check if Accession Number is already issued
        $checkAcc = $conn->query("SELECT * FROM circulation WHERE acc_no='$acc' AND status='Issued'");
        if ($checkAcc->num_rows > 0) {
            echo json_encode(["status" => "error", "message" => "This Book  (Acc No) Already given!"]);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO circulation (member_id, member_name, book_title, book_author, acc_no, issue_date, status) VALUES (?, ?, ?, ?, ?, ?, 'Issued')");
        $stmt->bind_param("ssssss", $mid, $data['memberName'], $data['title'], $data['author'], $acc, $data['issueDate']);
        $stmt->execute();
        echo json_encode(["status" => "success"]);
        exit;
    }

    // Return Book
    if ($_GET['action'] == 'return') {
        $data = json_decode(file_get_contents("php://input"), true);
        $stmt = $conn->prepare("UPDATE circulation SET return_date = ?, status = 'Returned' WHERE acc_no = ? AND status = 'Issued'");
        $stmt->bind_param("ss", $data['returnDate'], $data['acc']);
        $stmt->execute();
        echo json_encode(["status" => ($stmt->affected_rows > 0 ? "success" : "error")]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Premium Circulation System</title>
<style>
    /* UI & Sidebar Styling */
    *{margin:0;padding:0;box-sizing:border-box;font-family:"Poppins", sans-serif;}
    body{height: 100vh; background: url("https://images.unsplash.com/photo-1521587760476-6c12a4b040da") no-repeat center center/cover fixed; color: white; overflow-x: hidden;}
    body::after{content: ""; position: fixed; width: 100%; height: 100%; background: rgba(10, 20, 30, 0.9); top: 0; left: 0; z-index: -1;}

    /* Sidebar Styles */
    .menu-btn{position: fixed; top: 20px; left: 25px; font-size: 24px; color: #ffd700; cursor: pointer; z-index: 1001; font-weight: bold;}
    .sidebar{position: fixed; top: 0; left: 0; width: 260px; height: 100%; background: rgba(15, 32, 39, 0.95); backdrop-filter: blur(15px); padding-top: 80px; transform: translateX(-100%); transition: 0.4s ease; z-index: 1000; border-right: 1px solid rgba(255,215,0,0.3);}
    .sidebar.active{ transform: translateX(0); }
    .sidebar a {display: block; padding: 15px 30px; color: white; text-decoration: none; transition: 0.3s; font-size: 16px;}
    .sidebar a:hover { background: #ffd700; color: black; font-weight: bold; }
    .overlay{position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); display: none; z-index: 999;}
    .overlay.active{ display: block; }

    header{padding-top: 50px; text-align: center; font-size: 30px; font-weight: 800; color: #ffd700; text-shadow: 2px 2px 10px rgba(0,0,0,0.5);}
    .container{padding: 30px; max-width: 1200px; margin: auto;}
    
    .buttons-row {display: flex; justify-content: center; gap: 20px; margin-bottom: 30px;}
    .btn-action {padding: 12px 28px; border: none; border-radius: 30px; font-weight: bold; cursor: pointer; background: linear-gradient(45deg, #ffd700, #ffae00); color: black; transition: 0.3s;}
    .btn-action:hover {transform: scale(1.05); box-shadow: 0 0 20px rgba(255, 215, 0, 0.5);}

    .glass-card {background: rgba(255, 255, 255, 0.07); padding: 25px; border-radius: 20px; border: 1px solid rgba(255, 255, 255, 0.1); backdrop-filter: blur(15px); margin-bottom: 30px;}
    .form-grid {display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;}
    input {padding: 12px; border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.2); background: rgba(0, 0, 0, 0.5); color: white; outline: none; width: 100%;}
    
    table {width: 100%; border-collapse: collapse; margin-top: 15px;}
    th {text-align: left; color: #ffd700; padding: 15px; border-bottom: 2px solid #ffd700; font-size: 14px;}
    td {padding: 12px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); font-size: 14px;}
    .status-issued { color: #ff4d4d; font-weight: bold; }
    .status-returned { color: #00ff88; font-weight: bold; }
</style>
</head>
<body>

<div class="menu-btn" onclick="toggleSidebar()">☰ MENU</div>

<div class="sidebar" id="sidebar">
    <div style="text-align:center; padding: 20px; color:#ffd700; font-size:20px; font-weight:bold; border-bottom:1px solid rgba(255,215,0,0.2);">LIB-SOFT</div>
    <a href="admin.html">🏠 Home</a>
    <a href="acquisition.php"> Acquisition</a>
    <a href="circulation.php"> Circulation</a>
    <a href="cataloging.php"> Cataloging</a>
    <a href="vendor.php"> Vendor</a>
    <a href="periodical.php"> Periodical</a>
    <a href="login.php" style="color: #ff4d4d; margin-top: 20px;">🚪 Logout</a>
</div>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<header>📚 CIRCULATION MANAGEMENT</header>

<div class="container">
    <div class="buttons-row">
        <button class="btn-action" onclick="showForm('issueForm')">📖 ISSUE BOOK</button>
        <button class="btn-action" onclick="showForm('returnForm')">🔄 RETURN BOOK</button>
    </div>

    <div class="glass-card" id="issueForm" style="display:none;">
        <h3 style="color:#ffd700; margin-bottom:15px;">New Issue Entry</h3>
        <div class="form-grid">
            <input type="text" id="memberId" placeholder="Member ID">
            <input type="text" id="memberName" placeholder="Member Name">
            <input type="text" id="bookTitle" placeholder="Book Title">
            <input type="text" id="bookAuthor" placeholder="Book Author">
            <input type="text" id="accNo" placeholder="Acc No (Duplicate Check)">
            <input type="date" id="issueDateInput">
        </div>
        <button class="btn-action" style="margin-top:20px; width:100%;" onclick="issueBook()">SAVE RECORD</button>
    </div>

    <div class="glass-card" id="returnForm" style="display:none;">
        <h3 style="color:#ffd700; margin-bottom:15px;">Update Return Status</h3>
        <div class="form-grid">
            <input type="text" id="rAcc" placeholder="Enter Accession Number">
        </div>
        <button class="btn-action" style="margin-top:20px; width:100%;" onclick="returnBook()">UPDATE RETURN</button>
    </div>

    <div class="glass-card">
        <h3 style="color:#ffd700; margin-bottom:15px;">Circulation History</h3>
        <input type="text" id="searchInput" placeholder="🔍 Search records..." onkeyup="searchRecords()" style="margin-bottom:20px;">
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Member ID</th>
                        <th>Member Name</th>
                        <th>Book Title</th>
                        <th>Author</th>
                        <th>Acc No</th>
                        <th>Issue Date</th>
                        <th>Return Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="recordTable"></tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("active");
    document.getElementById("overlay").classList.toggle("active");
}

function showForm(id){
    document.getElementById("issueForm").style.display = (id === 'issueForm') ? "block" : "none";
    document.getElementById("returnForm").style.display = (id === 'returnForm') ? "block" : "none";
}

window.onload = loadTable;

function loadTable() {
    fetch('circulation.php?action=fetch').then(res => res.json()).then(data => displayRecords(data));
}

function issueBook() {
    const data = {
        memberId: document.getElementById("memberId").value,
        memberName: document.getElementById("memberName").value,
        title: document.getElementById("bookTitle").value,
        author: document.getElementById("bookAuthor").value,
        acc: document.getElementById("accNo").value,
        issueDate: document.getElementById("issueDateInput").value 
    };

    if(!data.memberId || !data.acc) return alert("Fill essential details!");

    fetch('circulation.php?action=issue', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(res => {
        if(res.status === "success") { 
            alert("Success! Book Issued."); 
            location.reload(); 
        } else {
            alert("Error: " + res.message); 
        }
    });
}

function returnBook() {
    const acc = document.getElementById("rAcc").value;
    const date = new Date().toISOString().split('T')[0];

    fetch('circulation.php?action=return', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ acc: acc, returnDate: date })
    })
    .then(res => res.json()).then(res => {
        if(res.status === "success") { alert("Updated!"); location.reload(); }
        else alert("Book not found or already returned!");
    });
}

function displayRecords(data){
    const tableBody = document.getElementById("recordTable");
    tableBody.innerHTML = "";
    data.forEach(r => {
        const sClass = r.status === "Issued" ? "status-issued" : "status-returned";
        tableBody.innerHTML += `<tr>
            <td>${r.member_id}</td>
            <td>${r.member_name}</td>
            <td>${r.book_title}</td>
            <td>${r.book_author}</td>
            <td>${r.acc_no}</td>
            <td>${r.issue_date}</td>
            <td>${r.return_date || '-'}</td>
            <td class="${sClass}">${r.status}</td>
        </tr>`;
    });
}

function searchRecords(){
    let val = document.getElementById("searchInput").value.toLowerCase();
    fetch('circulation.php?action=fetch').then(res => res.json()).then(data => {
        let filtered = data.filter(r => 
            r.member_name.toLowerCase().includes(val) || 
            r.member_id.toLowerCase().includes(val) ||   
            r.acc_no.toLowerCase().includes(val)         
        );
        displayRecords(filtered);
    });
}
</script>
</body>
</html>