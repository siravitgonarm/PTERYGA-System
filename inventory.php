<?php
session_start();
if (!isset($_SESSION['customer_id'])) { header("Location: login.php"); exit(); }

$host = 'localhost'; $dbname = 'db_smart_inventory'; $username = 'root'; $password = '';
$conn = new mysqli($host, $username, $password, $dbname);
$conn->set_charset("utf8mb4");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

$customer_id = $_SESSION['customer_id'];

// ลบสินค้า
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM product WHERE Product_ID = ? AND Customer_ID = ?");
    $stmt->bind_param("ii", $delete_id, $customer_id);
    if ($stmt->execute()) {
        echo "<script>alert('ลบสินค้าสำเร็จ!'); window.location='inventory.php';</script>";
    } else {
        echo "<script>alert('เกิดข้อผิดพลาดในการลบสินค้า!'); window.location='inventory.php';</script>";
    }
    $stmt->close();
    exit();
}

// เพิ่มสินค้า
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $product_name = htmlspecialchars($_POST['product_name'], ENT_QUOTES, 'UTF-8');
    $category = htmlspecialchars($_POST['category'], ENT_QUOTES, 'UTF-8');
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $stock_quantity = filter_input(INPUT_POST, 'stock_quantity', FILTER_VALIDATE_INT);
    $unit = htmlspecialchars($_POST['unit'], ENT_QUOTES, 'UTF-8');

    if ($price !== false && $stock_quantity !== false) {
        $stmt = $conn->prepare("INSERT INTO product (Product_Name, Category, Price, Stock_Quantity, Unit, Customer_ID) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdisi", $product_name, $category, $price, $stock_quantity, $unit, $customer_id);
        if ($stmt->execute()) {
            echo "<script>alert('เพิ่มสินค้าสำเร็จ!'); window.location='inventory.php';</script>";
        } else {
            echo "<script>alert('เกิดข้อผิดพลาด!');</script>";
        }
        $stmt->close();
        exit();
    } else {
        echo "<script>alert('ข้อมูลไม่ถูกต้อง!');</script>";
    }
}

// อัปเดตสินค้า
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $product_id = $_POST['product_id'];
    $product_name = htmlspecialchars($_POST['product_name'], ENT_QUOTES, 'UTF-8');
    $category = htmlspecialchars($_POST['category'], ENT_QUOTES, 'UTF-8');
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $stock_quantity = filter_input(INPUT_POST, 'stock_quantity', FILTER_VALIDATE_INT);
    $unit = htmlspecialchars($_POST['unit'], ENT_QUOTES, 'UTF-8');

    $stmt = $conn->prepare("UPDATE product SET Product_Name=?, Category=?, Price=?, Stock_Quantity=?, Unit=? WHERE Product_ID=? AND Customer_ID=?");
    $stmt->bind_param("ssdisii", $product_name, $category, $price, $stock_quantity, $unit, $product_id, $customer_id);
    if ($stmt->execute()) {
        echo "<script>alert('อัปเดตสินค้าสำเร็จ!'); window.location='inventory.php';</script>";
    } else {
        echo "<script>alert('เกิดข้อผิดพลาด!');</script>";
    }
    $stmt->close();
    exit();
}

// ดึงข้อมูลสินค้า
$products = $conn->prepare("SELECT * FROM product WHERE Customer_ID = ?");
$products->bind_param("i", $customer_id);
$products->execute();
$result = $products->get_result();

// ถ้าแก้ไข
$edit_product = null;
if (isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $stmt = $conn->prepare("SELECT * FROM product WHERE Product_ID = ? AND Customer_ID = ?");
    $stmt->bind_param("ii", $edit_id, $customer_id);
    $stmt->execute();
    $edit_product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Stock Manager - จัดการสต็อก</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        nav { background: #1a3a5c; color: #fff; display: flex; align-items: center; padding: 0 20px; height: 50px; gap: 20px; }
        nav span { font-weight: bold; font-size: 18px; margin-right: 20px; }
        nav a { color: #fff; text-decoration: none; padding: 14px 16px; font-size: 14px; }
        nav a.active, nav a:hover { background: #16a085; }
        .container { padding: 30px; max-width: 1000px; margin: 0 auto; display: flex; gap: 30px; }
        .left { flex: 1; }
        .right { width: 280px; }
        h2, h3 { margin-bottom: 16px; }
        input[type=text], input[type=number] { width: 100%; padding: 6px; margin-bottom: 8px; border: 1px solid #ccc; border-radius: 4px; }
        button[type=submit] { padding: 8px 16px; background: #1a73e8; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #1a73e8; color: #fff; padding: 8px; text-align: center; }
        td { padding: 8px; text-align: center; border-bottom: 1px solid #ddd; }
        a.edit { color: #1a73e8; } a.delete { color: red; } a { text-decoration: none; }
        .edit-box { background: #fff; border: 1px solid #ccc; padding: 20px; border-radius: 8px; }
        .back-link { display: block; margin-top: 10px; color: red; }
    </style>
</head>
<body>
<nav>
    <span>Stock Manager</span>
    <a href="dashboard.php">หน้าหลัก</a>
    <a href="inventory.php" class="active">จัดการสต็อก</a>
    <a href="sales.php">บันทึกการขาย</a>
    <a href="logout.php">ออกจากระบบ</a>
</nav>
<div class="container">
    <div class="left">
        <h2>จัดการสต็อกสินค้า</h2>
        <h3>เพิ่มสินค้า</h3>
        <form method="POST">
            <input type="text" name="product_name" placeholder="ชื่อสินค้า" required>
            <input type="text" name="category" placeholder="หมวดหมู่" required>
            <input type="number" name="price" placeholder="ราคา" step="0.01" required>
            <input type="number" name="stock_quantity" placeholder="จำนวนในสต็อก" required>
            <input type="text" name="unit" placeholder="หน่วย (เช่น ชิ้น, กิโลกรัม)" required>
            <button type="submit" name="add_product">เพิ่มสินค้า</button>
        </form>

        <h3 style="margin-top:24px;">รายการสินค้า</h3>
        <table>
            <tr><th>รหัส</th><th>ชื่อสินค้า</th><th>หมวดหมู่</th><th>ราคา</th><th>จำนวน</th><th>หน่วย</th><th>จัดการ</th></tr>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['Product_ID'] ?></td>
                <td><?= htmlspecialchars($row['Product_Name']) ?></td>
                <td><?= htmlspecialchars($row['Category']) ?></td>
                <td><?= number_format($row['Price'], 2) ?></td>
                <td><?= $row['Stock_Quantity'] ?></td>
                <td><?= htmlspecialchars($row['Unit']) ?></td>
                <td>
                    <a href="inventory.php?edit_id=<?= $row['Product_ID'] ?>" class="edit">แก้ไข</a> |
                    <a href="inventory.php?delete_id=<?= $row['Product_ID'] ?>" class="delete" onclick="return confirm('ยืนยันการลบ?')">ลบ</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <?php if ($edit_product): ?>
    <div class="right">
        <div class="edit-box">
            <h3>แก้ไขสินค้า</h3>
            <form method="POST">
                <input type="hidden" name="product_id" value="<?= $edit_product['Product_ID'] ?>">
                <input type="text" name="product_name" value="<?= htmlspecialchars($edit_product['Product_Name']) ?>" required>
                <input type="text" name="category" value="<?= htmlspecialchars($edit_product['Category']) ?>" required>
                <input type="number" name="price" value="<?= $edit_product['Price'] ?>" step="0.01" required>
                <input type="number" name="stock_quantity" value="<?= $edit_product['Stock_Quantity'] ?>" required>
                <input type="text" name="unit" value="<?= htmlspecialchars($edit_product['Unit']) ?>" required>
                <button type="submit" name="update_product">อัปเดตสินค้า</button>
                <a href="inventory.php" class="back-link">ย้อนกลับ</a>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
