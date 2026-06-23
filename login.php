<?php
session_start();

$host = 'localhost';
$dbname = 'db_smart_inventory';
$username = 'root';
$password = '';
$conn = new mysqli($host, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // กรณีลงทะเบียน
    if (isset($_POST['register'])) {
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        $password_raw = $_POST['password'];
        $password_hash = password_hash($password_raw, PASSWORD_BCRYPT);

        $check_email = $conn->prepare("SELECT Email FROM customer WHERE Email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $check_email->store_result();

        if ($check_email->num_rows > 0) {
            echo "<script>alert('อีเมลนี้ถูกใช้งานแล้ว!'); window.location.href = 'login.php';</script>";
        } else {
            $stmt = $conn->prepare("INSERT INTO customer (Customer_Name, Phone, Email, Password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $phone, $email, $password_hash);
            if ($stmt->execute()) {
                echo "<script>alert('ลงทะเบียนสำเร็จ! กรุณาเข้าสู่ระบบ'); window.location.href = 'login.php';</script>";
                exit();
            } else {
                echo "<script>alert('เกิดข้อผิดพลาด!'); window.location.href = 'login.php';</script>";
            }
            $stmt->close();
        }
        $check_email->close();
    }

    // กรณีล็อกอิน
    if (isset($_POST['login'])) {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        $stmt = $conn->prepare("SELECT Customer_ID, Customer_Name, Password FROM customer WHERE Email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if (password_verify($password, $row['Password'])) {
                $_SESSION['customer_id'] = $row['Customer_ID'];
                $_SESSION['customer_name'] = $row['Customer_Name'];
                header("Location: dashboard.php");
                exit();
            } else {
                echo "<script>alert('รหัสผ่านไม่ถูกต้อง!'); window.location.href = 'login.php';</script>";
            }
        } else {
            echo "<script>alert('ไม่พบบัญชีนี้!'); window.location.href = 'login.php';</script>";
        }
        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Stock Manager - Login</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f0f0; display: flex; justify-content: center; align-items: center; min-height: 100vh; gap: 60px; }
        .box { background: #fff; border: 2px solid #8B3A3A; border-radius: 8px; padding: 40px; width: 280px; }
        h2 { text-align: center; margin-bottom: 20px; }
        input[type=text], input[type=email], input[type=password] { width: 100%; padding: 8px; margin-bottom: 12px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { width: 100%; padding: 10px; background: #1a73e8; color: #fff; border: none; border-radius: 4px; cursor: pointer; margin-bottom: 8px; }
        a { display: block; text-align: center; color: #1a73e8; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Login</h2>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Login</button>
            <p style="text-align:center;font-size:14px;">ยังไม่มีบัญชี?</p>
            <a href="#" onclick="document.getElementById('register-box').scrollIntoView()">สมัครสมาชิก</a>
        </form>
    </div>

    <div class="box" id="register-box">
        <h2>Register</h2>
        <form method="POST">
            <input type="text" name="name" placeholder="Name" required>
            <input type="text" name="phone" placeholder="Phone" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="register">Register</button>
            <p style="text-align:center;font-size:14px;">มีบัญชีอยู่แล้ว?</p>
            <a href="login.php">เข้าสู่ระบบ</a>
        </form>
    </div>
</body>
</html>
