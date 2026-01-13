<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "stock_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

// Fetch all stocks with total quantity from stockCopy
$sql = "
    SELECT s.stock_id, s.name, s.company_brand, s.model_no, COUNT(sc.stockcopyid) AS total_quantity
    FROM stock s
    LEFT JOIN stockCopy sc ON s.stock_id = sc.stockId
    GROUP BY s.stock_id
    ORDER BY s.stock_id DESC
";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Stock Entry Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f2f5;
            margin: 0;
            padding: 20px;
        }

        /* Card container */
        .card-container {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-bottom: 30px;
        }

        .card {
            flex: 1;
            max-width: 300px;
            background: #fff;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            box-shadow: 0 12px 25px rgba(0,0,0,0.15);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 18px 30px rgba(0,0,0,0.25);
        }

        .card h3 {
            margin: 15px 0;
            color: #333;
        }

        .card p {
            color: #666;
            font-size: 14px;
        }

        /* Table styling */
        table {
            width: 90%;
            max-width: 900px;
            margin: 0 auto;
            border-collapse: collapse;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
        }

        th {
            background: #2a5298;
            color: #fff;
        }

        tr:nth-child(even) {
            background: #f6f6f6;
        }

        tr:hover {
            background: #e0e0e0;
        }

        h2 {
            text-align: center;
            margin-bottom: 15px;
            color: #2a5298;
        }

        @media(max-width: 700px) {
            .card-container {
                flex-direction: column;
                align-items: center;
            }

            .card {
                max-width: 90%;
            }

            table {
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <div class="card-container">
        <div class="card" onclick="location.href='stock_new_entry.php'">
            <h3>New Entry</h3>
            <p>Add a new stock item with multiple copies</p>
        </div>

        <div class="card" onclick="location.href='stock_existing_entry.php'">
            <h3>Existing Entry</h3>
            <p>View or edit existing stock items</p>
        </div>
    </div>

    <h2>Stock List</h2>
    <table>
        <thead>
            <tr>
                <th>Stock ID</th>
                <th>Name</th>
                <th>Company / Brand</th>
                <th>Model No</th>
                <th>Total Quantity</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['stock_id'] ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['company_brand']) ?></td>
                        <td><?= htmlspecialchars($row['model_no']) ?></td>
                        <td><?= $row['total_quantity'] ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center;">No stock found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>
