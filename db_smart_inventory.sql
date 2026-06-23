CREATE DATABASE IF NOT EXISTS db_smart_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_smart_inventory;

CREATE TABLE IF NOT EXISTS customer (
    Customer_ID INT AUTO_INCREMENT PRIMARY KEY,
    Customer_Name VARCHAR(255) NOT NULL,
    Phone VARCHAR(15),
    Email VARCHAR(255) UNIQUE NOT NULL,
    Password VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS product (
    Product_ID INT AUTO_INCREMENT PRIMARY KEY,
    Product_Name VARCHAR(255) NOT NULL,
    Category VARCHAR(255),
    Price DECIMAL(10,2) NOT NULL,
    Stock_Quantity INT NOT NULL DEFAULT 0,
    Unit VARCHAR(50),
    Customer_ID INT,
    FOREIGN KEY (Customer_ID) REFERENCES customer(Customer_ID)
);

CREATE TABLE IF NOT EXISTS sales (
    Sales_ID INT AUTO_INCREMENT PRIMARY KEY,
    Sales_Date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Total_Amount DECIMAL(10,2) NOT NULL,
    Customer_ID INT,
    FOREIGN KEY (Customer_ID) REFERENCES customer(Customer_ID)
);
