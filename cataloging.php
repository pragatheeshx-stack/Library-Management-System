<?php
// 1. Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "librarydb";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

// 2. API Actions
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    // Fetch Books from Database
    if ($_GET['action'] == 'fetch') {
        $result = $conn->query("SELECT * FROM books ORDER BY accn_no ASC");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    // Add Book with Duplicate Check
    if ($_GET['action'] == 'add') {
        $data = json_decode(file_get_contents("php://input"), true);
        $acc = $data['acc'];

        // Duplicate Check: accn
        $check = $conn->query("SELECT * FROM books WHERE accn_no = '$acc'");
        if ($check->num_rows > 0) {
            echo json_encode(["status" => "error", "message" => "The  Accession Number Already Exists"]);
        } else {
            $stmt = $conn->prepare("INSERT INTO books (accn_no, title, author, edition, publisher, price) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $acc, $data['title'], $data['author'], $data['edition'], $data['publisher'], $data['price']);
            $stmt->execute();
            echo json_encode(["status" => "success"]);
        }
        exit;
    }

    // Delete Book by Acc No
    if ($_GET['action'] == 'delete') {
        $acc = $_GET['acc'];
        $conn->query("DELETE FROM books WHERE accn_no = '$acc'");
        echo json_encode(["status" => "success"]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cataloging System | Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { 
            background: url("https://images.unsplash.com/photo-1507842217343-583bb7270b66") no-repeat center fixed;
            background-size: cover; color: white; min-height: 100vh;
        }
        body::after { content: ""; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: -1; }
        
        .container { width: 90%; max-width: 1200px; margin: 80px auto 40px; }
        header { text-align: center; color: #ffd700; margin-bottom: 30px; text-transform: uppercase; }
        
        .action-bar { display: flex; gap: 15px; margin-bottom: 30px; }
        input#searchInput { flex: 1; padding: 15px; border-radius: 10px; border: none; background: rgba(0,0,0,0.6); color: white; border: 1px solid rgba(255,255,255,0.1); outline: none; }
        
        .btn { padding: 12px 25px; border-radius: 10px; border: none; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .add-btn { background: #ffd700; color: black; }
        .del-btn { background: #ff4d4d; color: white; }
        .btn:hover { transform: scale(1.05); opacity: 0.9; }

        .results { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; }
        .card { background: rgba(255,255,255,0.08); padding: 25px; border-radius: 15px; border: 1px solid rgba(255,255,255,0.1); backdrop-filter: blur(10px); position: relative; }
        .card h3 { color: #ffd700; margin-bottom: 12px; border-bottom: 1px solid rgba(255,215,0,0.2); padding-bottom: 5px; }
        .card p { font-size: 14px; margin: 6px 0; color: #ddd; }
        .price-tag { color: #ffd700; font-weight: bold; font-size: 18px; margin-top: 10px; display: block; }


/* ===== MENU BUTTON ===== */
.menu-btn{
    position:absolute;
    top:20px;
    left:25px;
    font-size:26px;
    color:white;
    cursor:pointer;
    z-index:1001;
    display:flex;
    align-items:center;
    gap:8px;
    font-weight:600;
}

.menu-text{
    font-size:16px;
    display:none;
    letter-spacing:1px;
}

.menu-btn.active .menu-text{
    display:inline;
}

/* ===== SIDEBAR ===== */
.sidebar{
    position:fixed;
    top:0;
    left:0;
    width:250px;
    height:100%;
    backdrop-filter:blur(20px);
    background:linear-gradient(180deg,rgba(30,60,90,0.95),rgba(10,20,30,0.95));
    padding-top:80px;
    transform:translateX(-100%);
    transition:transform 0.4s ease;
    z-index:1000;
}

.sidebar.active{
    transform:translateX(0);
}

.sidebar a{
    display:block;
    padding:15px 25px;
    color:white;
    text-decoration:none;
    font-size:16px;
    transition:0.3s;
}

.sidebar a:hover{
    background:#ffd700;
    color:black;
}

.sidebar a.active{
    background:#ffd700;
    color:black;
}

/* CLICK OUTSIDE */
.overlay-click{
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.4);
    opacity:0;
    visibility:hidden;
    transition:0.3s;
    z-index:900;
}

.overlay-click.active{
    opacity:1;
    visibility:visible;
}
        
        /* Modal Styles */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 2000; justify-content: center; align-items: center; }
        .modal-content { background: #1a2a3a; padding: 30px; border-radius: 20px; width: 450px; border: 1px solid #ffd700; }
        .modal-content h2 { color: #ffd700; margin-bottom: 20px; text-align: center; }
        .modal-content input { width: 100%; margin-bottom: 12px; padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.3); color: white; outline: none; }
    </style>
</head>
<body>

    <div class="container">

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
    <a href="login.php" onclick="switchPage(this,'Logout Successful')" style="color: #ff6b6b;">🚪 Logout</a>
</div>

<div class="overlay-click" id="overlayClick" onclick="closeMenu()"></div>

        <header><h1>📚 Cataloging Management</h1></header>

        <div class="action-bar">
            <input type="text" id="searchInput" placeholder="Search by Title, Author or Acc No..." onkeyup="filterBooks()">
            <button class="btn add-btn" onclick="openModal('addModal')">+ ADD BOOK</button>
            <button class="btn del-btn" onclick="openModal('deleteModal')"><i class="fas fa-trash"></i> DELETE BY ACC NO</button>
        </div>

        <div class="results" id="results">
            </div>
    </div>

    <div class="modal" id="addModal">
        <div class="modal-content">
            <h2>Add New Book</h2>
            <input type="text" id="newAcc" placeholder="Acc No (Unique)">
            <input type="text" id="newTitle" placeholder="Book Title">
            <input type="text" id="newAuthor" placeholder="Author">
            <input type="text" id="newEdition" placeholder="Edition Year">
            <input type="text" id="newPublisher" placeholder="Publisher">
            <input type="number" id="newPrice" placeholder="Price (₹)">
            <div style="display:flex; gap:10px;">
                <button class="btn add-btn" style="flex:1" onclick="addBook()">SAVE BOOK</button>
                <button class="btn" style="flex:1; background:#555; color:white;" onclick="closeModal('addModal')">CANCEL</button>
            </div>
        </div>
    </div>

    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <h2>Delete Book</h2>
            <p style="text-align:center; margin-bottom:15px; font-size:14px; color:#ffb3b3;">Enter the Accession Number to delete the book.</p>
            <input type="text" id="delAccInput" placeholder="Enter Acc No to Delete">
            <div style="display:flex; gap:10px;">
                <button class="btn del-btn" style="flex:1" onclick="confirmDelete()">CONFIRM DELETE</button>
                <button class="btn" style="flex:1; background:#555; color:white;" onclick="closeModal('deleteModal')">CANCEL</button>
            </div>
        </div>
    </div>

<script>

    function toggleMenu(){
    let sidebar = document.getElementById("sidebar");
    let overlay = document.getElementById("overlayClick");
    let menuBtn = document.querySelector(".menu-btn");

    sidebar.classList.toggle("active");
    overlay.classList.toggle("active");
    menuBtn.classList.toggle("active");
}

function closeMenu(){
    document.getElementById("sidebar").classList.remove("active");
    document.getElementById("overlayClick").classList.remove("active");
    document.querySelector(".menu-btn").classList.remove("active");
}


let allBooks = []; 

window.onload = loadBooks;

// 1. Load Data
function loadBooks() {
    fetch('cataloging.php?action=fetch')
        .then(res => res.json())
        .then(data => {
            allBooks = data; 
            displayResults(allBooks);
        });
}

// 2. Display Cards
function displayResults(data) {
    let resultsDiv = document.getElementById("results");
    if(data.length === 0) {
        resultsDiv.innerHTML = "<h3 style='grid-column: 1/-1; text-align:center;'>No Books Found!</h3>";
        return;
    }
    resultsDiv.innerHTML = data.map(book => `
        <div class="card">
            <h3>${book.title}</h3>
            <p><strong>Author:</strong> ${book.author}</p>
            <p><strong>Acc No:</strong> #${book.accn_no}</p>
            <p><strong>Edition:</strong> ${book.edition}</p>
            <p><strong>Publisher:</strong> ${book.publisher}</p>
            <span class="price-tag">₹ ${book.price}</span>
        </div>
    `).join('');
}

// 3. Search Filter
function filterBooks() {
    let term = document.getElementById("searchInput").value.toLowerCase();
    let filtered = allBooks.filter(b => 
        b.title.toLowerCase().includes(term) || 
        b.author.toLowerCase().includes(term) || 
        b.accn_no.toString().includes(term)
    );
    displayResults(filtered);
}

// 4. Add Book with Duplicate Check
function addBook() {
    const data = {
        acc: document.getElementById("newAcc").value,
        title: document.getElementById("newTitle").value,
        author: document.getElementById("newAuthor").value,
        edition: document.getElementById("newEdition").value,
        publisher: document.getElementById("newPublisher").value,
        price: document.getElementById("newPrice").value
    };

    if(!data.acc || !data.title) return alert("Fill essential details!");

    fetch('cataloging.php?action=add', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(res => {
        if(res.status === "success") {
            alert("Book added successfully!");
            closeModal('addModal');
            loadBooks();
        } else {
            alert("Error: " + res.message); // 
        }
    });
}

// 5. Delete Book Logic
function confirmDelete() {
    let acc = document.getElementById("delAccInput").value;
    if(!acc) return alert("Please enter Acc No!");

    if(confirm("Conform Delete (Acc No: " + acc + ") This Book")) {
        fetch(`cataloging.php?action=delete&acc=${acc}`)
            .then(res => res.json())
            .then(() => {
                alert("Book deleted!");
                closeModal('deleteModal');
                loadBooks();
            });
    }
}

// UI Functions
function openModal(id) { document.getElementById(id).style.display = "flex"; }
function closeModal(id) { document.getElementById(id).style.display = "none"; }
</script>
</body>
</html>