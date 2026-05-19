# OptiCRM - Optical Shop CRM System

A complete CRM web application for optical shops built with HTML, Bootstrap 5, JavaScript, PHP & MySQL (XAMPP).

---

## 📁 File Structure

```
optical-crm/
├── index.php              → Dashboard
├── customers.php          → Customer management
├── prescriptions.php      → Eye prescription records
├── inventory.php          → Product & stock management
├── orders.php             → Sales orders & billing
├── appointments.php       → Appointment scheduling
├── css/
│   └── style.css          → Main stylesheet
├── js/
│   └── app.js             → JavaScript functionality
├── includes/
│   ├── db.php             → Database connection
│   ├── header.php         → Shared header/navbar
│   └── footer.php         → Shared footer
└── database.sql           → Database setup file
```

---

## ⚙️ Setup Instructions

### Step 1: Install XAMPP
Download from https://www.apachefriends.org/ and install.

### Step 2: Copy Project Files
Place the entire `optical-crm` folder into your XAMPP `htdocs` directory:
```
C:\xampp\htdocs\optical-crm\
```

### Step 3: Start XAMPP
- Open XAMPP Control Panel
- Start **Apache** and **MySQL**

### Step 4: Import Database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **"Import"** tab at the top
3. Click **"Choose File"** and select `optical-crm/database.sql`
4. Click **"Go"** to import

### Step 5: Configure Database (if needed)
Open `includes/db.php` and update if your MySQL settings differ:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Your MySQL password (blank by default in XAMPP)
define('DB_NAME', 'optical_crm');
```

### Step 6: Open the App
Go to: **http://localhost/optical-crm/**

---

## ✨ Features

| Module         | Features |
|----------------|----------|
| **Dashboard**  | Stats overview, recent orders, today's appointments, low stock alerts |
| **Customers**  | Add/Edit/Delete, search, view prescriptions |
| **Prescriptions** | Full eye prescription form (SPH, CYL, AXIS, ADD, VA, PD) |
| **Inventory**  | Products by category, stock management, low stock alerts |
| **Orders**     | Multi-item orders, auto price fill, discount, status tracking |
| **Appointments** | Book/Edit appointments, filter by today/upcoming/past |

---

## 🛠️ Tech Stack
- **Frontend**: HTML5, Bootstrap 5.3, Bootstrap Icons, JavaScript (Vanilla)
- **Backend**: PHP 8.x
- **Database**: MySQL via XAMPP (phpMyAdmin)
- **Fonts**: Playfair Display, DM Sans (Google Fonts)

---

## 💡 Tips
- Default currency is ₹ (Indian Rupee) — change in CSS/PHP as needed
- Sample data is included in the SQL for testing
- All forms validate required fields
- Tables have live search filtering built-in
