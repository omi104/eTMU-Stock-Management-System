<?php
session_start();

// Admin-only access
if (!isset($_SESSION['admin_id'])) 
{
    header("Location: index.php");
    exit;
}

$adminId = $_SESSION['admin_id'];

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "stock_db";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Fetch admin profile
$admin = $conn->query("SELECT name, post, wing, phone, email FROM admin WHERE adminId=$adminId")->fetch_assoc();

$message = "";

// Add new category
if (isset($_POST['add_category'])) {
    $name = trim($_POST['category_name']);
    $date = date('Y-m-d');

    $stmt = $conn->prepare("SELECT StockCategoryId FROM stockcategory WHERE Name = ?");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) $message = "Category with the same name already exists!";
    else {
        $stmt_insert = $conn->prepare("INSERT INTO stockcategory (Name, CreationDate) VALUES (?, ?)");
        $stmt_insert->bind_param("ss", $name, $date);
        $stmt_insert->execute();
        $stmt_insert->close();
        $message = "Category added successfully!";
    }
    $stmt->close();
}

// Add stock item
if (isset($_POST['add_stockitem'])) {
    $categoryId = $_POST['category_id'];
    $name = trim($_POST['item_name']);
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $quantity = (int)$_POST['quantity'];
    $capacity = trim($_POST['capacity']);
    $stockDate = $_POST['stock_date'];

    $stmt_insert = $conn->prepare("INSERT INTO stockitem (StockCategoryId, Name, Brand, Model, Quantity, Capacity, CreationDate) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt_insert->bind_param("isssiss", $categoryId, $name, $brand, $model, $quantity, $capacity, $stockDate);
    $stmt_insert->execute();
    $stmt_insert->close();

    $message = "Stock item added successfully!";
}

// Fetch categories with total quantity
$categories = $conn->query("
    SELECT c.StockCategoryId, c.Name, c.CreationDate, IFNULL(SUM(s.Quantity),0) AS TotalQuantity
    FROM stockcategory c
    LEFT JOIN stockitem s ON c.StockCategoryId = s.StockCategoryId
    GROUP BY c.StockCategoryId
    ORDER BY c.StockCategoryId DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Stock Management</title>
<style>
html, body { height: 100%; margin:0; font-family: Arial,sans-serif; background:#f0f2f5; }
body { display:flex; justify-content:center; padding:30px; }
.container { width:100%; max-width:1100px; display:flex; flex-direction:column; gap:25px; }

/* Profile Card */
.profile-card {
    background:#fff; padding:20px 25px; border-radius:12px; display:flex; justify-content:space-between; align-items:center;
    box-shadow:0 10px 25px rgba(0,0,0,0.08);
}
.profile-info h3 { margin:0; }
.profile-info div { font-size:14px; color:#555; }
.profile-actions button { margin-left:10px; }

/* Card */
.card { background:#fff; padding:25px; border-radius:12px; box-shadow:0 12px 30px rgba(0,0,0,0.08); transition:0.2s; }
.card:hover { transform: translateY(-3px); }
.card h2 { margin-top:0; text-align:center; color:#333; }

/* Inputs */
input[type="text"], input[type="number"], input[type="date"] {
    width:100%; padding:10px; margin:8px 0; border-radius:6px; border:1px solid #ccc; font-size:14px;
}
button { padding:10px 18px; border:none; border-radius:6px; cursor:pointer; font-size:14px; transition:0.2s; }
button:hover { opacity:0.85; }
.message { padding:10px; margin-bottom:15px; border-radius:6px; font-weight:bold; text-align:center; }
.success { background:#d4edda; color:#155724; }
.error { background:#f8d7da; color:#721c24; }

/* Table */
table { width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 10px 25px rgba(0,0,0,0.08); }
table th, table td { padding:12px 15px; text-align:left; }
table th { background:#007bff; color:#fff; font-weight:600; }
table tr:nth-child(even) { background:#f9f9f9; }

/* Stock Form / Items */
.stock-form, .stock-items { display:none; margin-top:10px; padding:12px; background:#f7f9fc; border-radius:8px; }
.stock-items ul { margin:0; padding-left:20px; }
.stock-items li { margin-bottom:5px; }
.qty-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 10px;               /* distance between quantity and button */
}

.qty-text {
    font-weight: 600;
    font-size: 15px;
    color: #333;
}

/* Refined plus button */
.plus-btn {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: #4caf50;
    color: #fff;
    border: none;
    font-size: 16px;
    font-weight: bold;
    line-height: 1;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s, transform 0.15s;
}

.plus-btn:hover {
    background: #43a047;
    transform: scale(1.1);
}

</style>
<script>
function toggleStockForm(btn,id){
    const f=document.getElementById('stock-form-'+id);
    if(f.style.display==='block'){ f.style.display='none'; btn.innerText='Add Stock Item'; }
    else { f.style.display='block'; btn.innerText='Remove Stock Item'; }
}
function toggleStockItems(btn,id){
    const l=document.getElementById('stock-items-'+id);
    if(l.style.display==='block'){ l.style.display='none'; btn.innerText='+'; }
    else{ l.style.display='block'; btn.innerText='-'; }
}
</script>
</head>
<body>
<div class="container">

<!-- Admin Profile -->
<div class="profile-card">
    <div class="profile-info">
        <h3><?=htmlspecialchars($admin['name'])?></h3>
        <div><?=$admin['post']?> | <?=$admin['wing']?></div>
        <div><?=$admin['phone']?> | <?=$admin['email']?></div>
    </div>
    <div class="profile-actions">
        <a href="?logout=1"><button style="background:#6c757d">Logout</button></a>
    </div>
</div>

<!-- Add Category -->
<div class="card">
<h2>Add New Category</h2>
<?php if($message): ?>
<div class="message <?=strpos($message,'already')!==false?'error':'success'?>"><?=$message?></div>
<?php endif; ?>
<form method="POST">
<input type="text" name="category_name" placeholder="Category Name" required>
<button type="submit" name="add_category">Add Category</button>
</form>
</div>

<!-- Categories Table -->
<h2>All Categories</h2>
<table>
<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Creation Date</th>
<th>Total Quantity</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php while($row=$categories->fetch_assoc()): ?>
<tr>
<td><?=$row['StockCategoryId']?></td>
<td><?=htmlspecialchars($row['Name'])?></td>
<td><?=$row['CreationDate']?></td>
<td>
    <div class="qty-wrapper">
        <span class="qty-text">
            <?php echo $row['TotalQuantity']; ?>
        </span>

        <?php if($row['TotalQuantity'] > 0): ?>
            <button 
                class="plus-btn" 
                title="View stock items"
                onclick="toggleStockItems(this, <?= $row['StockCategoryId'] ?>)">
                +
            </button>
        <?php endif; ?>
    </div>
</td>

<td>
<button onclick="toggleStockForm(this,<?=$row['StockCategoryId']?>)">Add Stock Item</button>
<div class="stock-form" id="stock-form-<?=$row['StockCategoryId']?>">
<form method="POST">
<input type="hidden" name="category_id" value="<?=$row['StockCategoryId']?>">
<input type="text" name="item_name" placeholder="Item Name" required>
<input type="text" name="brand" placeholder="Brand" required>
<input type="text" name="model" placeholder="Model" required>
<input type="number" name="quantity" placeholder="Quantity" required>
<input type="text" name="capacity" placeholder="Capacity" required>
<input type="date" name="stock_date" value="<?=date('Y-m-d')?>" required>
<button type="submit" name="add_stockitem">Add Item</button>
</form>
</div>

<div class="stock-items" id="stock-items-<?=$row['StockCategoryId']?>">
<ul>
<?php
$items=$conn->query("SELECT Name, Brand, Model, Capacity, Quantity, CreationDate FROM stockitem WHERE StockCategoryId=".$row['StockCategoryId']);
while($item=$items->fetch_assoc()): ?>
<li><strong>Name:</strong> <?=htmlspecialchars($item['Name'])?> || <strong>Brand:</strong> <?=$item['Brand']?> || <strong>Model:</strong> <?=$item['Model']?> || <strong>Quantity:</strong> <?=$item['Quantity']?> || <strong>Date:</strong> <?=$item['CreationDate']?></li>
<?php endwhile; ?>
</ul>
</div>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

</div>
</body>
</html>

<?php $conn->close(); ?>
