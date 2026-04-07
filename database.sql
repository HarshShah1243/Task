-- Create database
CREATE DATABASE IF NOT EXISTS invoice_db;
USE invoice_db;

-- Customer Table
CREATE TABLE IF NOT EXISTS `customer` (
  `mobile_number` varchar(15) NOT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_address` text NOT NULL,
  `gst_number` varchar(20) NOT NULL,
  PRIMARY KEY (`mobile_number`)
);

INSERT IGNORE INTO `customer` (`mobile_number`, `customer_name`, `customer_address`, `gst_number`) VALUES
('7023188822', 'Harsh Kumar Shah', 'Alkapuri, Vadodara', '24ABCDE1234F1Z5');

-- Invoice Table
CREATE TABLE IF NOT EXISTS `invoice` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(50) NOT NULL,
  `product` varchar(255) NOT NULL,
  `rate` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `gst_slab` int(11) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);