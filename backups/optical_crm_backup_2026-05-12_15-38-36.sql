-- OptiCRM Database Backup
-- Generated: 2026-05-12 15:38:36

-- Table: appointments
DROP TABLE IF EXISTS `appointments`;
CREATE TABLE `appointments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `purpose` varchar(200) DEFAULT NULL,
  `status` enum('Scheduled','Completed','Cancelled','No Show') DEFAULT 'Scheduled',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `appointments` (id, customer_id, appointment_date, appointment_time, purpose, status, notes, created_at) VALUES ('1', '1', '2026-05-13', '10:00:00', 'Eye Examination', 'Scheduled', NULL, '2026-05-12 11:09:18');
INSERT INTO `appointments` (id, customer_id, appointment_date, appointment_time, purpose, status, notes, created_at) VALUES ('2', '2', '2026-05-14', '11:30:00', 'Frame Selection', 'Scheduled', NULL, '2026-05-12 11:09:18');
INSERT INTO `appointments` (id, customer_id, appointment_date, appointment_time, purpose, status, notes, created_at) VALUES ('3', '3', '2026-05-12', '14:00:00', 'Lens Pickup', 'Scheduled', NULL, '2026-05-12 11:09:18');
INSERT INTO `appointments` (id, customer_id, appointment_date, appointment_time, purpose, status, notes, created_at) VALUES ('4', '4', '2026-05-15', '09:00:00', 'Contact Lens Fitting', 'Scheduled', NULL, '2026-05-12 11:09:18');
INSERT INTO `appointments` (id, customer_id, appointment_date, appointment_time, purpose, status, notes, created_at) VALUES ('5', '5', '2026-05-11', '15:00:00', 'Follow-up', 'Completed', NULL, '2026-05-12 11:09:18');

-- Table: customers
DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `dob` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `customers` (id, name, email, phone, dob, address, gender, created_at) VALUES ('1', 'Arjun Sharma', 'arjun@email.com', '9876543210', '1990-05-15', '12 MG Road, Puducherry', 'Male', '2026-05-12 11:09:18');
INSERT INTO `customers` (id, name, email, phone, dob, address, gender, created_at) VALUES ('2', 'Priya Nair', 'priya@email.com', '9876543211', '1985-08-22', '45 Beach Road, Puducherry', 'Female', '2026-05-12 11:09:18');
INSERT INTO `customers` (id, name, email, phone, dob, address, gender, created_at) VALUES ('3', 'Ravi Kumar', 'ravi@email.com', '9876543212', '1978-12-01', '78 Anna Salai, Chennai', 'Male', '2026-05-12 11:09:18');
INSERT INTO `customers` (id, name, email, phone, dob, address, gender, created_at) VALUES ('4', 'Meena Pillai', 'meena@email.com', '9876543213', '1995-03-10', '22 Nehru Street, Puducherry', 'Female', '2026-05-12 11:09:18');
INSERT INTO `customers` (id, name, email, phone, dob, address, gender, created_at) VALUES ('5', 'Suresh Babu', 'suresh@email.com', '9876543214', '1982-07-30', '5 Gandhi Nagar, Puducherry', 'Male', '2026-05-12 11:09:18');
INSERT INTO `customers` (id, name, email, phone, dob, address, gender, created_at) VALUES ('6', 'panda shop', 'kalaiyarasan966@gmail.com', '9750434581', '2026-05-13', 'vasanthanagar', 'Male', '2026-05-12 11:20:06');

-- Table: order_items
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `order_items` (id, order_id, product_id, quantity, unit_price, subtotal) VALUES ('1', '1', '5', '2', '1800.00', '3600.00');
INSERT INTO `order_items` (id, order_id, product_id, quantity, unit_price, subtotal) VALUES ('2', '1', '8', '1', '1800.00', '1800.00');
INSERT INTO `order_items` (id, order_id, product_id, quantity, unit_price, subtotal) VALUES ('3', '2', '8', '1', '1800.00', '1800.00');
INSERT INTO `order_items` (id, order_id, product_id, quantity, unit_price, subtotal) VALUES ('4', '3', '7', '1', '350.00', '350.00');

-- Table: orders
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `prescription_id` int(11) DEFAULT NULL,
  `total` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) DEFAULT 0.00,
  `grand_total` decimal(10,2) NOT NULL,
  `payment_method` enum('Cash','Card','UPI','Insurance') DEFAULT 'Cash',
  `payment_status` enum('Paid','Pending','Partial') DEFAULT 'Paid',
  `order_status` enum('Pending','Processing','Ready','Delivered','Cancelled') DEFAULT 'Pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `prescription_id` (`prescription_id`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `orders` (id, customer_id, prescription_id, total, discount, grand_total, payment_method, payment_status, order_status, notes, created_at) VALUES ('1', '3', NULL, '5400.00', '10.00', '5390.00', 'Card', 'Paid', 'Pending', '', '2026-05-12 11:35:43');
INSERT INTO `orders` (id, customer_id, prescription_id, total, discount, grand_total, payment_method, payment_status, order_status, notes, created_at) VALUES ('2', '2', NULL, '1800.00', '0.00', '1800.00', 'UPI', 'Paid', 'Delivered', 'specs', '2026-05-12 13:53:55');
INSERT INTO `orders` (id, customer_id, prescription_id, total, discount, grand_total, payment_method, payment_status, order_status, notes, created_at) VALUES ('3', '4', NULL, '350.00', '1.00', '349.00', 'Cash', 'Paid', 'Delivered', '', '2026-05-12 14:06:03');

-- Table: prescriptions
DROP TABLE IF EXISTS `prescriptions`;
CREATE TABLE `prescriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `doctor_name` varchar(100) DEFAULT NULL,
  `prescription_date` date DEFAULT NULL,
  `right_sph` decimal(5,2) DEFAULT NULL,
  `right_cyl` decimal(5,2) DEFAULT NULL,
  `right_axis` int(11) DEFAULT NULL,
  `right_add` decimal(5,2) DEFAULT NULL,
  `right_va` varchar(10) DEFAULT NULL,
  `left_sph` decimal(5,2) DEFAULT NULL,
  `left_cyl` decimal(5,2) DEFAULT NULL,
  `left_axis` int(11) DEFAULT NULL,
  `left_add` decimal(5,2) DEFAULT NULL,
  `left_va` varchar(10) DEFAULT NULL,
  `pd_right` decimal(5,2) DEFAULT NULL,
  `pd_left` decimal(5,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `prescriptions` (id, customer_id, doctor_name, prescription_date, right_sph, right_cyl, right_axis, right_add, right_va, left_sph, left_cyl, left_axis, left_add, left_va, pd_right, pd_left, notes, created_at) VALUES ('2', '3', 'kumar', '2026-05-12', '0.00', '0.00', '0', '0.00', '', '0.00', '0.00', '0', '0.00', '', '2.00', '2.50', '', '2026-05-12 13:46:12');
INSERT INTO `prescriptions` (id, customer_id, doctor_name, prescription_date, right_sph, right_cyl, right_axis, right_add, right_va, left_sph, left_cyl, left_axis, left_add, left_va, pd_right, pd_left, notes, created_at) VALUES ('3', '3', 'kumar', '2026-05-12', '0.00', '0.00', '0', '0.00', '', '0.00', '0.00', '0', '0.00', '', '0.50', '0.50', '', '2026-05-12 13:50:11');

-- Table: products
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `category` enum('Frame','Lens','Contact Lens','Accessory','Solution') NOT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `products` (id, name, category, brand, sku, price, cost, stock, description, created_at) VALUES ('1', 'Ray-Ban Aviator Classic', 'Frame', 'Ray-Ban', 'RB-AV-001', '4500.00', '2500.00', '15', NULL, '2026-05-12 11:09:18');
INSERT INTO `products` (id, name, category, brand, sku, price, cost, stock, description, created_at) VALUES ('2', 'Titan Rimless Titanium', 'Frame', 'Titan', 'TI-RM-002', '3200.00', '1800.00', '10', NULL, '2026-05-12 11:09:18');
INSERT INTO `products` (id, name, category, brand, sku, price, cost, stock, description, created_at) VALUES ('3', 'Carl Zeiss Single Vision', 'Lens', 'Carl Zeiss', 'CZ-SV-001', '2800.00', '1200.00', '50', NULL, '2026-05-12 11:09:18');
INSERT INTO `products` (id, name, category, brand, sku, price, cost, stock, description, created_at) VALUES ('4', 'Essilor Varilux Progressive', 'Lens', 'Essilor', 'ES-PR-001', '7500.00', '3500.00', '20', NULL, '2026-05-12 11:09:18');
INSERT INTO `products` (id, name, category, brand, sku, price, cost, stock, description, created_at) VALUES ('5', 'Acuvue Oasys 30-pack', 'Contact Lens', 'Acuvue', 'AC-OA-001', '1800.00', '900.00', '28', NULL, '2026-05-12 11:09:18');
INSERT INTO `products` (id, name, category, brand, sku, price, cost, stock, description, created_at) VALUES ('6', 'Microfiber Cleaning Cloth', 'Accessory', 'Generic', 'GN-MC-001', '50.00', '20.00', '100', NULL, '2026-05-12 11:09:18');
INSERT INTO `products` (id, name, category, brand, sku, price, cost, stock, description, created_at) VALUES ('7', 'Lens Cleaning Solution', 'Solution', 'Optifree', 'OF-CS-001', '350.00', '150.00', '39', NULL, '2026-05-12 11:09:18');
INSERT INTO `products` (id, name, category, brand, sku, price, cost, stock, description, created_at) VALUES ('8', 'Fastrack Sports Frame', 'Frame', 'Fastrack', 'FT-SP-001', '1800.00', '900.00', '23', NULL, '2026-05-12 11:09:18');

