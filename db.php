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
