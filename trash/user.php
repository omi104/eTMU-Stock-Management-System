<?php
session_start();

// User-only access
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
$userId = $_SESSION['user_id'];

// Database connection
$conn = new mysqli("localhost","root","","stock_db");
if ($conn->connect_error) die("Connection failed");

// Logout
if(isset($_GET['logout'])){
    session_destroy();
    header("Location:index.php");
    exit;
}

// Fetch logged-in user profile
$user = $conn->query("
    SELECT name, post, wing, phone, email 
    FROM user WHERE userId = $userId
")->fetch_assoc();

// Fetch categories with available stock
$categories = $conn->query("
    SELECT c.StockCategoryId, c.Name, IFNULL(SUM(s.Quantity),0) AS available
    FROM stockcategory c
    LEFT JOIN stockitem s ON c.StockCategoryId=s.StockCategoryId
    GROUP BY c.StockCategoryId
    ORDER BY c.Name ASC
");

// Handle new requisition submission
$message="";
if(isset($_POST['issue_requisition'])){
    $catIds=$_POST['category_id'];
    $qtys=$_POST['quantity'];
    $date=date('Y-m-d');
    $success=0;
    $errors=[];

    for($i=0;$i<count($catIds);$i++){
        $cid=(int)$catIds[$i];
        $qty=(int)$qtys[$i];
        if($cid<=0 || $qty<=0) continue;

        $available = $conn->query("SELECT IFNULL(SUM(Quantity),0) AS total FROM stockitem WHERE StockCategoryId=$cid")->fetch_assoc()['total'];
        if($qty>$available){
            $errors[] = "Requested $qty exceeds available $available for category ID $cid";
        }else{
            $stmt=$conn->prepare("INSERT INTO stock_requisition (userId, StockCategoryId, quantity, requestDate) VALUES (?,?,?,?)");
            $stmt->bind_param("iiis",$userId,$cid,$qty,$date);
            $stmt->execute();
            $stmt->close();
            $success++;
        }
    }

    if($success) $message="$success requisition(s) submitted successfully!";
    if($errors) $message.="<br>".implode("<br>",$errors);
}

// Fetch previous requisitions with stock category joined
$oldReq = $conn->query("
    SELECT r.requisitionId, c.Name AS categoryName, r.quantity, r.requestDate
    FROM stock_requisition r
    JOIN stockcategory c ON r.StockCategoryId=c.StockCategoryId
    WHERE r.userId=$userId
    ORDER BY r.requestDate DESC
");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Stock Requisition</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body{
    margin:0;
    font-family:'Segoe UI',sans-serif;
    background:#f3f5f7;
    display:flex;
    justify-content:center;
    padding:30px;
}
.container{max-width:950px;width:100%;}

/* PROFILE CARD */
.profile-card{
    background:#ffffff;
    padding:20px 25px;
    border-radius:12px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 8px 20px rgba(0,0,0,0.08);
    margin-bottom:25px;
}
.profile-card h3{margin:0}
.profile-card div{font-size:14px;color:#555}

/* CARD */
.card{
    background:#fff;
    padding:25px;
    border-radius:12px;
    box-shadow:0 8px 20px rgba(0,0,0,0.08);
    margin-bottom:25px;
}
h2{text-align:center;margin-top:0}

/* FORM */
select{width:100%;padding:10px;border-radius:6px;border:1px solid #ccc;font-size:15px;}
input[type=number]{padding:8px;width:100%;border-radius:6px;border:1px solid #ccc;}
button{padding:8px 16px;border:none;border-radius:6px;cursor:pointer;}
.add-row{background:#2e8b57;color:#fff}
.remove-row{background:#c0392b;color:#fff}
.submit-btn{background:#607d8b;color:#fff}

/* TABLES */
table{width:100%;border-collapse:collapse;margin-top:15px}
th,td{padding:10px;border:1px solid #ddd;text-align:left}
th{background:#f1f5f9;color:#333;font-weight:600}

/* MESSAGE */
.message{padding:10px;border-radius:6px;margin-bottom:15px;}
.success{background:#d4edda;color:#155724}
.error{background:#f8d7da;color:#721c24}
</style>

<script>
function addRow(){
    let t=document.getElementById('reqTable');
    let r=t.insertRow(-1);
    r.innerHTML=`
        <td>${document.getElementById('catTemplate').innerHTML}</td>
        <td><input type="number" name="quantity[]" min="1" value="1" required></td>
        <td><button type="button" class="remove-row" onclick="this.closest('tr').remove()">Remove</button></td>`;
}
</script>
</head>
<body>
<div class="container">

<!-- PROFILE -->
<div class="profile-card">
    <div>
        <h3><?=htmlspecialchars($user['name'])?></h3>
        <div><?=$user['post']?> | <?=$user['wing']?></div>
        <div><?=$user['phone']?> | <?=$user['email']?></div>
    </div>
    <div>
        <a href="?logout=1"><button class="submit-btn">Logout</button></a>
    </div>
</div>

<!-- NEW REQUISITION -->
<div class="card">
<h2>New Stock Requisition</h2>
<?php if($message): ?>
<div class="message <?=strpos($message,'success')!==false?'success':'error'?>">
<?=$message?>
</div>
<?php endif; ?>

<form method="POST">
<table id="reqTable">
<tr>
<th>Stock Category</th>
<th>Quantity</th>
<th>Action</th>
</tr>
<tr>
<td>
<select name="category_id[]" required>
<option value="">-- Select Category --</option>
<?php while($c=$categories->fetch_assoc()): ?>
<option value="<?=$c['StockCategoryId']?>"><?=$c['Name']?> (<?=$c['available']?>)</option>
<?php endwhile; ?>
</select>
</td>
<td><input type="number" name="quantity[]" min="1" value="1" required></td>
<td><button type="button" class="remove-row" onclick="this.closest('tr').remove()">Remove</button></td>
</tr>
</table>

<br>
<button type="button" class="add-row" onclick="addRow()" class="add-row">Add More</button>
<br><br>
<button type="submit" name="issue_requisition" class="submit-btn">Submit</button>
</form>
</div>

<!-- PREVIOUS REQUISITIONS TABLE -->
<div class="card">
<h2>My Previous Requisitions</h2>

<?php if($oldReq->num_rows==0): ?>
<p>No previous requisitions.</p>
<?php else: ?>
<table>
<tr>
<th>Stock Category</th>
<th>Quantity Demanded</th>
<th>Requisition Date</th>
</tr>
<?php while($r=$oldReq->fetch_assoc()): ?>
<tr>
<td><?=htmlspecialchars($r['categoryName'])?></td>
<td><?=$r['quantity']?></td>
<td><?=date('d M Y',strtotime($r['requestDate']))?></td>
</tr>
<?php endwhile; ?>
</table>
<?php endif; ?>
</div>

<!-- HIDDEN CATEGORY TEMPLATE -->
<div id="catTemplate" style="display:none;">
<select name="category_id[]" required>
<option value="">-- Select Category --</option>
<?php
$cats=$conn->query("
    SELECT c.StockCategoryId,c.Name,IFNULL(SUM(s.Quantity),0) qty
    FROM stockcategory c
    LEFT JOIN stockitem s ON c.StockCategoryId=s.StockCategoryId
    GROUP BY c.StockCategoryId
");
while($c=$cats->fetch_assoc()):
?>
<option value="<?=$c['StockCategoryId']?>"><?=$c['Name']?> (<?=$c['qty']?>)</option>
<?php endwhile; ?>
</select>
</div>

</div>
</body>
</html>

<?php $conn->close(); ?>
