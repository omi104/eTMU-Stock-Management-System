<?php
session_start();

/* ================== ACCESS CONTROL ================== */
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}
$adminId = $_SESSION['admin_id'];

/* ================== DB CONNECTION ================== */
$conn = new mysqli("localhost", "root", "", "stock_db");
if ($conn->connect_error) die("Connection failed");

/* ================== LOGOUT ================== */
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

/* ================== ADMIN PROFILE ================== */
$admin = $conn->query("
    SELECT name, post, wing, phone, email 
    FROM admin WHERE adminId=$adminId
")->fetch_assoc();

$message = "";

/* ================== ADD CATEGORY ================== */
if (isset($_POST['add_category'])) {
    $name = trim($_POST['category_name']);
    $date = date('Y-m-d');

    $stmt = $conn->prepare("SELECT StockCategoryId FROM stockcategory WHERE Name=?");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $message = "Category already exists!";
    } else {
        $ins = $conn->prepare("
            INSERT INTO stockcategory (Name, CreationDate)
            VALUES (?,?)
        ");
        $ins->bind_param("ss", $name, $date);
        $ins->execute();
        $ins->close();
        $message = "Category added successfully!";
    }
    $stmt->close();
}

/* ================== ADD STOCK ITEM ================== */
if (isset($_POST['add_stockitem'])) {
    $stmt = $conn->prepare("
        INSERT INTO stockitem
        (StockCategoryId, Name, Brand, Model, Quantity, Capacity, CreationDate)
        VALUES (?,?,?,?,?,?,?)
    ");
    $stmt->bind_param(
        "isssiss",
        $_POST['category_id'],
        $_POST['item_name'],
        $_POST['brand'],
        $_POST['model'],
        $_POST['quantity'],
        $_POST['capacity'],
        $_POST['stock_date']
    );
    $stmt->execute();
    $stmt->close();
    $message = "Stock item added successfully!";
}

/* ================== DISTRIBUTE STOCK ================== */
if (isset($_POST['distribute'])) {

    $userId = (int)$_POST['user_id'];
    $stockItemId = (int)$_POST['distribute'];
    $qty = (int)$_POST['dist_qty'][$stockItemId];
    $date = date('Y-m-d');

    $available = $conn->query("
        SELECT Quantity FROM stockitem WHERE StockItemId=$stockItemId
    ")->fetch_assoc()['Quantity'];

    if ($qty <= 0 || $qty > $available) {
        $message = "Invalid quantity selected!";
    } else {

        $stmt = $conn->prepare("
            INSERT INTO stock_distribution
            (UserId, AdminId, DistributionDate, StockItemId, Quantity)
            VALUES (?,?,?,?,?)
        ");
        $stmt->bind_param("iiisi",
            $userId, $adminId, $date, $stockItemId, $qty);
        $stmt->execute();
        $stmt->close();

        $conn->query("
            UPDATE stockitem
            SET Quantity = Quantity - $qty
            WHERE StockItemId=$stockItemId
        ");

        $message = "Stock distributed successfully!";
    }
}

/* ================== FETCH DATA ================== */
$categories = $conn->query("
    SELECT c.StockCategoryId, c.Name, c.CreationDate,
           IFNULL(SUM(s.Quantity),0) AS TotalQuantity
    FROM stockcategory c
    LEFT JOIN stockitem s ON s.StockCategoryId=c.StockCategoryId
    GROUP BY c.StockCategoryId
    ORDER BY c.StockCategoryId DESC
");


$allCategories = $conn->query("
    SELECT c.StockCategoryId, c.Name,
           IFNULL(SUM(s.Quantity),0) AS TotalQuantity, c.CreationDate
    FROM stockcategory c
    LEFT JOIN stockitem s ON s.StockCategoryId = c.StockCategoryId
    GROUP BY c.StockCategoryId
    ORDER BY c.Name
");

$users = $conn->query("
    SELECT userId, name, post, wing FROM user ORDER BY name
");

$stockItems = $conn->query("
    SELECT si.StockItemId, si.Name itemName, si.Brand, si.Model,
           si.Capacity, si.Quantity,
           sc.StockCategoryId, sc.Name categoryName
    FROM stockitem si
    JOIN stockcategory sc ON sc.StockCategoryId=si.StockCategoryId
    WHERE si.Quantity > 0
    ORDER BY sc.Name, si.Name
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin – Stock Management</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{margin:0;font-family:Segoe UI;background:#f0f2f5}
.container{max-width:1200px;margin:auto;padding:25px}
.profile-card,.card{background:#fff;border-radius:12px;padding:20px;box-shadow:0 10px 25px rgba(0,0,0,.08);margin-bottom:25px}
.profile-card{display:flex;justify-content:space-between;align-items:center}
button{padding:8px 14px;border:none;border-radius:6px;cursor:pointer;background:#5c9ded;color:#fff}
button:hover{opacity:.85}
table{width:100%;border-collapse:collapse;margin-top:10px}
th,td{padding:10px;border:1px solid #ddd}
th{background:#5c9ded;color:#fff}
.qty-wrapper{display:flex;align-items:center;gap:10px}
/* Refined dynamic plus button */
.plus-btn {
    display: inline-flex;          /* inline but uses flex for alignment */
    align-items: center;           /* vertical center */
    justify-content: center;       /* horizontal center */
    padding: 4px 10px;             /* dynamic padding instead of fixed size */
    border-radius: 50%;            /* circular shape */
    background: #4caf50;
    color: #fff;
    font-weight: bold;
    font-size: 16px;
    line-height: 1;
    cursor: pointer;
    border: none;
    transition: background 0.2s, transform 0.15s;
}

.plus-btn:hover {
    background: #43a047;
    transform: scale(1.1);
}

.stock-form,.stock-items{display:none;background:#f7f9fc;padding:10px;border-radius:8px}
.message{padding:10px;margin-bottom:15px;border-radius:6px;font-weight:bold}
.success{background:#d4edda;color:#155724}
.error{background:#f8d7da;color:#721c24}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const catSelect = document.getElementById('category_select');
  catSelect.addEventListener('change', function() {
    const selectedCat = this.value;
    const rows = document.querySelectorAll('.stock-row');
    
    rows.forEach(row => {
      // Show all if no category selected
      if (selectedCat === "") {
        row.style.display = "table-row";
      } else {
        row.style.display = (row.dataset.category === selectedCat) ? "table-row" : "none";
      }
    });
  });
});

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

<!-- PROFILE -->
<div class="profile-card">
<div>
<h3><?=$admin['name']?></h3>
<div><?=$admin['post']?> | <?=$admin['wing']?></div>
<div><?=$admin['phone']?> | <?=$admin['email']?></div>
</div>
<a href="?logout=1"><button style="background:#6c757d">Logout</button></a>
</div>

<?php if($message): ?>
<div class="message <?=strpos($message,'success')!==false?'success':'error'?>">
<?=$message?>
</div>
<?php endif; ?>

<!-- ADD CATEGORY -->
<div style="display:grid;grid-template-columns:1fr 2fr;gap:25px">

<div class="card">
<h3>Add New Stock Category</h3>
<form method="POST">
<input type="text" name="category_name" required>
<button name="add_category">Add Category</button>
</form>
</div>

<!-- DISTRIBUTE STOCK -->
<div class="card">
<h3>Distribute Stock Items</h3>

<form method="POST">
<select name="user_id" required>
<option value="">Select User</option>
<?php while($u=$users->fetch_assoc()): ?>
<option value="<?=$u['userId']?>"><?=$u['name']?> | <?=$u['post']?> | <?=$u['wing']?></option>
<?php endwhile; ?>
</select>

<select id="category_select">
  <option value="">Select Category</option>
  <?php while($cat=$categories->fetch_assoc()): ?>
    <option value="<?=$cat['StockCategoryId']?>"><?=$cat['Name']?> (<?=$cat['TotalQuantity']?>)</option>
  <?php endwhile; ?>
</select>

<table>
<tr><th>Item</th><th>Details</th><th>Available</th><th>Qty</th><th>Action</th></tr>

<?php while($i=$stockItems->fetch_assoc()): ?>
<tr class="stock-row" data-category="<?=$i['StockCategoryId']?>">
  <td><?=$i['itemName']?></td>
  <td><?=$i['Brand']?> | <?=$i['Model']?> | <?=$i['Capacity']?></td>
  <td><?=$i['Quantity']?></td>
  <td><input type="number" name="dist_qty[<?=$i['StockItemId']?>]" min="1" max="<?=$i['Quantity']?>"></td>
  <td><button name="distribute" value="<?=$i['StockItemId']?>">Distribute</button></td>
</tr>
<?php endwhile; ?>
</table>
</form>
</div>
</div>

<!-- ALL CATEGORIES -->
<h2>All Stock Categories</h2>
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
<?php while($row=$allCategories->fetch_assoc()): ?>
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


<!-- ALL REQUISITIONS FROM ALL USERS -->
<h2>All Requisitions from Users</h2>

<?php
$allRequisitions = $conn->query("
    SELECT sd.StockDistributionId, u.name AS userName, sc.Name AS categoryName,
           sd.Quantity, sd.DistributionDate
    FROM stock_distribution sd
    JOIN user u ON sd.UserId = u.userId
    JOIN stockitem si ON sd.StockItemId = si.StockItemId
    JOIN stockcategory sc ON si.StockCategoryId = sc.StockCategoryId
    ORDER BY sd.DistributionDate DESC
");
?>

<table>
<thead>
<tr>
<th>Serial No</th>
<th>User Name</th>
<th>Category Name</th>
<th>Quantity Distributed</th>
<th>Date</th>
</tr>
</thead>
<tbody>
<?php
$sn = 1;
while($req = $allRequisitions->fetch_assoc()):
?>
<tr>
<td><?=$sn++?></td>
<td><?=htmlspecialchars($req['userName'])?></td>
<td><?=htmlspecialchars($req['categoryName'])?></td>
<td><?=$req['Quantity']?></td>
<td><?=date('d M Y', strtotime($req['DistributionDate']))?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>


</div>
</body>
</html>

<?php $conn->close(); ?>
