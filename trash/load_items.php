<?php
$conn = new mysqli("localhost","root","","stock_db");
$cat = (int)$_GET['cat'];

$res = $conn->query("
    SELECT StockItemId,Name,Brand,Model,Capacity,Quantity
    FROM stockitem
    WHERE StockCategoryId=$cat AND Quantity>0
");
?>

<table>
<tr>
<th>Item</th><th>Details</th><th>Available</th><th>Qty</th><th>Action</th>
</tr>

<?php while($r=$res->fetch_assoc()): ?>
<tr>
<td><?=$r['Name']?></td>
<td><?=$r['Brand']?> | <?=$r['Model']?> | <?=$r['Capacity']?></td>
<td><?=$r['Quantity']?></td>
<td>
<input type="number" name="qty" min="1" max="<?=$r['Quantity']?>" required>
<input type="hidden" name="item_id" value="<?=$r['StockItemId']?>">
</td>
<td>
<button name="distribute">Distribute</button>
</td>
</tr>
<?php endwhile; ?>
</table>
