<?php
session_start();
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$host = 'localhost'; $dbname = 'db_smart_inventory'; $username = 'root'; $password = '';
$conn = new mysqli($host, $username, $password, $dbname);
$conn->set_charset("utf8mb4");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

$customer_id = $_SESSION['customer_id'];

// ดึงข้อมูลลูกค้า
$stmt = $conn->prepare("SELECT Customer_Name, Phone, Email FROM customer WHERE Customer_ID = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    $user = ['Customer_Name' => 'ไม่พบข้อมูล', 'Phone' => 'ไม่พบข้อมูล', 'Email' => 'ไม่พบข้อมูล'];
}

// สรุปสินค้า
$stmt = $conn->prepare("SELECT COUNT(*) AS total_products, SUM(CASE WHEN Stock_Quantity = 0 THEN 1 ELSE 0 END) AS out_of_stock FROM product WHERE Customer_ID = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$inventory_status = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ยอดขาย
$stmt = $conn->prepare("SELECT SUM(Total_Amount) AS total_sales, SUM(CASE WHEN MONTH(Sales_Date) = MONTH(CURDATE()) AND YEAR(Sales_Date) = YEAR(CURDATE()) THEN Total_Amount ELSE 0 END) AS monthly_sales FROM sales WHERE Customer_ID = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$sales_status = $stmt->get_result()->fetch_assoc();
$stmt->close();

// รายการขายล่าสุด
$stmt = $conn->prepare("SELECT Sales_ID, Sales_Date, Total_Amount FROM sales WHERE Customer_ID = ? ORDER BY Sales_Date DESC LIMIT 5");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$sales_result = $stmt->get_result();
$stmt->close();

// สินค้าเหลือน้อย
$stmt = $conn->prepare("SELECT Product_Name, Stock_Quantity FROM product WHERE Customer_ID = ? AND Stock_Quantity <= 10 ORDER BY Stock_Quantity ASC");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$low_stock_result = $stmt->get_result();
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Stock Manager - Dashboard</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        nav { background: #1a3a5c; color: #fff; display: flex; align-items: center; padding: 0 20px; height: 50px; gap: 20px; }
        nav span { font-weight: bold; font-size: 18px; margin-right: 20px; }
        nav a { color: #fff; text-decoration: none; padding: 14px 16px; font-size: 14px; }
        nav a.active, nav a:hover { background: #16a085; }
        .container { padding: 30px; max-width: 900px; margin: 0 auto; }
        h2 { margin-bottom: 16px; }
        .section { margin-bottom: 20px; }
        .section p { margin-bottom: 6px; font-size: 15px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #1a73e8; color: #fff; padding: 8px; text-align: center; }
        td { padding: 8px; text-align: center; border-bottom: 1px solid #ddd; }
        .low-stock { color: red; font-weight: bold; margin-top: 10px; }
        ul { margin-left: 20px; margin-top: 6px; }
    </style>
</head>
<body>
<nav>
    <span>Stock Manager</span>
    <a href="dashboard.php" class="active">หน้าหลัก</a>
    <a href="inventory.php">จัดการสต็อก</a>
    <a href="sales.php">บันทึกการขาย</a>
    <a href="logout.php">ออกจากระบบ</a>
</nav>
<div class="container">
    <h2>ยินดีต้อนรับ, <?= htmlspecialchars($user['Customer_Name']) ?>!</h2>
    <div class="section">
        <p>เบอร์โทร: <?= htmlspecialchars($user['Phone']) ?></p>
        <p>อีเมล: <?= htmlspecialchars($user['Email']) ?></p>
        <p>นี่คือหน้าหลักของระบบจัดการสต็อก</p>
    </div>

    <div class="section">
        <h3>สรุปคลังสินค้า</h3>
        <p>สินค้าทั้งหมด: <?= $inventory_status['total_products'] ?? 0 ?> รายการ</p>
        <p>สินค้าที่หมดสต็อก: <?= $inventory_status['out_of_stock'] ?? 0 ?> รายการ</p>
    </div>

    <div class="section">
        <h3>ยอดขาย</h3>
        <p>ยอดขายทั้งหมด: <?= number_format($sales_status['total_sales'] ?? 0, 2) ?> บาท</p>
        <p>ยอดขายเดือนนี้: <?= number_format($sales_status['monthly_sales'] ?? 0, 2) ?> บาท</p>
    </div>

    <div class="section">
        <h3>รายการขายล่าสุด</h3>
        <table>
            <tr><th>รหัสการขาย</th><th>วันที่</th><th>ยอดรวม</th></tr>
            <?php while ($row = $sales_result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['Sales_ID'] ?></td>
                <td><?= $row['Sales_Date'] ?></td>
                <td><?= number_format($row['Total_Amount'], 2) ?> บาท</td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <?php if ($low_stock_result->num_rows > 0): ?>
    <div class="section">
        <p class="low-stock">⚠ สินค้าที่เหลือน้อย</p>
        <ul>
            <?php while ($row = $low_stock_result->fetch_assoc()): ?>
            <li><?= htmlspecialchars($row['Product_Name']) ?> (เหลือ <?= $row['Stock_Quantity'] ?> ชิ้น)</li>
            <?php endwhile; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
