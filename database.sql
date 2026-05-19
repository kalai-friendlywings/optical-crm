-- =============================================
-- Optical Shop CRM Database
-- Import this file in phpMyAdmin
-- =============================================

CREATE DATABASE IF NOT EXISTS optical_crm;
USE optical_crm;

-- Customers Table
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20) NOT NULL,
    dob DATE,
    address TEXT,
    gender ENUM('Male','Female','Other'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Prescriptions Table
CREATE TABLE IF NOT EXISTS prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    doctor_name VARCHAR(100),
    prescription_date DATE,
    right_sph DECIMAL(5,2), right_cyl DECIMAL(5,2), right_axis INT, right_add DECIMAL(5,2), right_va VARCHAR(10),
    left_sph DECIMAL(5,2), left_cyl DECIMAL(5,2), left_axis INT, left_add DECIMAL(5,2), left_va VARCHAR(10),
    pd_right DECIMAL(5,2), pd_left DECIMAL(5,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- Products/Inventory Table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category ENUM('Frame','Lens','Contact Lens','Accessory','Solution') NOT NULL,
    brand VARCHAR(100),
    sku VARCHAR(50) UNIQUE,
    price DECIMAL(10,2) NOT NULL,
    cost DECIMAL(10,2),
    stock INT DEFAULT 0,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sales / Orders Table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    prescription_id INT,
    total DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    grand_total DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Cash','Card','UPI','Insurance') DEFAULT 'Cash',
    payment_status ENUM('Paid','Pending','Partial') DEFAULT 'Paid',
    order_status ENUM('Pending','Processing','Ready','Delivered','Cancelled') DEFAULT 'Pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE SET NULL
);

-- Order Items Table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Appointments Table
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    purpose VARCHAR(200),
    status ENUM('Scheduled','Completed','Cancelled','No Show') DEFAULT 'Scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);

-- =============================================
-- Sample Data
-- =============================================

INSERT INTO customers (name, email, phone, dob, gender, address) VALUES
('Arjun Sharma', 'arjun@email.com', '9876543210', '1990-05-15', 'Male', '12 MG Road, Puducherry'),
('Priya Nair', 'priya@email.com', '9876543211', '1985-08-22', 'Female', '45 Beach Road, Puducherry'),
('Ravi Kumar', 'ravi@email.com', '9876543212', '1978-12-01', 'Male', '78 Anna Salai, Chennai'),
('Meena Pillai', 'meena@email.com', '9876543213', '1995-03-10', 'Female', '22 Nehru Street, Puducherry'),
('Suresh Babu', 'suresh@email.com', '9876543214', '1982-07-30', 'Male', '5 Gandhi Nagar, Puducherry');

INSERT INTO products (name, category, brand, sku, price, cost, stock) VALUES
('Ray-Ban Aviator Classic', 'Frame', 'Ray-Ban', 'RB-AV-001', 4500.00, 2500.00, 15),
('Titan Rimless Titanium', 'Frame', 'Titan', 'TI-RM-002', 3200.00, 1800.00, 10),
('Carl Zeiss Single Vision', 'Lens', 'Carl Zeiss', 'CZ-SV-001', 2800.00, 1200.00, 50),
('Essilor Varilux Progressive', 'Lens', 'Essilor', 'ES-PR-001', 7500.00, 3500.00, 20),
('Acuvue Oasys 30-pack', 'Contact Lens', 'Acuvue', 'AC-OA-001', 1800.00, 900.00, 30),
('Microfiber Cleaning Cloth', 'Accessory', 'Generic', 'GN-MC-001', 50.00, 20.00, 100),
('Lens Cleaning Solution', 'Solution', 'Optifree', 'OF-CS-001', 350.00, 150.00, 40),
('Fastrack Sports Frame', 'Frame', 'Fastrack', 'FT-SP-001', 1800.00, 900.00, 25);

INSERT INTO appointments (customer_id, appointment_date, appointment_time, purpose, status) VALUES
(1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', 'Eye Examination', 'Scheduled'),
(2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '11:30:00', 'Frame Selection', 'Scheduled'),
(3, CURDATE(), '14:00:00', 'Lens Pickup', 'Scheduled'),
(4, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '09:00:00', 'Contact Lens Fitting', 'Scheduled'),
(5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '15:00:00', 'Follow-up', 'Completed');
