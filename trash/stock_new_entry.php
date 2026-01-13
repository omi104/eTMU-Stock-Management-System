<?php
/* ===========================
   DATABASE CONNECTION
=========================== */
$host = "localhost";
$user = "root";
$pass = "";
$db   = "stock_db";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

/* ===========================
   FORM PROCESSING
=========================== */
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = $_POST['name'] ?? '';
    $company_brand = $_POST['company_brand'] ?? null;
    $model_no = $_POST['model_no'] ?? null;
    $production_year = $_POST['production_year'] ?? null;
    $buy_date = $_POST['buy_date'] ?? null;
    $capacity = $_POST['capacity'] ?? null;
    $remarks = $_POST['remarks'] ?? null;
    $quantity = max(1, (int) ($_POST['quantity'] ?? 1));

    try {
        $conn->begin_transaction();

        // Insert into stock table
        $sqlStock = "
            INSERT INTO stock 
            (name, company_brand, model_no, production_year, buy_date, capacity, remarks)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ";
        $stmt = $conn->prepare($sqlStock);
        $stmt->bind_param(
            "sssssss",
            $name,
            $company_brand,
            $model_no,
            $production_year,
            $buy_date,
            $capacity,
            $remarks
        );
        $stmt->execute();
        $stockId = $stmt->insert_id;

        // Insert multiple stockCopy rows
        $sqlCopy = "
            INSERT INTO stockCopy (stockId, buydate, remarks)
            VALUES (?, ?, ?)
        ";
        $stmtCopy = $conn->prepare($sqlCopy);

        for ($i = 1; $i <= $quantity; $i++) {
            $stmtCopy->bind_param("iss", $stockId, $buy_date, $remarks);
            $stmtCopy->execute();
        }

        $conn->commit();
        $message = "Stock entry saved successfully!";

    } catch (Exception $e) {
        $conn->rollback();
        $message = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Stock Entry</title>
    <style>
        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, sans-serif;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .form-container {
            background: #ffffff;
            padding: 30px 35px;
            border-radius: 12px;
            width: 420px;
            box-shadow: 0 20px 35px rgba(0,0,0,0.3);
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #2a5298;
        }

        label {
            font-weight: 600;
            margin-top: 12px;
            display: block;
        }

        input, textarea {
            width: 100%;
            padding: 9px;
            margin-top: 5px;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        textarea {
            resize: none;
        }

        button {
            margin-top: 20px;
            width: 100%;
            padding: 12px;
            background: #2a5298;
            border: none;
            border-radius: 8px;
            color: #fff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        button:hover {
            background: #1e3c72;
        }

        .message {
            text-align: center;
            margin-bottom: 15px;
            color: green;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="form-container">
    <h2>Stock Entry</h2>

    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="post">
        <label>Item Name</label>
        <input type="text" name="name" required>

        <label>Company / Brand</label>
        <input type="text" name="company_brand">

        <label>Model No</label>
        <input type="text" name="model_no">

        <label>Production Year</label>
        <input type="number" name="production_year">

        <label>Buy Date</label>
        <input type="date" name="buy_date" required>

        <label>Capacity</label>
        <input type="text" name="capacity">

        <label>Quantity</label>
        <input type="number" name="quantity" min="1" required>

        <label>Remarks</label>
        <textarea name="remarks" rows="3"></textarea>

        <button type="submit">Save Stock</button>
    </form>
</div>

</body>
</html>
