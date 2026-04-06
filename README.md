# 🏠 Room Rental Management System

A complete PHP + MySQL Room Rental Management Website with Admin and Tenant panels.

---

## 📁 Folder Structure

```
room_rental/
├── index.php              → Main redirect
├── config.php             → Database config & helpers
├── setup.php              → One-click installer
├── database.sql           → Manual SQL schema
│
├── admin/                 → Admin Panel
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── rooms.php
│   ├── room_tenants.php
│   ├── tenants.php
│   ├── tenant_detail.php
│   ├── payments.php
│   ├── bills.php
│   ├── landlord.php
│   ├── qrcode.php
│   └── reports.php
│
├── tenant/                → Tenant Panel
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── payments.php
│   ├── bills.php
│   └── profile.php
│
├── includes/              → Shared layout parts
│   ├── admin_header.php
│   └── admin_footer.php
│
├── assets/
│   └── css/
│       └── style.css
│
└── uploads/               → File uploads (auto-created)
    ├── rooms/
    ├── tenants/
    └── qrcodes/
```

---

## 🚀 Installation

### Option 1: Auto Setup (Recommended)
1. Copy the `room_rental` folder to your web server root (e.g., `htdocs` or `www`)
2. Open browser and visit: `http://localhost/room_rental/setup.php`
3. The setup script will create the database and all tables automatically
4. Click "Go to Admin Panel" to start

### Option 2: Manual SQL
1. Open phpMyAdmin or MySQL CLI
2. Run the `database.sql` file
3. Update `config.php` with your DB credentials if needed

---

## 🔐 Default Login Credentials

### Admin Panel
- **URL:** `http://localhost/room_rental/admin/login.php`
- **Username:** `Mukesh`
- **Password:** `Mukesh_pass`

### Tenant Panel
- **URL:** `http://localhost/room_rental/tenant/login.php`
- Credentials are set by admin when adding a tenant

---

## ✨ Features

### Admin Panel
- ✅ Secure login with password hashing
- ✅ Dashboard with stats & analytics
- ✅ Room management (Add/Edit/Delete with images & features)
- ✅ Set room price, status (Available/Occupied/Maintenance)
- ✅ Tenant management with profile & citizenship ID upload
- ✅ View tenants per room
- ✅ Payment recording and history
- ✅ Electricity & Water bill management
- ✅ Payment status ranking system
- ✅ QR code upload for payments
- ✅ Landlord/owner info management
- ✅ Monthly reports & analytics

### Tenant Panel
- ✅ Tenant-specific dashboard
- ✅ View rent payment status & history
- ✅ View pending balance & advance payment
- ✅ View electricity & water bills
- ✅ Scan QR code to pay rent
- ✅ Update profile & change password

### Payment Ranking System
| Pending Months | Rank |
|---|---|
| 0 | ⭐ Paid / Excellent |
| 1–2 months | 😊 Very Good |
| 2–3 months | 🙂 Good |
| 3–4 months | 😟 Bad |
| 4+ months | 😱 Very Bad |

---

## 🛠 Technical Requirements
- **PHP:** 7.4 or higher
- **MySQL:** 5.7 or higher
- **Web Server:** Apache (XAMPP/WAMP) or Nginx
- **No framework required** — Pure PHP

---

## ⚙️ Configuration

Edit `config.php` to change database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');           // Your MySQL password
define('DB_NAME', 'room_rental_db');
define('BASE_URL', 'http://localhost/room_rental/');
```

---

## 🔒 Security Features
- Password hashing with `password_hash()` (bcrypt)
- SQL prepared statements (no SQL injection)
- Session-based authentication
- Input sanitization with `htmlspecialchars()`
- File upload type validation

---

## 📌 Notes
- Delete `setup.php` after installation for security
- The `uploads/` directory must be writable (`chmod 755`)
- Supported image formats: JPG, JPEG, PNG, GIF
