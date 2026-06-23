<?php
session_start();
if (!isset($_SESSION['customer_id'])) { header("Location: login.php"); exit(); }

$host = 'localhost'; $dbname = 'db_smart_inventory'; $username = 'root'; $password = '';
$conn = new mysqli($host, $username, $password, $dbname);
$conn->set_charset("utf8mb4");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

$customer_id = $_SESSION['customer_id'];

// ลบรายการขาย
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM sales WHERE Sales_ID = ? AND Customer_ID = ?");
    $stmt->bind_param("ii", $delete_id, $customer_id);
    if ($stmt->execute()) {
        echo "<script>alert('ลบรายการขายสำเร็จ!'); window.location='sales.php';</script>";
    } else {
        echo "<script>alert('เกิดข้อผิดพลาด!'); window.location='sales.php';</script>";
    }
    $stmt->close();
    exit();
}

// เพิ่มการขาย
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_sale'])) {
    $product_id = $_POST['product_id'];
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

    // ดึงราคาสินค้า
    $stmt = $conn->prepare("SELECT Price, Stock_Quantity FROM product WHERE Product_ID = ? AND Customer_ID = ?");
    $stmt->bind_param("ii", $product_id, $customer_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($product && $quantity > 0 && $quantity <= $product['Stock_Quantity']) {
        $total_amount = $product['Price'] * $quantity;

        // บันทึกการขาย
        $stmt = $conn->prepare("INSERT INTO sales (Sales_Date, Total_Amount, Customer_ID) VALUES (NOW(), ?, ?)");
        $stmt->bind_param("di", $total_amount, $customer_id);
        $stmt->execute();
        $sales_id = $stmt->insert_id;
        $stmt->close();

        // ลดสต็อก
        $stmt = $conn->prepare("UPDATE product SET Stock_Quantity = Stock_Quantity - ? WHERE Product_ID = ? AND Customer_ID = ?");
        $stmt->bind_param("iii", $quantity, $product_id, $customer_id);
        $stmt->execute();
        $stmt->close();

        echo "<script>alert('บันทึกการขายสำเร็จ!'); window.location='sales.php';</script>";
        exit();
    } else {
        echo "<script>alert('สินค้าไม่เพียงพอหรือข้อมูลไม่ถูกต้อง!');</script>";
    }
}

// ดึงรายการสินค้า
$products = $conn->prepare("SELECT Product_ID, Product_Name, Stock_Quantity FROM product WHERE Customer_ID = ?");
$products->bind_param("i", $customer_id);
$products->execute();
$product_list = $products->get_result();

// ดึงประวัติการขาย
$sales = $conn->prepare("SELECT s.Sales_ID, p.Product_Name, s.Total_Amount, s.Sales_Date FROM sales s JOIN product p ON s.Customer_ID = p.Customer_ID WHERE s.Customer_ID = ? ORDER BY s.Sales_Date DESC");
$sales->bind_param("i", $customer_id);
$sales->execute();
$sales_list = $sales->get_result();

$conn->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Stock Manager - บันทึกการขาย</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        nav { background: #1a3a5c; color: #fff; display: flex; align-items: center; padding: 0 20px; height: 50px; gap: 20px; }
        nav span { font-weight: bold; font-size: 18px; margin-right: 20px; }
        nav a { color: #fff; text-decoration: none; padding: 14px 16px; font-size: 14px; }
        nav a.active, nav a:hover { background: #16a085; }
        .container { padding: 30px; max-width: 900px; margin: 0 auto; }
        h2, h3 { margin-bottom: 16px; }
        select, input[type=number] { padding: 6px; margin-right: 8px; border: 1px solid #ccc; border-radius: 4px; }
        button[type=submit] { padding: 8px 16px; background: #1a73e8; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #1a73e8; color: #fff; padding: 8px; text-align: center; }
        td { padding: 8px; text-align: center; border-bottom: 1px solid #ddd; }
        a.delete { color: red; text-decoration: none; }
        label { font-weight: bold; margin-right: 6px; }
    </style>
</head>
<body>
<nav>
    <span>Stock Manager</span>
    <a href="dashboard.php">หน้าหลัก</a>
    <a href="inventory.php">จัดการสต็อก</a>
    <a href="sales.php" class="active">บันทึกการขาย</a>
    <a href="logout.php">ออกจากระบบ</a>
</nav>
<div class="container">
    <h2>บันทึกการขาย</h2>

    <h3>เพิ่มการขาย</h3>
    <form method="POST">
        <label>เลือกสินค้า:</label>
        <select name="product_id" required>
            <?php while ($p = $product_list->fetch_assoc()): ?>
            <option value="<?= $p['Product_ID'] ?>"><?= htmlspecialchars($p['Product_Name']) ?> (คงเหลือ: <?= $p['Stock_Quantity'] ?>)</option>
            <?php endwhile; ?>
        </select>
        <label>จำนวน:</label>
        <input type="number" name="quantity" min="1" required>
        <button type="submit" name="add_sale">เพิ่มการขาย</button>
    </form>

    <h3 style="margin-top:24px;">ประวัติการขาย</h3>
    <table>
        <tr><th>รหัสการขาย</th><th>ชื่อสินค้า</th><th>จำนวน</th><th>ราคาต่อหน่วย</th><th>ราคารวม</th><th>วันที่ขาย</th><th>จัดการ</th></tr>
        <?php while ($row = $sales_list->fetch_assoc()): ?>
        <tr>
            <td><?= $row['Sales_ID'] ?></td>
            <td><?= htmlspecialchars($row['Product_Name']) ?></td>
            <td>-</td>
            <td>-</td>
            <td><?= number_format($row['Total_Amount'], 2) ?></td>
            <td><?= $row['Sales_Date'] ?></td>
            <td><a href="sales.php?delete_id=<?= $row['Sales_ID'] ?>" class="delete" onclick="return confirm('ยืนยันการลบ?')">ลบ</a></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>
</body>
</html>
